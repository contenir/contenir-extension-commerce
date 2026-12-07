<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Form;

use function intdiv;
use function preg_match;
use function rtrim;
use function sprintf;
use function str_pad;
use function str_replace;

use const STR_PAD_RIGHT;

/**
 * A number staff type into a form, with up to a few decimal places, kept as
 * a whole number of its smallest unit: dollars and cents as cents ("24.75"
 * is 2,475), a percentage as hundredths of a percent ("12.5%" is 1,250), or
 * kilograms as grams ("2.25" is 2,250 with three places).
 */
final class Decimal
{
    /**
     * $value, a whole number of the smallest unit, with all $places decimals,
     * as staff read it: "24.75".
     */
    public static function format(int $value, int $places): string
    {
        $unit = self::unit($places);

        return sprintf("%d.%0{$places}d", intdiv($value, $unit), $value % $unit);
    }

    /**
     * $typed as a whole number of its smallest unit, ignoring spaces, commas,
     * a dollar sign and a percent sign; null when it is not a number of at
     * least zero with at most $places decimals.
     */
    public static function parse(string $typed, int $places): ?int
    {
        $parts = [];
        $plain = str_replace([',', '$', '%', ' '], replace: '', subject: $typed);
        if (1 !== preg_match("/^(?<whole>\\d{1,9})(?:\\.(?<part>\\d{1,{$places}}))?$/D", $plain, $parts)) {
            return null;
        }

        return (
            ((int) ($parts['whole'] ?? '0') * self::unit($places))
                + (int) str_pad($parts['part'] ?? '', length: $places, pad_string: '0', pad_type: STR_PAD_RIGHT)
        );
    }

    /**
     * $value as format() shows it without the trailing zeros: "2.25", "2".
     */
    public static function trimmed(int $value, int $places): string
    {
        return rtrim(rtrim(self::format($value, $places), characters: '0'), characters: '.');
    }

    /**
     * How many of the smallest unit make one: 100 cents to the dollar.
     */
    private static function unit(int $places): int
    {
        $unit = 1;
        for ($place = 0; $place < $places; $place++) {
            $unit *= 10;
        }

        return $unit;
    }
}
