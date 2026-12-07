<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use function array_filter;
use function array_keys;
use function array_values;
use function is_array;

/**
 * The new classes posted with the rates grid. Their fields post as columns,
 * a list with an entry for each new row ("name", "weight", and "first" and
 * "extra" by zone id), so rows added in the browser need no numbering; this
 * turns them back into rows, leaving out the empty ones.
 */
final class NewRows
{
    /**
     * @param array<array-key, mixed> $columns
     *
     * @return array<array-key, mixed>
     */
    public static function column(array $columns, int|string $name): array
    {
        return is_array($columns[$name] ?? null) ? $columns[$name] : [];
    }

    /**
     * @param array<array-key, mixed> $columns
     * @param list<int>               $zones   The zones' ids
     *
     * @return list<RateRow>
     */
    public static function of(array $columns, array $zones): array
    {
        $rows = [];
        foreach (array_keys(self::column($columns, 'name')) as $line) {
            $fields = [
                'name'   => self::column($columns, 'name')[$line] ?? null,
                'weight' => self::column($columns, 'weight')[$line] ?? null,
            ];
            foreach ($zones as $zone) {
                $fields['first'][$zone] = self::column(self::column($columns, 'first'), $zone)[$line] ?? null;
                $fields['extra'][$zone] = self::column(self::column($columns, 'extra'), $zone)[$line] ?? null;
            }

            $rows[] = RateRow::posted(null, $fields, $zones);
        }

        return array_values(array_filter($rows, static fn(RateRow $row): bool => ! $row->isBlank()));
    }
}
