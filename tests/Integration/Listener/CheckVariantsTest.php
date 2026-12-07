<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Listener;

use Contenir\Extension\Api\Event\Change;
use Contenir\Extension\Api\Event\Outcome;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Commerce\Listener\CheckVariants;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Contenir\Extension\Commerce\Tests\Trait\VariantTableTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_column;
use function str_repeat;

/**
 * Before a product is saved, its Variants table is checked: a problem is an
 * error on the field, and nothing is saved.
 */
#[Group('integration')]
#[Group('listener')]
final class CheckVariantsTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;
    use VariantTableTrait;

    private int $item;

    private int $ordered;

    private int $spare;

    /**
     * @return array<string, array{list<array<string, mixed>>, list<string>}>
     */
    public static function problemProvider(): array
    {
        return [
            'a shipping class not on the list' => [
                [['label' => 'A', 'price' => '1', 'shippingClass' => '999']],
                ['Variant 1: choose a shipping class from the list.'],
            ],
            'a finish not on the list'         => [
                [['label' => 'A', 'price' => '1', 'columns' => ['finish_id' => 'satin']]],
                ['Variant 1: choose a Finish from the list.'],
            ],
            'a note too long'                  => [
                [['label' => 'A', 'price' => '1', 'columns' => ['note' => str_repeat('n', times: 256)]]],
                ['Variant 1: keep the Note to 255 characters.'],
            ],
            'a variant of another product'     => [
                [['id' => 999, 'label' => 'A', 'price' => '1']],
                ['Variant 1 is no longer this record’s. Reload the page to see its variants as they are now.'],
            ],
            'a price that is not an amount'    => [
                [['label' => 'A', 'price' => 'free']],
                ['Variant 1: give its price including GST, such as 49.50.'],
            ],
        ];
    }

    #[Test]
    public function acceptsATableThatKeepsTheVariantsOnOrders(): void
    {
        $result = $this->host->save(self::PRODUCTS, 7, ['variants' => self::posted([
            ['id' => $this->ordered, 'label' => 'Ordered', 'price' => '49.50', 'stock' => '0'],
            [
                'label'   => 'New',
                'price'   => '20',
                'columns' => ['finish_id' => 'matte', 'note' => str_repeat('é', times: 255)],
            ],
        ])]);

        static::assertSame(
            [Outcome::Done, ['Ordered', 'New']],
            [$result->outcome, array_column($this->storedVariants($this->item), 'label')],
        );
    }

    #[Test]
    public function hearsOnlyTheCheckBeforeTheSave(): void
    {
        (new CheckVariants())->handle(
            new RecordSave(self::PRODUCTS, 7, new Change([], ['variants' => '[]'])),
            $this->context(),
        );

        static::assertSame(['Ordered', 'Spare'], array_column($this->storedVariants($this->item), 'label'));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string>                $errors
     */
    #[Test]
    #[DataProvider('problemProvider')]
    public function holdsTheSaveWithEachProblemOnTheField(array $rows, array $errors): void
    {
        $kept = [
            ['id' => $this->ordered, 'label' => 'Ordered', 'price' => '49.50'],
            ['id' => $this->spare, 'label' => 'Spare', 'price' => '49.50'],
        ];
        $result = $this->host->save(self::PRODUCTS, 7, ['variants' => self::posted([...$rows, ...$kept])]);

        static::assertSame(
            [Outcome::Stopped, ['variants' => $errors], ['Ordered', 'Spare']],
            [$result->outcome, $result->errors, array_column($this->storedVariants($this->item), 'label')],
        );
    }

    #[Test]
    public function refusesToRemoveAVariantOnAnOrder(): void
    {
        $this->addOrder([], [['title' => 'A photograph', 'item_variant_id' => $this->ordered]]);
        $result = $this->host->save(self::PRODUCTS, 7, ['variants' => self::posted([
            ['id' => $this->spare, 'label' => 'Spare', 'price' => '49.50'],
        ])]);

        static::assertSame(
            [
                'variants' => [
                    'Ordered is on 2 orders, so it can’t be removed. Set its stock to 0 to stop selling it instead.',
                ],
            ],
            $result->errors,
        );
    }

    #[Test]
    public function saysATableThatCanNotBeReadCanNotBeSaved(): void
    {
        $result = $this->host->save(self::PRODUCTS, 7, ['variants' => '{"not": "a list"}']);

        static::assertSame(
            ['variants' => ['The variants could not be read. Reload the page and make the changes again.']],
            $result->errors,
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
        $this->setUpVariants();
        $this->item    = $this->addItem(7);
        $this->ordered = $this->addVariant($this->item, 'Ordered', 0);
        $this->spare   = $this->addVariant($this->item, 'Spare', 1);
        $this->addOrder([], [['title' => 'A photograph', 'item_variant_id' => $this->ordered]]);
    }
}
