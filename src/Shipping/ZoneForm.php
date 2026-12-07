<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingZoneCountryEntity;
use Contenir\Commerce\Model\Entity\ShippingZoneEntity;
use Contenir\Extension\Commerce\Form\Name;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_unique;
use function array_values;
use function implode;
use function is_array;
use function is_string;
use function sprintf;
use function trim;

/**
 * A zone's form: its name and the countries ticked, as stored or as staff
 * posted them, with what is wrong with them. A zone needs a name, and each
 * country must be one the list offers and in no other zone.
 */
final readonly class ZoneForm
{
    /**
     * @param list<string>          $countries The ticked countries' codes
     * @param array<string, string> $errors    What is wrong, by field: "name" or "countries"
     */
    public function __construct(
        public string $name = '',
        public array $countries = [],
        public array $errors = [],
    ) {}

    /**
     * @param list<ShippingZoneCountryEntity> $countries
     */
    public static function of(ShippingZoneEntity $zone, array $countries): self
    {
        return new self(
            $zone->name,
            array_map(static fn(ShippingZoneCountryEntity $country): string => $country->countryCode, $countries),
        );
    }

    /**
     * What staff posted, checked against the countries the list offers
     * ($known) and those other zones hold ($taken).
     *
     * @param array<array-key, mixed> $posted
     * @param array<string, string>   $known  Each country's name, by its code
     * @param array<string, string>   $taken  The zone each country is in, by its code
     */
    public static function posted(array $posted, array $known, array $taken): self
    {
        $name      = is_string($posted['name'] ?? null) ? trim($posted['name']) : '';
        $ticked    = is_array($posted['countries'] ?? null) ? $posted['countries'] : [];
        $countries = array_values(array_unique(array_filter($ticked, is_string(...))));
        $problem   = static fn(string $code): ?string => self::countryProblem($code, $known, $taken);
        $problems  = array_filter(array_map($problem, $countries));

        $errors = array_filter([
            'name'      => Name::problem($name, 'Name the zone.'),
            'countries' => [] === $problems ? null : implode(' ', $problems),
        ]);

        return new self($name, $countries, $errors);
    }

    /**
     * What is wrong with a ticked country, or null when nothing is.
     *
     * @param array<string, string> $known Each country's name, by its code
     * @param array<string, string> $taken The zone each country is in, by its code
     */
    private static function countryProblem(string $code, array $known, array $taken): ?string
    {
        if (! array_key_exists($code, $known)) {
            return sprintf('%s is not a country on the list.', $code);
        }

        if (array_key_exists($code, $taken)) {
            return sprintf('%s is in %s already.', $known[$code], $taken[$code]);
        }

        return null;
    }

    public function isValid(): bool
    {
        return [] === $this->errors;
    }
}
