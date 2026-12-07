<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Discount\VoucherRules;
use Contenir\Extension\Commerce\Form\Decimal;

/**
 * Refuses a voucher that could bring an order to $0, which payment
 * providers can't take: shipping can be free, so the items are all an
 * order may cost. A percentage must take off less than 100%, and an amount
 * needs a minimum spend above it.
 */
final class ZeroTotalCheck
{
    /**
     * Why an amount voucher needs a minimum spend above its amount.
     */
    public const string ABOVE_THE_AMOUNT = 'Set a minimum spend above the amount, so no order comes to $0: shipping can be free, and payment providers can’t take $0.';

    /**
     * Why a percentage voucher must take off less than all of the items.
     */
    public const string LESS_THAN_ALL = 'Take off less than 100%, so no order comes to $0: shipping can be free, and payment providers can’t take $0.';

    /**
     * What is wrong, by field ("amount" or "minimum"); empty when an order
     * can't come to $0, or the amount isn't one yet.
     *
     * @return array<string, string>
     */
    public static function of(VoucherForm $form): array
    {
        $value = Decimal::parse($form->amount, 2);
        if (null === $value || $value < 1) {
            return [];
        }

        if (VoucherDiscountType::Percentage === $form->type) {
            return $value >= VoucherRules::MAX_PERCENTAGE ? ['amount' => self::LESS_THAN_ALL] : [];
        }

        $minimum = $form->minimumSpend();

        return null !== $minimum && $minimum > $value ? [] : ['minimum' => self::ABOVE_THE_AMOUNT];
    }
}
