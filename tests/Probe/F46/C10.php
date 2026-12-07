<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Form;

use Contenir\Extension\Commerce\Form\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class DecimalTest extends TestCase
{
    /**
     * @return array<string, array{int, int, string}>
     */
    public static function formatProvider(): array
    {
        return [
            'dollars and cents' => [2_475, 2, '24.75'],
            'whole dollars'     => [800, 2, '8.00'],
            'cents alone'       => [5, 2, '0.05'],
            'nothing'           => [0, 2, '0.00'],
            'grams as kilos'    => [2_250, 3, '2.250'],
        ];
    }

    /**
     * @return array<string, array{string, int, ?int}>
     */
    public static function parseProvider(): array
    {
        return [
            'dollars and cents'       => ['24.75', 2, 2_475],
            'whole dollars'           => ['8', 2, 800],
            'one decimal place'       => ['8.5', 2, 850],
            'zero'                    => ['0', 2, 0],
            'as money is shown'       => ['$1,250.00', 2, 125_000],
            'a percentage'            => ['12.5%', 2, 1_250],
            'with spaces around'      => ['  3.10 ', 2, 310],
            'kilograms as grams'      => ['2.25', 3, 2_250],
            'grams to the gram'       => ['0.125', 3, 125],
            'nothing'                 => ['', 2, null],
            'too many decimal places' => ['1.005', 2, null],
            'negative'                => ['-5', 2, null],
            'not a number'            => ['ten', 2, null],
            'a decimal point alone'   => ['12.', 2, null],
            'too large'               => ['1000000000', 2, null],
            'a line after it'         => ["12\n", 2, null],
        ];
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function trimmedProvider(): array
    {
        return [
            'some decimals'  => [2_250, 3, '2.25'],
            'a whole number' => [2_000, 3, '2'],
            'all decimals'   => [1_125, 3, '1.125'],
            'ten'            => [10_000, 3, '10'],
        ];
    }

    #[Test]
    #[DataProvider('parseProvider')]
    public function readsANumberAsStaffTypeIt(string $typed, int $places, ?int $value): void
    {
        static::assertSame($value, Decimal::parse($typed, $places));
    }

    #[Test]
    #[DataProvider('trimmedProvider')]
    public function showsANumberWithoutTrailingZeros(int $value, int $places, string $shown): void
    {
        static::assertSame($shown, Decimal::trimmed($value, $places));
    }

    #[Test]
    #[DataProvider('formatProvider')]
    public function showsAWholeNumberOfTheSmallestUnitWithEveryDecimal(int $value, int $places, string $shown): void
    {
        static::assertSame($shown, Decimal::format($value, $places));
    }
}
