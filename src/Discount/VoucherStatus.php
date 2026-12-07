<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Discount\VoucherProblem;
use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Commerce\Money\Money;
use DateTimeImmutable;

/**
 * Where a voucher stands now, as its badge reads: active, scheduled (not
 * started), expired, or used up, by contenir-commerce's own voucher rules in
 * their order; or invalid, when the rules stored for it can't be built.
 */
enum VoucherStatus: string
{
    case Active    = 'active';
    case Scheduled = 'scheduled';
    case Expired   = 'expired';
    case UsedUp    = 'used_up';
    case Invalid   = 'invalid';

    /**
     * The voucher's status at $now, asking its rules why it can't be used for
     * items costing exactly its minimum spend, so only its dates and uses
     * decide.
     */
    public static function of(VoucherEntity $voucher, DateTimeImmutable $now): self
    {
        try {
            $problem = $voucher->rules()->problemFor(
                Money::fromCents($voucher->minimumSpend ?? 0),
                $voucher->timesUsed,
                $now,
            );
        } catch (InvalidArgumentException) {
            return self::Invalid;
        }

        return match ($problem) {
            VoucherProblem::NotStarted                                       => self::Scheduled,
            VoucherProblem::Expired                                          => self::Expired,
            VoucherProblem::UsedUp                                           => self::UsedUp,
            VoucherProblem::Unknown, VoucherProblem::BelowMinimumSpend, null => self::Active,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Active    => 'Active',
            self::Scheduled => 'Scheduled',
            self::Expired   => 'Expired',
            self::UsedUp    => 'Used up',
            self::Invalid   => 'Invalid',
        };
    }

    /**
     * The dashboard's badge tone for the status.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active                => 'success-muted',
            self::Scheduled             => 'info-muted',
            self::Expired, self::UsedUp => 'secondary',
            self::Invalid               => 'destructive-muted',
        };
    }
}
