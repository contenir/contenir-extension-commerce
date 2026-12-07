<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingClassEntity;
use Contenir\Commerce\Model\Entity\ShippingRateEntity;
use Contenir\Commerce\Model\Entity\ShippingZoneEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Psr\Clock\ClockInterface;
use Throwable;

use function array_diff;
use function array_filter;
use function array_map;
use function array_values;
use function in_array;
use function max;

/**
 * Reads a zone for its screen, and saves what staff posted for it: its name
 * and its countries together, in one transaction, so a zone is never left
 * half-changed. A new zone goes after the others.
 */
final readonly class ZoneEditor
{
    public function __construct(
        private Commerce $commerce,
        private ClockInterface $clock,
    ) {}

    /**
     * A zone that isn't saved yet, after the others in display order.
     *
     * @throws DbModelException
     */
    public function create(): ShippingZoneEntity
    {
        $zone = $this->commerce->zones->newEntity();
        $zone->sequence =
            max([
                -1,
                ...array_map(
                    static fn(ShippingZoneEntity $other): int => $other->sequence,
                    $this->commerce->zones->findAllOrdered(),
                ),
            ]) + 1;

        return $zone;
    }

    /**
     * @throws DbModelException
     */
    public function find(int $id): ?ShippingZoneEntity
    {
        return $this->commerce->zones->find($id);
    }

    /**
     * @throws DbModelException
     */
    public function form(ShippingZoneEntity $zone): ZoneForm
    {
        return ZoneForm::of(
            $zone,
            null === $zone->shippingZoneId ? [] : $this->commerce->zoneCountries->findByZoneId($zone->shippingZoneId),
        );
    }

    /**
     * The countries the zone can be given: every country on the list, and
     * any the zone already holds that the list doesn't name.
     *
     * @return array<string, string> Each country's name, by its code
     *
     * @throws DbModelException
     */
    public function known(ShippingZoneEntity $zone): array
    {
        $known = Countries::all();
        foreach ($this->form($zone)->countries as $code) {
            $known[$code] ??= $code;
        }

        return $known;
    }

    /**
     * Saves the form to the zone, returning its id: the name, then the
     * countries no longer ticked removed and the newly ticked added, all
     * or nothing.
     *
     * @throws Throwable What saving throws, after rolling back.
     */
    public function save(ShippingZoneEntity $zone, ZoneForm $form): int
    {
        return $this->commerce->em->transactional(
            /**
             * @throws DbModelException
             */
            function () use ($zone, $form): int {
                $now           = $this->clock->now();
                $zone->name    = $form->name;
                $zone->updated = $now;
                $zone->created ??= $now;
                $this->commerce->em->save($zone);
                $id = $zone->shippingZoneId ?? 0;

                $held = [];
                foreach ($this->commerce->zoneCountries->findByZoneId($id) as $country) {
                    if (! in_array($country->countryCode, $form->countries, strict: true)) {
                        $this->commerce->em->delete($country);

                        continue;
                    }

                    $held[] = $country->countryCode;
                }

                foreach (array_diff($form->countries, $held) as $code) {
                    $country                 = $this->commerce->zoneCountries->newEntity();
                    $country->shippingZoneId = $id;
                    $country->countryCode    = $code;
                    $this->commerce->em->save($country);
                }

                return $id;
            },
        );
    }

    /**
     * The zone each country in another zone is in, by the country's code.
     *
     * @return array<string, string>
     *
     * @throws DbModelException
     */
    public function taken(ShippingZoneEntity $zone): array
    {
        $names = [];
        foreach ($this->commerce->zones->findAllOrdered() as $other) {
            $names[$other->shippingZoneId ?? 0] = $other->name;
        }

        $taken = [];
        foreach ($this->commerce->zoneCountries->findAllOrdered() as $country) {
            if ($country->shippingZoneId === $zone->shippingZoneId) {
                continue;
            }

            $taken[$country->countryCode] = $names[$country->shippingZoneId] ?? '';
        }

        return $taken;
    }

    /**
     * The classes with no rate in the zone, by name, in display order.
     *
     * @return list<string>
     *
     * @throws DbModelException
     */
    public function unrated(ShippingZoneEntity $zone): array
    {
        $rated = array_map(
            static fn(ShippingRateEntity $rate): int => $rate->shippingClassId,
            null === $zone->shippingZoneId ? [] : $this->commerce->rates->findByZoneId($zone->shippingZoneId),
        );

        return array_values(array_map(
            static fn(ShippingClassEntity $class): string => $class->name,
            array_filter(
                $this->commerce->classes->findAllOrdered(),
                static fn(ShippingClassEntity $class): bool => ! in_array(
                    $class->shippingClassId,
                    $rated,
                    strict: true,
                ),
            ),
        ));
    }
}
