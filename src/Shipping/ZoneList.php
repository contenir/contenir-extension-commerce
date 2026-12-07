<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Collator;
use Contenir\Commerce\Model\Entity\ShippingZoneEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Order\Destination;
use Contenir\Extension\Commerce\Persistence\Commerce;

use function array_map;
use function array_values;

/**
 * The zones the Zones list shows, in their display order, each with its
 * countries and how many classes have a rate there.
 */
final readonly class ZoneList
{
    public function __construct(
        private Commerce $commerce,
    ) {}

    /**
     * @return list<ZoneRow>
     *
     * @throws DbModelException
     */
    public function rows(): array
    {
        $countries = [];
        foreach ($this->commerce->zoneCountries->findAllOrdered() as $country) {
            $countries[$country->shippingZoneId][] = Destination::country($country->countryCode);
        }

        $rated = [];
        foreach ($this->commerce->rates->findBy([]) as $rate) {
            $rated[$rate->shippingZoneId] = ($rated[$rate->shippingZoneId] ?? 0) + 1;
        }

        $classes  = $this->commerce->classes->count();
        $collator = new Collator('en');

        return array_map(
            static function (ShippingZoneEntity $zone) use ($countries, $rated, $classes, $collator): ZoneRow {
                $id    = $zone->shippingZoneId ?? 0;
                $names = $countries[$id] ?? [];
                $collator->sort($names);

                return new ZoneRow($id, $zone->name, array_values($names), $rated[$id] ?? 0, $classes);
            },
            $this->commerce->zones->findAllOrdered(),
        );
    }
}
