<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Extension\Commerce\Discount\VoucherTerms;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\VoucherFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class VoucherTermsTest extends TestCase
{
    /**
     * @return array<string, array{VoucherEntity, string}>
     */
    public static function discountProvider(): array
    {
        return [
            'an amount'             => [VoucherFactory::make(value: 5_000), '$50.00 off items'],
            'an amount and minimum' => [
                VoucherFactory::make(
                    value: 5_000,
                    minimum: 50_000,
                ),
                '$50.00 off items, min. $500.00',
            ],
            'a percentage'          => [VoucherFactory::make(VoucherDiscountType::Percentage, 1_000), '10% off items'],
            'a part percentage'     => [
                VoucherFactory::make(VoucherDiscountType::Percentage, 1_250),
                '12.5% off items',
            ],
        ];
    }

    /**
     * @return array<string, array{VoucherEntity, string}>
     */
    public static function usedProvider(): array
    {
        return [
            'no limit' => [VoucherFactory::make(used: 4), '4 · no limit'],
            'a limit'  => [VoucherFactory::make(limit: 1), '0 of 1'],
        ];
    }

    /**
     * @return array<string, array{VoucherEntity, string}>
     */
    public static function validProvider(): array
    {
        return [
            'both days'      => [
                VoucherFactory::make(
                    starts: '2027-02-01',
                    ends: '2027-04-01',
                ),
                '1 Feb 2027 – 31 Mar 2027',
            ],
            'from a day'     => [VoucherFactory::make(starts: '2027-02-01'), 'From 1 Feb 2027'],
            'until a day'    => [VoucherFactory::make(ends: '2027-04-01'), 'Until 31 Mar 2027'],
            'ending mid-day' => [VoucherFactory::make(ends: '2027-03-31 17:00'), 'Until 31 Mar 2027'],
            'any time'       => [VoucherFactory::make(), 'Any time'],
        ];
    }

    #[Test]
    public function hasNoLastDayWithoutAnEnd(): void
    {
        static::assertNull(VoucherTerms::lastDay(VoucherFactory::make()));
    }

    #[Test]
    #[DataProvider('usedProvider')]
    public function saysHowOftenAVoucherHasBeenUsed(VoucherEntity $voucher, string $used): void
    {
        static::assertSame($used, VoucherTerms::used($voucher));
    }

    #[Test]
    #[DataProvider('discountProvider')]
    public function saysWhatAVoucherTakesOff(VoucherEntity $voucher, string $discount): void
    {
        static::assertSame($discount, VoucherTerms::discount($voucher));
    }

    #[Test]
    #[DataProvider('validProvider')]
    public function saysWhenAVoucherCanBeUsed(VoucherEntity $voucher, string $valid): void
    {
        static::assertSame($valid, VoucherTerms::valid($voucher));
    }
}
