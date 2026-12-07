<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Commerce\Variant\PostedVariant;
use Contenir\Extension\Commerce\Variant\VariantColumn;
use Contenir\Extension\Commerce\Variant\VariantsDeclaration;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_key_exists;

#[Group('unit')]
final class PostedVariantTest extends TestCase
{
    #[Test]
    public function leavesASavedVariantsStockAloneWhenStaffDidNotChangeIt(): void
    {
        static::assertSame(
            [false, true],
            [
                array_key_exists(
                    'stock',
                    (new PostedVariant(4, null, null, 100, 3, stockChanged: false))->values(new VariantsDeclaration()),
                ),
                array_key_exists(
                    'stock',
                    (new PostedVariant(null, null, null, 100, 3, stockChanged: false))->values(
                        new VariantsDeclaration(),
                    ),
                ),
            ],
        );
    }

    #[Test]
    public function writesTheColumnsEveryShopHasAndTheSitesOwnEmptyOnesAsNull(): void
    {
        $row = new PostedVariant(4, 'A3', 2, 4_950, null, [
            'finish_id' => 'matte',
            'note'      => '',
            'other'     => 'x',
        ]);
        $declaration = new VariantsDeclaration(columns: [
            new VariantColumn('finish_id', 'Finish', 'finish'),
            new VariantColumn('note', 'Note'),
            new VariantColumn('edition', 'Edition'),
        ]);

        static::assertSame(
            [
                'label'             => 'A3',
                'price'             => 4_950,
                'shipping_class_id' => 2,
                'stock'             => null,
                'finish_id'         => 'matte',
                'note'              => null,
                'edition'           => null,
            ],
            $row->values($declaration),
        );
    }
}
