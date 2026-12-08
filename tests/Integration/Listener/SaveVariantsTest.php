<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Listener;

use Contenir\Extension\Api\Event\Change;
use Contenir\Extension\Api\Event\Outcome;
use Contenir\Extension\Api\Event\Record\RecordPreSave;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Commerce\Listener\SaveVariants;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Contenir\Extension\Commerce\Tests\Trait\VariantTableTrait;
use Contenir\Extension\Commerce\Variant\VariantsRefusedException;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_column;

/**
 * Saving a product whose form posts its Variants table: the variants become
 * the rows posted, in their order, inside the product's save.
 */
#[Group('integration')]
#[Group('listener')]
final class SaveVariantsTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;
    use VariantTableTrait;

    private int $class;

    #[Test]
    public function addsNoItemWhenThereAreNoVariantsToSave(): void
    {
        $this->host->save(self::PRODUCTS, 7, ['title' => 'A photograph', 'variants' => '[]']);

        static::assertSame([], $this->rows('item', ['item_id'], 'item_id'));
    }

    #[Test]
    public function addsTheProductsItemAndItsVariantsInTheOrderPosted(): void
    {
        $result = $this->host->save(self::PRODUCTS, 7, [
            'title'    => 'A photograph',
            'variants' => self::posted([
                [
                    'label'         => 'Large',
                    'shippingClass' => (string) $this->class,
                    'price'         => '1,650.00',
                    'stock'         => '',
                    'columns'       => ['finish_id' => 'matte', 'note' => 'Signed'],
                ],
                ['label' => 'Small', 'shippingClass' => '', 'price' => '550', 'stock' => '3', 'columns' => []],
            ]),
        ]);
        $item = $this->rows('item', ['item_id', 'page_id', 'status', 'created'], 'item_id');

        static::assertEquals(
            [
                Outcome::Done,
                [['item_id' => 1, 'page_id' => 7, 'status' => 'listed', 'created' => '2027-02-04 10:00:00']],
                [
                    [
                        'item_variant_id'   => 1,
                        'label'             => 'Large',
                        'price'             => 165_000,
                        'stock'             => null,
                        'shipping_class_id' => $this->class,
                        'sequence'          => 0,
                        'finish_id'         => 'matte',
                        'note'              => 'Signed',
                    ],
                    [
                        'item_variant_id'   => 2,
                        'label'             => 'Small',
                        'price'             => 55_000,
                        'stock'             => 3,
                        'shipping_class_id' => null,
                        'sequence'          => 1,
                        'finish_id'         => null,
                        'note'              => null,
                    ],
                ],
            ],
            [$result->outcome, $item, $this->storedVariants(1)],
        );
    }

    #[Test]
    public function addsTheVariantsOfAProductSavedForTheFirstTime(): void
    {
        $result = $this->host->save(self::PRODUCTS, null, [
            'title'    => 'A new photograph',
            'variants' => self::posted([['label' => 'Only', 'price' => '10']]),
        ]);

        static::assertEquals(
            [[$result->id], ['Only']],
            [
                array_column($this->rows('item', ['page_id'], 'item_id'), 'page_id'),
                array_column($this->rows('item_variant', ['label'], 'item_variant_id'), 'label'),
            ],
        );
    }

    #[Test]
    public function changesReordersAddsAndRemovesTheItemsVariants(): void
    {
        $other = $this->addItem(8);
        $this->addVariant($other, 'Another product’s', 0);
        $item  = $this->addItem(7);
        $first = $this->addVariant($item, 'First', 0, ['finish_id' => 'gloss']);
        $this->addVariant($item, 'Second', 1);
        $third = $this->addVariant($item, 'Third', 2);

        $this->host->save(self::PRODUCTS, 7, [
            'variants' => self::posted([
                ['id' => $third, 'label' => 'Third, now first', 'price' => '12.50', 'stock' => '0'],
                ['id' => $first, 'label' => 'First', 'price' => '49.50', 'columns' => ['finish_id' => '']],
                ['label' => 'Added', 'price' => '5'],
            ]),
        ]);

        static::assertEquals(
            [
                [
                    'item_variant_id'   => $third,
                    'label'             => 'Third, now first',
                    'price'             => 1_250,
                    'stock'             => 0,
                    'shipping_class_id' => null,
                    'sequence'          => 0,
                    'finish_id'         => null,
                    'note'              => null,
                ],
                [
                    'item_variant_id'   => $first,
                    'label'             => 'First',
                    'price'             => 4_950,
                    'stock'             => null,
                    'shipping_class_id' => null,
                    'sequence'          => 1,
                    'finish_id'         => null,
                    'note'              => null,
                ],
                [
                    'item_variant_id'   => 5,
                    'label'             => 'Added',
                    'price'             => 500,
                    'stock'             => null,
                    'shipping_class_id' => null,
                    'sequence'          => 2,
                    'finish_id'         => null,
                    'note'              => null,
                ],
            ],
            $this->storedVariants($item),
        );
    }

    #[Test]
    public function hearsOnlyTheSaveInsideTheTransaction(): void
    {
        (new SaveVariants())->handle(
            new RecordPreSave(self::PRODUCTS, 7, new Change([], ['variants' => self::posted([['price' => '1']])])),
            $this->context(),
        );

        static::assertSame([], $this->rows('item', ['item_id'], 'item_id'));
    }

    #[Test]
    public function keepsTheStockASaleChangedWhileTheFormWasOpen(): void
    {
        $item = $this->addItem(7);
        $sold = $this->addVariant($item, 'Sold meanwhile', 0, ['stock' => 2]);
        $set  = $this->addVariant($item, 'Restocked', 1, ['stock' => 2]);

        $this->host->save(self::PRODUCTS, 7, ['variants' => self::posted([
            ['id' => $sold, 'label' => 'Sold meanwhile', 'price' => '1', 'stock' => '3', 'stockWas' => '3'],
            ['id' => $set, 'label' => 'Restocked', 'price' => '1', 'stock' => '10', 'stockWas' => '3'],
        ])]);

        static::assertSame([2, 10], array_column($this->storedVariants($item), 'stock'));
    }

    #[Test]
    public function leavesTheVariantsAsTheyAreWhenTheFormPostsNoTable(): void
    {
        $item = $this->addItem(7);
        $this->addVariant($item, 'Kept', 0);

        $this->host->save(self::PRODUCTS, 7, ['title' => 'Renamed', 'variants' => '']);

        static::assertSame(['Kept'], array_column($this->storedVariants($item), 'label'));
    }

    #[Test]
    public function leavesTheVariantsOfASectionWithoutTheBlockAlone(): void
    {
        $this->host->save('library.shop.prints', 7, ['variants' => self::posted([[
            'label' => 'Ignored',
            'price' => '1',
        ]])]);

        static::assertSame([], $this->rows('item_variant', ['item_variant_id'], 'item_variant_id'));
    }

    #[Test]
    public function refusesAVariantRemovedThatAnOrderReferredToSinceItWasChecked(): void
    {
        $item    = $this->addItem(7);
        $ordered = $this->addVariant($item, 'Ordered', 0);
        $this->addOrder([], [['title' => 'A photograph', 'item_variant_id' => $ordered]]);

        $this->expectExceptionObject(new VariantsRefusedException(
            'The variants were not saved: Ordered is on an order, so it can’t be removed. Set its stock to 0 to stop selling it instead.',
        ));

        (new SaveVariants())->handle(
            new RecordSave(self::PRODUCTS, 7, new Change([], ['variants' => '[]'])),
            $this->context(),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
        $this->setUpVariants();
        $this->class = $this->addClass('Print');
    }
}
