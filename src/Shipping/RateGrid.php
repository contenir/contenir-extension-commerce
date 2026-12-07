<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingClassEntity;
use Contenir\Commerce\Model\Entity\ShippingRateEntity;
use Contenir\Commerce\Model\Entity\ShippingZoneEntity;

use function array_map;
use function is_array;

/**
 * The Classes and rates grid: a row for each shipping class and a column for
 * each zone, as stored or as staff posted it. A posted grid holds a row for
 * each saved class, then the new classes staff filled in.
 */
final readonly class RateGrid
{
    /**
     * @param list<ShippingZoneEntity> $zones
     * @param list<RateRow>            $rows
     */
    public function __construct(
        public array $zones,
        public array $rows,
    ) {}

    /**
     * What staff posted: "class" holding each saved class's fields by its
     * id, and "new" the new rows as columns. A saved class missing from the
     * post keeps what is stored.
     *
     * @param array<array-key, mixed>   $posted
     * @param list<ShippingZoneEntity>  $zones
     * @param list<ShippingClassEntity> $classes
     * @param list<ShippingRateEntity>  $rates
     */
    public static function posted(array $posted, array $zones, array $classes, array $rates): self
    {
        $ids     = self::ids($zones);
        $fields  = NewRows::column($posted, 'class');
        $byClass = self::byClass($rates);
        $rows    = array_map(
            static function (ShippingClassEntity $class) use ($fields, $ids, $byClass): RateRow {
                $id = $class->shippingClassId ?? 0;

                return is_array($fields[$id] ?? null)
                    ? RateRow::posted($class, $fields[$id], $ids)
                    : RateRow::stored($class, $byClass[$id] ?? []);
            },
            $classes,
        );

        return new self($zones, [...$rows, ...NewRows::of(NewRows::column($posted, 'new'), $ids)]);
    }

    /**
     * @param list<ShippingZoneEntity>  $zones
     * @param list<ShippingClassEntity> $classes
     * @param list<ShippingRateEntity>  $rates
     */
    public static function stored(array $zones, array $classes, array $rates): self
    {
        $byClass = self::byClass($rates);

        return new self($zones, array_map(
            static fn(ShippingClassEntity $class): RateRow => RateRow::stored(
                $class,
                $byClass[$class->shippingClassId ?? 0] ?? [],
            ),
            $classes,
        ));
    }

    /**
     * @param list<ShippingRateEntity> $rates
     *
     * @return array<int, array<int, ShippingRateEntity>> Each class's rates by zone id, by class id
     */
    private static function byClass(array $rates): array
    {
        $byClass = [];
        foreach ($rates as $rate) {
            $byClass[$rate->shippingClassId][$rate->shippingZoneId] = $rate;
        }

        return $byClass;
    }

    /**
     * @param list<ShippingZoneEntity> $zones
     *
     * @return list<int>
     */
    private static function ids(array $zones): array
    {
        return array_map(static fn(ShippingZoneEntity $zone): int => $zone->shippingZoneId ?? 0, $zones);
    }

    public function isValid(): bool
    {
        return [] === $this->problems();
    }

    /**
     * What is wrong with the grid, a sentence each, naming the row and, for
     * prices, the zone.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];
        foreach ($this->rows as $row) {
            $label = '' === $row->name ? 'New class' : $row->name;
            $where = ['name' => $label, 'weight' => $label];
            foreach ($this->zones as $zone) {
                $where[RateRow::zone($zone->shippingZoneId ?? 0)] = "{$label}, {$zone->name}";
            }

            foreach ($where as $key => $at) {
                $error = $row->errors[$key] ?? null;
                if (null === $error) {
                    continue;
                }

                $problems[] = "{$at}: {$error}";
            }
        }

        return $problems;
    }
}
