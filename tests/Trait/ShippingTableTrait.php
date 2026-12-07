<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Trait;

use function implode;

/**
 * Shipping classes and rates put straight into the site database's tables,
 * and the rate table read back, for a test that also uses CommerceHostTrait.
 */
trait ShippingTableTrait
{
    /**
     * Adds a shipping class, returning its id.
     */
    private function addClass(string $name, ?int $weight = null, int $sequence = 0): int
    {
        return $this->insert('shipping_class', ['name' => $name, 'weight' => $weight, 'sequence' => $sequence]);
    }

    /**
     * Adds a class's rate in a zone, in cents, returning its id.
     */
    private function addRate(int $class, int $zone, int $first, int $extra): int
    {
        return $this->insert('shipping_rate', [
            'shipping_class_id' => $class,
            'shipping_zone_id'  => $zone,
            'first_item'        => $first,
            'each_additional'   => $extra,
        ]);
    }

    /**
     * The table's rows as stored now, in the order of $order, with the
     * columns named.
     *
     * @param list<string> $columns
     *
     * @return list<array<string, mixed>>
     */
    private function rows(string $table, array $columns, string $order): array
    {
        return $this->database
            ->query(
                'SELECT ' . implode(', ', $columns) . " FROM {$table} ORDER BY {$order}",
                [],
            )
            ->toArray();
    }
}
