<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Shipping;

use Contenir\Extension\Commerce\Shipping\NewRows;
use Contenir\Extension\Commerce\Shipping\RateCell;
use Contenir\Extension\Commerce\Shipping\RateRow;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;

#[Group('unit')]
final class NewRowsTest extends TestCase
{
    #[Test]
    public function findsNoRowsWithoutNames(): void
    {
        static::assertSame([], NewRows::of(['weight' => ['1']], [3]));
    }

    #[Test]
    public function readsMissingColumnsAsBlank(): void
    {
        $rows = NewRows::of(['name' => ['Book'], 'first' => 'not a column'], [3]);

        static::assertEquals([['Book', '', new RateCell()]], array_map(
            static fn(RateRow $row): array => [$row->name, $row->weight, $row->cell(3)],
            $rows,
        ));
    }

    #[Test]
    public function turnsPostedColumnsIntoRowsLeavingOutEmptyOnes(): void
    {
        $rows = NewRows::of(
            [
                'name'   => ['Book', '', 'Poster'],
                'weight' => ['1', '', ''],
                'first'  => [3 => ['10', '', ''], 4 => ['', '', '20']],
                'extra'  => [3 => ['5', '', ''], 4 => ['', '', '2']],
            ],
            [3, 4],
        );

        static::assertEquals(
            [
                ['Book', '1', new RateCell('10', '5'), new RateCell()],
                ['Poster', '', new RateCell(), new RateCell('20', '2')],
            ],
            array_map(static fn(RateRow $row): array => [
                $row->name,
                $row->weight,
                $row->cell(3),
                $row->cell(4),
            ], $rows),
        );
    }
}
