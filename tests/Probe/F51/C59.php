<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Shipping;

use Contenir\Extension\Commerce\Shipping\RateCell;
use Contenir\Extension\Commerce\Shipping\RateGrid;
use Contenir\Extension\Commerce\Shipping\RateRow;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\ShippingFactory;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;

#[Group('unit')]
final class RateGridTest extends TestCase
{
    /**
     * Each row's name and its prices in zones 3 and 4.
     *
     * @return list<array{string, RateCell, RateCell}>
     */
    private static function shown(RateGrid $grid): array
    {
        return array_map(
            static fn(RateRow $row): array => [$row->name, $row->cell(3), $row->cell(4)],
            $grid->rows,
        );
    }

    #[Test]
    public function isValidWithNoProblems(): void
    {
        $grid = RateGrid::posted(
            ['class' => [1 => ['name' => 'Book']]],
            [ShippingFactory::zone(3, 'Home')],
            [ShippingFactory::class(1, 'Book')],
            [],
        );

        static::assertSame([[], true], [$grid->problems(), $grid->isValid()]);
    }

    #[Test]
    public function namesEachProblemByItsRowAndZone(): void
    {
        $grid = RateGrid::posted(
            [
                'class' => [1 => ['name' => 'Book', 'weight' => 'heavy', 'first' => [4 => '1']]],
                'new'   => ['name' => [''], 'weight' => ['1']],
            ],
            [ShippingFactory::zone(3, 'Home'), ShippingFactory::zone(4, 'Away')],
            [ShippingFactory::class(1, 'Book')],
            [],
        );

        static::assertSame(
            [
                [
                    'Book: Enter the weight in kilograms, such as 2.25.',
                    'Book, Away: Enter both prices, or neither for no rate.',
                    'New class: Name the class.',
                ],
                false,
            ],
            [$grid->problems(), $grid->isValid()],
        );
    }

    #[Test]
    public function readsTheStoredClassesWithTheirRates(): void
    {
        $grid = RateGrid::stored(
            [ShippingFactory::zone(3, 'Home'), ShippingFactory::zone(4, 'Away')],
            [ShippingFactory::class(1, 'Book'), ShippingFactory::class(2, 'Poster')],
            [ShippingFactory::rate(1, 3, 1_000, 500), ShippingFactory::rate(2, 4, 2_000, 0)],
        );

        static::assertEquals(
            [
                ['Book', new RateCell('10.00', '5.00'), new RateCell()],
                ['Poster', new RateCell(), new RateCell('20.00', '0.00')],
            ],
            self::shown($grid),
        );
    }

    #[Test]
    public function readsWhatWasPostedKeepingClassesNotPostedAsStored(): void
    {
        $grid = RateGrid::posted(
            [
                'class' => [
                    1 => ['name' => 'Large book', 'first' => [3 => '12'], 'extra' => [3 => '6']],
                    2 => 'not fields',
                ],
                'new'   => ['name' => ['Calendar'], 'first' => [4 => ['4']], 'extra' => [4 => ['1']]],
            ],
            [ShippingFactory::zone(3, 'Home'), ShippingFactory::zone(4, 'Away')],
            [ShippingFactory::class(1, 'Book'), ShippingFactory::class(2, 'Poster')],
            [ShippingFactory::rate(2, 4, 2_000, 0)],
        );

        static::assertEquals(
            [
                ['Large book', new RateCell('12', '6'), new RateCell()],
                ['Poster', new RateCell(), new RateCell('20.00', '0.00')],
                ['Calendar', new RateCell(), new RateCell('4', '1')],
            ],
            self::shown($grid),
        );
    }
}
