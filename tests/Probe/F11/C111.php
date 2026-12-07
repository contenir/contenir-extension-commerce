<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Extension\Commerce\Discount\VoucherForm;
use Contenir\Extension\Commerce\Discount\ZeroTotalCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class ZeroTotalCheckTest extends TestCase
{
    /**
     * @return array<string, array{VoucherForm, array<string, string>}>
     */
    public static function formProvider(): array
    {
        $amount     = VoucherDiscountType::Amount;
        $percentage = VoucherDiscountType::Percentage;
        $above      = ['minimum' => ZeroTotalCheck::ABOVE_THE_AMOUNT];
        $all        = ['amount' => ZeroTotalCheck::LESS_THAN_ALL];

        return [
            'an amount with a minimum above it' => [new VoucherForm('A', $amount, '50', '50.01'), []],
            'an amount with a minimum of it'    => [new VoucherForm('A', $amount, '50', '50'), $above],
            'an amount with a minimum below it' => [new VoucherForm('A', $amount, '50', '20'), $above],
            'an amount with no minimum'         => [new VoucherForm('A', $amount, '50'), $above],
            'a part percentage'                 => [new VoucherForm('A', $percentage, '99.99'), []],
            'all of the items'                  => [new VoucherForm('A', $percentage, '100'), $all],
            'no amount yet'                     => [new VoucherForm('A', $amount, ''), []],
            'a zero amount'                     => [new VoucherForm('A', $amount, '0'), []],
        ];
    }

    /**
     * @param array<string, string> $problems
     */
    #[Test]
    #[DataProvider('formProvider')]
    public function refusesAVoucherThatCouldBringAnOrderToZero(VoucherForm $form, array $problems): void
    {
        static::assertSame($problems, ZeroTotalCheck::of($form));
    }
}
