<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Discount\VoucherRules;
use Contenir\Extension\Commerce\Form\Day;
use Contenir\Extension\Commerce\Form\Decimal;
use DateTimeZone;

use function array_filter;
use function ctype_digit;
use function mb_strlen;
use function preg_match;
use function sprintf;

/**
 * What is wrong with a voucher's form, field by field, in staff's words. It
 * checks what contenir-commerce's VoucherRules check (an amount above zero, a
 * percentage of at most 100, an end after the start, a limit of at least
 * one) and what the form itself needs: a code of letters and numbers, and
 * amounts and days that read as such.
 */
final class VoucherCheck
{
    /**
     * @return array<string, string> What is wrong, by field
     */
    public static function of(VoucherForm $form, DateTimeZone $zone): array
    {
        return array_filter([
            'code'   => self::code($form->code),
            'amount' => self::amount($form->type, Decimal::parse($form->amount, 2)),
            'minimum' =>
                '' === $form->minimum || null !== $form->minimumSpend()
                    ? null
                    : 'Enter the minimum spend in dollars and cents, or leave it blank for none.',
            'limit' =>
                '' === $form->limit || ctype_digit($form->limit) && (int) $form->limit > 0
                    ? null
                    : 'Choose how many times the code can be used.',
            'starts' => Day::isBlankOrDay($form->starts, $zone) ? null : 'Enter the first day as a date.',
            'ends'   => self::ends($form, $zone),
        ]);
    }

    private static function amount(VoucherDiscountType $type, ?int $value): ?string
    {
        $percentage = VoucherDiscountType::Percentage === $type;

        return match (true) {
            $percentage && (null === $value || $value < 1)       => 'Enter a percentage above zero, such as 12.5.',
            $percentage && $value > VoucherRules::MAX_PERCENTAGE => 'Enter a percentage of at most 100.',
            null === $value || $value < 1 => 'Enter the amount in dollars and cents, above zero.',
            default                       => null,
        };
    }

    private static function code(string $code): ?string
    {
        return match (true) {
            '' === $code                                => 'Enter a code.',
            1 !== preg_match('/^[A-Z0-9]+$/D', $code)   => 'Use letters and numbers only.',
            mb_strlen($code) > VoucherForm::CODE_LENGTH => sprintf(
                'Keep the code to %d characters.',
                VoucherForm::CODE_LENGTH,
            ),
            default                                     => null,
        };
    }

    private static function ends(VoucherForm $form, DateTimeZone $zone): ?string
    {
        $starts = $form->startsAt($zone);
        $ends   = $form->endsAt($zone);

        return match (true) {
            ! Day::isBlankOrDay($form->ends, $zone)                => 'Enter the last day as a date.',
            null !== $starts && null !== $ends && $ends <= $starts => 'End on or after the first day.',
            default                                                => null,
        };
    }
}
