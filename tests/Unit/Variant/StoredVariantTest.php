<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Commerce\Tests\TestAsset\Factory\VariantFactory;
use Contenir\Extension\Commerce\Variant\StoredVariant;
use Contenir\Extension\Commerce\Variant\VariantColumn;
use Contenir\Extension\Commerce\Variant\VariantsDeclaration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class StoredVariantTest extends TestCase
{
    /**
     * @return array<string, array{StoredVariant, string}>
     */
    public static function nameProvider(): array
    {
        return [
            'its label'           => [VariantFactory::stored(4, 'A3', sku: 'P-A3'), 'A3'],
            'its SKU, unlabelled' => [VariantFactory::stored(4, sku: 'P-A3'), 'P-A3'],
            'its id, otherwise'   => [VariantFactory::stored(4), 'Variant 4'],
        ];
    }

    #[Test]
    public function givesItsRowAsTheTableReadsIt(): void
    {
        static::assertSame(
            [
                [
                    'id'            => 4,
                    'label'         => 'A3',
                    'shippingClass' => '2',
                    'price'         => '49.50',
                    'stock'         => '0',
                    'columns'       => ['finish_id' => 'matte'],
                    'orders'        => 3,
                ],
                [
                    'id'            => 5,
                    'label'         => '',
                    'shippingClass' => '',
                    'price'         => '1.00',
                    'stock'         => '',
                    'columns'       => [],
                    'orders'        => 0,
                ],
            ],
            [
                (new StoredVariant(4, 'A3', null, 2, 4_950, 0, ['finish_id' => 'matte'], 3))->row(),
                (new StoredVariant(5, null, 'S-1', null, 100, null))->row(),
            ],
        );
    }

    #[Test]
    #[DataProvider('nameProvider')]
    public function isNamedAsStaffKnowIt(StoredVariant $variant, string $name): void
    {
        static::assertSame($name, $variant->name());
    }

    #[Test]
    public function readsARowAsTheDatabaseGivesIt(): void
    {
        $declaration = new VariantsDeclaration(columns: [new VariantColumn('finish_id', 'Finish', 'finish')]);

        static::assertEquals(
            [
                new StoredVariant(4, 'A3', null, 2, 4_950, 0, ['finish_id' => 'matte'], 3),
                new StoredVariant(5, null, 'S-1', null, 100, null, ['finish_id' => ''], 0),
            ],
            [
                StoredVariant::of(
                    [
                        'item_variant_id'   => '4',
                        'label'             => 'A3',
                        'sku'               => '',
                        'shipping_class_id' => '2',
                        'price'             => '4950',
                        'stock'             => '0',
                        'finish_id'         => 'matte',
                    ],
                    $declaration,
                    [4 => 3],
                ),
                StoredVariant::of(
                    [
                        'item_variant_id'   => 5,
                        'label'             => null,
                        'sku'               => 'S-1',
                        'shipping_class_id' => null,
                        'price'             => 100,
                        'stock'             => null,
                    ],
                    $declaration,
                    [4 => 3],
                ),
            ],
        );
    }
}
