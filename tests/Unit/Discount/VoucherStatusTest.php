<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Extension\Commerce\Discount\VoucherStatus;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\VoucherFactory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class VoucherStatusTest extends TestCase
{
    /**
     * @return array<string, array{VoucherStatus, string, string}>
     */
    public static function badgeProvider(): array
    {
        return [
            'active'    => [VoucherStatus::Active, 'Active', 'success-muted'],
            'scheduled' => [VoucherStatus::Scheduled, 'Scheduled', 'info-muted'],
            'expired'   => [VoucherStatus::Expired, 'Expired', 'secondary'],
            'used up'   => [VoucherStatus::UsedUp, 'Used up', 'secondary'],
            'invalid'   => [VoucherStatus::Invalid, 'Invalid', 'destructive-muted'],
        ];
    }

    /**
     * @return array<string, array{VoucherEntity, VoucherStatus}>
     */
    public static function voucherProvider(): array
    {
        return [
            'open-ended'           => [VoucherFactory::make(), VoucherStatus::Active],
            'within its dates'     => [
                VoucherFactory::make(
                    starts: '2027-02-01',
                    ends: '2027-03-01',
                ),
                VoucherStatus::Active,
            ],
            'with a minimum spend' => [VoucherFactory::make(minimum: 50_000), VoucherStatus::Active],
            'with uses left'       => [
                VoucherFactory::make(
                    limit: 2,
                    used: 1,
                ),
                VoucherStatus::Active,
            ],
            'not started'          => [VoucherFactory::make(starts: '2027-02-05'), VoucherStatus::Scheduled],
            'starting now'         => [VoucherFactory::make(starts: '2027-02-04 10:00'), VoucherStatus::Active],
            'ended'                => [VoucherFactory::make(ends: '2027-02-04 10:00'), VoucherStatus::Expired],
            'used up'              => [
                VoucherFactory::make(
                    limit: 1,
                    used: 1,
                ),
                VoucherStatus::UsedUp,
            ],
            'ended and used up'    => [
                VoucherFactory::make(
                    ends: '2027-02-01',
                    limit: 1,
                    used: 1,
                ),
                VoucherStatus::Expired,
            ],
            'with no discount'     => [VoucherFactory::make(value: 0), VoucherStatus::Invalid],
            'over 100%'            => [
                VoucherFactory::make(VoucherDiscountType::Percentage, value: 10_001),
                VoucherStatus::Invalid,
            ],
            'a negative minimum'   => [VoucherFactory::make(minimum: -1), VoucherStatus::Invalid],
        ];
    }

    #[Test]
    #[DataProvider('badgeProvider')]
    public function drawsEachStatusAsABadge(VoucherStatus $status, string $label, string $tone): void
    {
        static::assertSame([$label, $tone], [$status->label(), $status->tone()]);
    }

    #[Test]
    #[DataProvider('voucherProvider')]
    public function saysWhereAVoucherStandsNow(VoucherEntity $voucher, VoucherStatus $status): void
    {
        static::assertSame($status, VoucherStatus::of($voucher, new DateTimeImmutable('2027-02-04 10:00')));
    }
}
