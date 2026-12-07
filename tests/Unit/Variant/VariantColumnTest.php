<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Api\Section\Element;
use Contenir\Extension\Commerce\Variant\VariantColumn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class VariantColumnTest extends TestCase
{
    /**
     * @return array<string, array{string, ?VariantColumn}>
     */
    public static function columnProvider(): array
    {
        return [
            'typed, with its label'                 => [
                '<column name="note" label="Note"/>',
                new VariantColumn('note', 'Note'),
            ],
            'typed, labelled by its name'           => [
                '<column name="edition_size"/>',
                new VariantColumn('edition_size', 'Edition size'),
            ],
            'chosen from a table'                   => [
                '<column name="finish_id" label="Finish" table="finish" value="code" text="name"/>',
                new VariantColumn('finish_id', 'Finish', 'finish', 'code', 'name'),
            ],
            'chosen by its own name and the title'  => [
                '<column name="finish_id" label="Finish" table="finish"/>',
                new VariantColumn('finish_id', 'Finish', 'finish', 'finish_id', 'title'),
            ],
            'with no name'                          => ['<column label="Finish"/>', null],
            'with a name that is not a column name' => ['<column name="Finish Id"/>', null],
            'one every shop has'                    => ['<column name="price"/>', null],
            'from a table not named plainly'        => ['<column name="finish_id" table="finish; drop"/>', null],
            'by a value not named plainly'          => ['<column name="finish_id" table="finish" value="1"/>', null],
            'shown by a text not named plainly'     => ['<column name="finish_id" table="finish" text="a b"/>', null],
        ];
    }

    #[Test]
    public function isChosenWhenItNamesATable(): void
    {
        static::assertSame(
            [true, false],
            [
                (new VariantColumn('finish_id', 'Finish', 'finish'))->isChosen(),
                (new VariantColumn('note', 'Note'))->isChosen(),
            ],
        );
    }

    #[Test]
    #[DataProvider('columnProvider')]
    public function readsTheColumnAnElementDeclares(string $xml, ?VariantColumn $expected): void
    {
        static::assertEquals($expected, VariantColumn::read(Element::parse($xml)));
    }
}
