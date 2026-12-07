<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Discount\VoucherRules;
use Contenir\Commerce\Money\Money;
use Contenir\Extension\Commerce\Discount\VoucherForm;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\VoucherFactory;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use const DATE_ATOM;

#[Group('unit')]
final class VoucherFormTest extends TestCase
{
    private const string ZONE = 'Australia/Sydney';

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function validProvider(): array
    {
        return [
            'an amount'          => [['code' => 'A', 'amount' => '0.01']],
            'all of 100%'        => [['code' => 'A', 'type' => 'percentage', 'amount' => '100']],
            'a one-day window'   => [
                ['code' => 'A', 'amount' => '5', 'starts' => '2027-02-01', 'ends' => '2027-02-01'],
            ],
            'a limit and a min.' => [['code' => 'A', 'amount' => '5', 'limit' => '1', 'minimum' => '0']],
        ];
    }

    #[Test]
    public function addsProblems(): void
    {
        $form = (new VoucherForm(errors: ['code' => 'Enter a code.']))->withErrors(['amount' => 'Enter an amount.']);

        static::assertSame(
            [['code' => 'Enter a code.', 'amount' => 'Enter an amount.'], false],
            [$form->errors, $form->isValid()],
        );
    }

    /**
     * @param array<string, string> $posted
     */
    #[Test]
    #[DataProvider('validProvider')]
    public function makesRulesContenirCommerceAccepts(array $posted): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $form = VoucherForm::posted($posted, $zone);
        $min  = $form->minimumSpend();

        static::assertInstanceOf(VoucherRules::class, new VoucherRules(
            $form->type,
            $form->value(),
            null === $min ? null : Money::fromCents($min),
            $form->startsAt($zone),
            $form->endsAt($zone),
            $form->usageLimit(),
        ));
    }

    #[Test]
    public function readsAPostOfTheWrongShapesAsBlank(): void
    {
        $form = VoucherForm::posted([
            'code'   => ['SAVE'],
            'type'   => 'free',
            'amount' => 10,
        ], new DateTimeZone(self::ZONE));

        static::assertSame(['', VoucherDiscountType::Amount, '', 0], [
            $form->code,
            $form->type,
            $form->amount,
            $form->value(),
        ]);
    }

    #[Test]
    public function readsBlankFieldsAsNoLimits(): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $form = VoucherForm::posted(['code' => 'SAVE', 'type' => 'percentage', 'amount' => '10', 'limit' => ''], $zone);

        static::assertSame(
            [VoucherDiscountType::Percentage, 1_000, null, null, null, null, true],
            [
                $form->type,
                $form->value(),
                $form->minimumSpend(),
                $form->usageLimit(),
                $form->startsAt($zone),
                $form->endsAt($zone),
                $form->isValid(),
            ],
        );
    }

    #[Test]
    public function readsWhatStaffPosted(): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $form = VoucherForm::posted(
            [
                'code'    => ' gallery50 ',
                'type'    => 'percentage',
                'amount'  => '12.5',
                'minimum' => '$500',
                'limit'   => '3',
                'starts'  => '2027-02-01',
                'ends'    => '2027-03-31',
            ],
            $zone,
        );

        static::assertSame(
            [
                'GALLERY50',
                VoucherDiscountType::Percentage,
                1_250,
                50_000,
                3,
                '2027-02-01T00:00:00+11:00',
                '2027-04-01T00:00:00+11:00',
                [],
            ],
            [
                $form->code,
                $form->type,
                $form->value(),
                $form->minimumSpend(),
                $form->usageLimit(),
                $form->startsAt($zone)?->format(DATE_ATOM),
                $form->endsAt($zone)?->format(DATE_ATOM),
                $form->errors,
            ],
        );
    }

    #[Test]
    public function showsAStoredAmountVoucher(): void
    {
        $form = VoucherForm::of(VoucherFactory::make(
            value: 5_000,
            minimum: 50_000,
            starts: '2027-02-01',
            ends: '2027-04-01',
            limit: 1,
        ));

        static::assertSame(
            ['SAVE10', VoucherDiscountType::Amount, '50.00', '500.00', '1', '2027-02-01', '2027-03-31', true],
            [
                $form->code,
                $form->type,
                $form->amount,
                $form->minimum,
                $form->limit,
                $form->starts,
                $form->ends,
                $form->isValid(),
            ],
        );
    }

    #[Test]
    public function showsAStoredPercentageVoucherWithNoLimitsBlank(): void
    {
        $form = VoucherForm::of(VoucherFactory::make(VoucherDiscountType::Percentage, 1_250));

        static::assertSame(
            [VoucherDiscountType::Percentage, '12.5', '', '', '', ''],
            [$form->type, $form->amount, $form->minimum, $form->limit, $form->starts, $form->ends],
        );
    }
}
