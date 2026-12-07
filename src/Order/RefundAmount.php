<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Money\Money;

use function preg_match;
use function str_pad;
use function str_replace;

use const STR_PAD_RIGHT;

/**
 * An amount staff type to refund, in dollars and cents as they write it
 * ("25", "25.5", "$1,250.00"), as Money; null when it isn't an amount above
 * zero.
 */
final class RefundAmount
{
    public static function of(string $typed): ?Money
    {
        $parts = [];
        $plain = str_replace([',', '$', ' '], replace: '', subject: $typed);
        if (1 !== preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/D', $plain, $parts)) {
            return null;
        }

        $dollars = (int) ($parts[1] ?? '0');
        $cents   = ($dollars * 100)
        + (int) str_pad($parts[2] ?? '', length: 2, pad_string: '0', pad_type: STR_PAD_RIGHT);

        return 0 === $cents ? null : Money::fromCents($cents);
    }
}
