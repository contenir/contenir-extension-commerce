<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Api\Section\Element;
use Contenir\Extension\Api\Section\SectionBlock;
use Contenir\Extension\Commerce\Variant\VariantColumn;
use Contenir\Extension\Commerce\Variant\VariantsDeclaration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class VariantsDeclarationTest extends TestCase
{
    /**
     * @return array<string, array{string, ?VariantsDeclaration}>
     */
    public static function blockProvider(): array
    {
        return [
            'the defaults'                 => ['<commerce><variants/></commerce>', new VariantsDeclaration()],
            'its field and key'            => [
                '<commerce><variants field="options" key="page_id"/></commerce>',
                new VariantsDeclaration('options', 'page_id', 'page_id'),
            ],
            'a record key of its own'      => [
                '<commerce><variants key="page_id" record-key="id"/></commerce>',
                new VariantsDeclaration('variants', 'page_id', 'id'),
            ],
            'its columns, leaving out bad' => [
                '<commerce><variants><column name="price"/><column name="note"/><other name="x"/></variants></commerce>',
                new VariantsDeclaration(columns: [new VariantColumn('note', 'Note')]),
            ],
            'no variants'                  => ['<commerce><other/></commerce>', null],
            'a field named wrongly'        => ['<commerce><variants field="Variants!"/></commerce>', null],
            'a key named wrongly'          => ['<commerce><variants key="page id"/></commerce>', null],
            'a record key named wrongly'   => ['<commerce><variants record-key="1d"/></commerce>', null],
        ];
    }

    #[Test]
    #[DataProvider('blockProvider')]
    public function readsWhatTheSectionsBlockSays(string $xml, ?VariantsDeclaration $expected): void
    {
        static::assertEquals(
            $expected,
            VariantsDeclaration::of(new SectionBlock('library.shop.products', Element::parse($xml))),
        );
    }

    #[Test]
    public function refusesAFieldNameEndingInANewLine(): void
    {
        $variants = new Element('variants', ['field' => "variants\n"]);

        static::assertNull(VariantsDeclaration::of(new SectionBlock(
            'library.shop.products',
            new Element('commerce', children: [$variants]),
        )));
    }

    #[Test]
    public function saysNothingForASectionWithNoBlock(): void
    {
        static::assertNull(VariantsDeclaration::of(null));
    }
}
