<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Locale;

use function array_filter;
use function array_values;
use function implode;

/**
 * Where an order is sent, as staff read it: the suburb, state and postcode,
 * with the country only when it goes overseas. The home country is the
 * shop's own, Australia unless the add-on is told otherwise.
 */
final readonly class Destination
{
    public const string HOME = 'AU';

    /**
     * @param string $home the shop's own country, as a two-letter code in upper case
     */
    public function __construct(
        private string $home = self::HOME,
    ) {}

    /**
     * A country's name in English, or its code when it has none.
     */
    public static function country(string $code): string
    {
        $name = Locale::getDisplayRegion("-{$code}", 'en');

        return false === $name || '' === $name ? $code : $name;
    }

    /**
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private static function lines(array $lines): array
    {
        return array_values(array_filter($lines, static fn(string $line): bool => '' !== $line));
    }

    private static function locality(?string $suburb, ?string $state, ?string $postcode): string
    {
        return implode(' ', self::lines([(string) $suburb, (string) $state, (string) $postcode]));
    }

    /**
     * The delivery address, a line each: the name, the street lines, the
     * locality, and the country when it goes overseas. Empty for an order
     * that isn't shipped.
     *
     * @return list<string>
     */
    public function address(AbstractOrderEntity $order): array
    {
        $country = $order->deliveryCountry;
        if (null === $country) {
            return [];
        }

        return self::lines([
            (string) $order->deliveryName,
            (string) $order->deliveryAddress1,
            (string) $order->deliveryAddress2,
            self::locality($order->deliverySuburb, $order->deliveryState, $order->deliveryPostcode),
            $this->home === $country ? '' : self::country($country),
        ]);
    }

    /**
     * The billing address, a line each as the delivery address is: the
     * name, the street lines, the locality, and the country when it is
     * abroad. Empty when the buyer gave none, as when it is the delivery
     * address.
     *
     * @return list<string>
     */
    public function billing(AbstractOrderEntity $order): array
    {
        $country = $order->billingCountry;
        if (null === $country) {
            return [];
        }

        return self::lines([
            (string) $order->billingName,
            (string) $order->billingAddress1,
            (string) $order->billingAddress2,
            self::locality($order->billingSuburb, $order->billingState, $order->billingPostcode),
            $this->home === $country ? '' : self::country($country),
        ]);
    }

    public function isOverseas(AbstractOrderEntity $order): bool
    {
        return null !== $order->deliveryCountry && $this->home !== $order->deliveryCountry;
    }

    /**
     * The locality on one line, with the country after it when it goes
     * overseas; empty for an order that isn't shipped.
     */
    public function place(AbstractOrderEntity $order): string
    {
        $country = $order->deliveryCountry;
        if (null === $country) {
            return '';
        }

        return implode(', ', self::lines([
            self::locality($order->deliverySuburb, $order->deliveryState, $order->deliveryPostcode),
            $this->home === $country ? '' : self::country($country),
        ]));
    }
}
