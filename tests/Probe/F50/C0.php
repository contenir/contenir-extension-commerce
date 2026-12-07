<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Shipping;

use Contenir\Extension\Commerce\Shipping\RateCell;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\ShippingFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RateCellTest extends TestCase
{
    /**
     * @return array<string, array{string, string, ?string, array{int, int}|null}>
     */
    public static function pricesProvider(): array
    {
        $both    = 'Enter both prices, or neither for no rate.';
        $amounts = 'Enter the prices in dollars and cents, such as 24.75.';

        return [
            'no rate'                   => ['', '', null, null],
            'a rate'                    => ['24.75', '8.20', null, [2_475, 820]],
            'free'                      => ['0', '0.00', null, [0, 0]],
            'no first-item price'       => ['', '8.20', $both, null],
            'no each-additional'        => ['24.75', '', $both, null],
            'a first item, not a price' => ['free', '0', $amounts, null],
            'an extra, not a price'     => ['8', '-1', $amounts, null],
        ];
    }

    #[Test]
    public function isBlankWithNeitherPrice(): void
    {
        static::assertSame([true, false, false], [
            (new RateCell())->isBlank(),
            (new RateCell('1', ''))->isBlank(),
            (new RateCell('', '1'))->isBlank(),
        ]);
    }

    /**
     * @param array{int, int}|null $rate
     */
    #[Test]
    #[DataProvider('pricesProvider')]
    public function readsAZonesPricesAndSaysWhatIsWrong(
        string $first,
        string $extra,
        ?string $problem,
        ?array $rate,
    ): void {
        $cell = new RateCell($first, $extra);

        static::assertSame([$problem, $rate], [$cell->problem(), $cell->rate()]);
    }

    #[Test]
    public function showsAStoredRateInDollarsAndCents(): void
    {
        $cell = RateCell::of(ShippingFactory::rate(1, 2, 2_475, 0));

        static::assertSame(['24.75', '0.00', false], [$cell->first, $cell->extra, $cell->isBlank()]);
    }
}
