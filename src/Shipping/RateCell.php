<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingRateEntity;
use Contenir\Extension\Commerce\Form\Decimal;

/**
 * A class's rate in one zone as the grid shows it: the first-item and the
 * each-additional price in dollars and cents, as typed. Both blank means no
 * rate; one blank, or either not an amount, is a problem.
 */
final readonly class RateCell
{
    /**
     * Two decimals for dollars and cents.
     */
    private const int CENTS = 2;

    public function __construct(
        public string $first = '',
        public string $extra = '',
    ) {}

    public static function of(ShippingRateEntity $rate): self
    {
        return new self(
            Decimal::format($rate->firstItem, self::CENTS),
            Decimal::format($rate->eachAdditional, self::CENTS),
        );
    }

    public function isBlank(): bool
    {
        return '' === $this->first && '' === $this->extra;
    }

    /**
     * What is wrong with the prices, or null when nothing is.
     */
    public function problem(): ?string
    {
        return match (true) {
            $this->isBlank()                           => null,
            '' === $this->first || '' === $this->extra => 'Enter both prices, or neither for no rate.',
            null === $this->rate()                     => 'Enter the prices in dollars and cents, such as 24.75.',
            default                                    => null,
        };
    }

    /**
     * The first-item and each-additional prices in cents, or null when the
     * cell holds no rate.
     *
     * @return array{int, int}|null
     */
    public function rate(): ?array
    {
        $first = Decimal::parse($this->first, self::CENTS);
        $extra = Decimal::parse($this->extra, self::CENTS);

        return null === $first || null === $extra ? null : [$first, $extra];
    }
}
