<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Commerce\Money\Money;
use Contenir\Extension\Commerce\Form\Decimal;
use DateTimeImmutable;

/**
 * A voucher's terms as staff read them: what it takes off ("10% off items",
 * "$50.00 off items, min. $500.00"), when it can be used ("1 Feb 2027 – 31
 * Mar 2027", "From 1 Feb 2027", "Until 31 Mar 2027", "Any time"), and how
 * often it has been used against its limit ("4 · no limit", "0 of 1"). A
 * voucher saved here ends at the start of the day after its last day, and
 * that last day is the one shown.
 */
final class VoucherTerms
{
    private const string DATE = 'j M Y';

    public static function discount(VoucherEntity $voucher): string
    {
        $off = VoucherDiscountType::Percentage === $voucher->discountType
            ? Decimal::trimmed($voucher->discountValue, 2) . '%'
            : Money::fromCents($voucher->discountValue)->format();

        return null === $voucher->minimumSpend
            ? "{$off} off items"
            : "{$off} off items, min. " . Money::fromCents($voucher->minimumSpend)->format();
    }

    /**
     * The last day a voucher can be used, or null when it has no end: the
     * day before an end at midnight, or the day of an end at another time.
     */
    public static function lastDay(VoucherEntity $voucher): ?DateTimeImmutable
    {
        $end = $voucher->endsAt;

        return '000000' === $end?->format('His') ? $end->modify('-1 day') : $end;
    }

    public static function used(VoucherEntity $voucher): string
    {
        return null === $voucher->usageLimit
            ? "{$voucher->timesUsed} · no limit"
            : "{$voucher->timesUsed} of {$voucher->usageLimit}";
    }

    public static function valid(VoucherEntity $voucher): string
    {
        $from  = $voucher->startsAt?->format(self::DATE);
        $until = self::lastDay($voucher)?->format(self::DATE);

        return match (true) {
            null !== $from && null !== $until => "{$from} – {$until}",
            null !== $from                    => "From {$from}",
            null !== $until                   => "Until {$until}",
            default                           => 'Any time',
        };
    }
}
