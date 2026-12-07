<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\TestAsset\Factory;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Model\Entity\VoucherEntity;
use DateTimeImmutable;

/**
 * Vouchers as contenir-commerce would have loaded them, for tests that need
 * no database: $10 off, usable any time by any number of orders, unless
 * told otherwise.
 */
final class VoucherFactory
{
    /**
     * @mago-expect lint:excessive-parameter-list One parameter for each rule a test may set.
     */
    public static function make(
        VoucherDiscountType $type = VoucherDiscountType::Amount,
        int $value = 1_000,
        ?int $minimum = null,
        ?string $starts = null,
        ?string $ends = null,
        ?int $limit = null,
        int $used = 0,
    ): VoucherEntity {
        $voucher                = new VoucherEntity();
        $voucher->voucherId     = 1;
        $voucher->code          = 'SAVE10';
        $voucher->discountType  = $type;
        $voucher->discountValue = $value;
        $voucher->minimumSpend  = $minimum;
        $voucher->startsAt      = null === $starts ? null : new DateTimeImmutable($starts);
        $voucher->endsAt        = null === $ends ? null : new DateTimeImmutable($ends);
        $voucher->usageLimit    = $limit;
        $voucher->timesUsed     = $used;

        return $voucher;
    }
}
