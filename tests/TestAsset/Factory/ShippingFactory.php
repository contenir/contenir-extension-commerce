<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\TestAsset\Factory;

use Contenir\Commerce\Model\Entity\ShippingClassEntity;
use Contenir\Commerce\Model\Entity\ShippingRateEntity;
use Contenir\Commerce\Model\Entity\ShippingZoneCountryEntity;
use Contenir\Commerce\Model\Entity\ShippingZoneEntity;

/**
 * Shipping zones, classes and rates as contenir-commerce would have loaded
 * them, for tests that need no database.
 */
final class ShippingFactory
{
    public static function class(int $id, string $name, ?int $weight = null): ShippingClassEntity
    {
        $class                  = new ShippingClassEntity();
        $class->shippingClassId = $id;
        $class->name            = $name;
        $class->weight          = $weight;

        return $class;
    }

    public static function country(int $zone, string $code): ShippingZoneCountryEntity
    {
        $country                 = new ShippingZoneCountryEntity();
        $country->shippingZoneId = $zone;
        $country->countryCode    = $code;

        return $country;
    }

    public static function rate(int $class, int $zone, int $first, int $extra): ShippingRateEntity
    {
        $rate                  = new ShippingRateEntity();
        $rate->shippingClassId = $class;
        $rate->shippingZoneId  = $zone;
        $rate->firstItem       = $first;
        $rate->eachAdditional  = $extra;

        return $rate;
    }

    public static function zone(int $id, string $name): ShippingZoneEntity
    {
        $zone                 = new ShippingZoneEntity();
        $zone->shippingZoneId = $id;
        $zone->name           = $name;

        return $zone;
    }
}
