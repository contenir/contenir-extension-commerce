<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Commerce\Variant\PostedVariant;
use Contenir\Extension\Commerce\Variant\VariantColumn;
use Contenir\Extension\Commerce\Variant\VariantsDeclaration;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class PostedVariantTest extends TestCase
{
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
                'stock'             => null,
                'shipping_class_id' => 2,
                'finish_id'         => 'matte',
                'note'              => null,
                'edition'           => null,
            ],
            $row->values($declaration),
        );
    }
}
