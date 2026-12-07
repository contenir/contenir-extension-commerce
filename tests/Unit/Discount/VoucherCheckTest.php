<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Discount;

use Contenir\Extension\Commerce\Discount\VoucherCheck;
use Contenir\Extension\Commerce\Discount\VoucherForm;
use Contenir\Extension\Commerce\Discount\ZeroTotalCheck;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

#[Group('unit')]
final class VoucherCheckTest extends TestCase
{
    /**
     * @return array<string, array{array<string, string>, array<string, string>}>
     */
    public static function postedProvider(): array
    {
        $fine = ['code' => 'SAVE10', 'amount' => '10', 'minimum' => '50'];

        return [
            'all fine'                 => [$fine, []],
            'no code'                  => [['code' => ''] + $fine, ['code' => 'Enter a code.']],
            'a code with a space'      => [['code' => 'SAVE 10'] + $fine, ['code' => 'Use letters and numbers only.']],
            'a code with a dash'       => [['code' => 'SAVE-10'] + $fine, ['code' => 'Use letters and numbers only.']],
            'a code too long'          => [
                ['code' => str_repeat('A', times: 65)] + $fine,
                [
                    'code' => 'Keep the code to 64 characters.',
                ],
            ],
            'no amount'                => [
                ['amount' => ''] + $fine,
                [
                    'amount' => 'Enter the amount in dollars and cents, above zero.',
                ],
            ],
            'a zero amount'            => [
                ['amount' => '0.00'] + $fine,
                [
                    'amount' => 'Enter the amount in dollars and cents, above zero.',
                ],
            ],
            'no percentage'            => [
                ['type' => 'percentage', 'amount' => 'ten'] + $fine,
                [
                    'amount' => 'Enter a percentage above zero, such as 12.5.',
                ],
            ],
            'a zero percentage'        => [
                ['type' => 'percentage', 'amount' => '0'] + $fine,
                [
                    'amount' => 'Enter a percentage above zero, such as 12.5.',
                ],
            ],
            'over 100%'                => [
                ['type' => 'percentage', 'amount' => '100.01'] + $fine,
                ['amount' => 'Enter a percentage of at most 100.'],
            ],
            'all of 100%'              => [
                ['type' => 'percentage', 'amount' => '100'] + $fine,
                ['amount' => ZeroTotalCheck::LESS_THAN_ALL],
            ],
            'no minimum spend'         => [
                ['minimum' => ''] + $fine,
                ['minimum' => ZeroTotalCheck::ABOVE_THE_AMOUNT],
            ],
            'a minimum of the amount'  => [
                ['minimum' => '10.00'] + $fine,
                ['minimum' => ZeroTotalCheck::ABOVE_THE_AMOUNT],
            ],
            'a minimum just above'     => [['minimum' => '10.01'] + $fine, []],
            'a minimum, not an amount' => [
                ['minimum' => 'some'] + $fine,
                [
                    'minimum' => 'Enter the minimum spend in dollars and cents, or leave it blank for none.',
                ],
            ],
            'a limit of none'          => [
                ['limit' => '0'] + $fine,
                ['limit' => 'Choose how many times the code can be used.'],
            ],
            'a limit, not a number'    => [
                ['limit' => 'many'] + $fine,
                ['limit' => 'Choose how many times the code can be used.'],
            ],
            'a first day, not a day'   => [
                ['starts' => '2027-02-30'] + $fine,
                ['starts' => 'Enter the first day as a date.'],
            ],
            'a last day, not a day'    => [['ends' => 'March'] + $fine, ['ends' => 'Enter the last day as a date.']],
            'ending before starting'   => [
                ['starts' => '2027-02-02', 'ends' => '2027-02-01'] + $fine,
                [
                    'ends' => 'End on or after the first day.',
                ],
            ],
        ];
    }

    /**
     * @param array<string, string> $posted
     * @param array<string, string> $errors
     */
    #[Test]
    #[DataProvider('postedProvider')]
    public function saysWhatIsWrongWithAVoucher(array $posted, array $errors): void
    {
        $zone = new DateTimeZone('Australia/Sydney');

        static::assertSame($errors, VoucherCheck::of(VoucherForm::posted($posted, $zone), $zone));
    }
}
