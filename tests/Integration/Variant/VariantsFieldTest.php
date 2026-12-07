<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Variant;

use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Contenir\Extension\Commerce\Tests\Trait\VariantTableTrait;
use Contenir\Extension\Commerce\Variant\VariantsField;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What the Variants field's control is given about the record it is drawn
 * for, for its component to draw the table from.
 */
#[Group('integration')]
final class VariantsFieldTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;
    use VariantTableTrait;

    private int $addedFirst;

    private int $class;

    #[Test]
    public function givesNoVariantsForARecordNotYetSaved(): void
    {
        $data = (new VariantsField())->controlData(self::PRODUCTS, '', [], $this->context());

        static::assertSame([], $data['variants'] ?? null);
    }

    #[Test]
    public function givesNoVariantsForARecordWithNoItem(): void
    {
        $data = (new VariantsField())->controlData(self::PRODUCTS, '', ['id' => 8], $this->context());

        static::assertSame([], $data['variants'] ?? null);
    }

    #[Test]
    public function givesTheSiteColumnsTheClassesAndTheRecordsVariants(): void
    {
        $item  = $this->addItem(7);
        $large = $this->addVariant($item, 'Large', 1, [
            'price'             => 165_000,
            'shipping_class_id' => $this->class,
            'finish_id'         => 'matte',
            'note'              => 'Signed',
        ]);
        $small = $this->addVariant($item, 'Small', 0, ['stock' => 0, 'sku' => 'S-1']);
        $other = $this->addVariant($this->addItem(8), 'Another product’s', 0);
        $this->addOrder([], [
            ['title' => 'A photograph', 'item_variant_id' => $large],
            ['title' => 'A photograph', 'item_variant_id' => $small],
            ['title' => 'Another photograph', 'item_variant_id' => $other],
            ['title' => 'Another photograph', 'item_variant_id' => $other],
        ]);

        static::assertSame(
            [
                'field'    => 'variants',
                'columns'  => [
                    [
                        'name'    => 'finish_id',
                        'label'   => 'Finish',
                        'options' => [['value' => 'gloss', 'text' => 'Gloss'], ['value' => 'matte', 'text' => 'Matte']],
                    ],
                    ['name' => 'note', 'label' => 'Note', 'options' => null],
                ],
                'classes'  => [
                    ['value' => (string) $this->addedFirst, 'text' => 'Book'],
                    ['value' => (string) $this->class, 'text' => 'Print'],
                ],
                'variants' => [
                    [
                        'id'            => $small,
                        'label'         => 'Small',
                        'shippingClass' => '',
                        'price'         => '49.50',
                        'stock'         => '0',
                        'columns'       => ['finish_id' => '', 'note' => ''],
                        'orders'        => 1,
                    ],
                    [
                        'id'            => $large,
                        'label'         => 'Large',
                        'shippingClass' => (string) $this->class,
                        'price'         => '1650.00',
                        'stock'         => '',
                        'columns'       => ['finish_id' => 'matte', 'note' => 'Signed'],
                        'orders'        => 1,
                    ],
                ],
            ],
            (new VariantsField())->controlData(
                self::PRODUCTS,
                '',
                ['id' => 7, 'title' => 'A photograph'],
                $this->context(),
            ),
        );
    }

    #[Test]
    public function saysWhenTheSectionDeclaresNoVariants(): void
    {
        static::assertSame(
            [
                'problem' => 'This section has no <variants> in its <commerce> block, so its variants can’t be edited here.',
            ],
            (new VariantsField())->controlData('library.shop.prints', '', ['id' => 7], $this->context()),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
        $this->setUpVariants();
        $this->class      = $this->addClass('Print', null, 2);
        $this->addedFirst = $this->addClass('Book', null, 1);
    }
}
