<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Commerce\Item\ItemStatus;
use Contenir\Extension\Commerce\Form\Typed;
use Contenir\Extension\Commerce\Persistence\SqlRows;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use PhpDb\Sql\Expression;
use Psr\Clock\ClockInterface;

use function array_column;
use function array_diff;
use function array_map;
use function array_values;

/**
 * contenir-commerce's item and item_variant tables as the Variants field
 * reads and writes them: a record's item, found by the column the section's
 * block names, its variants with the site's own columns, and how many order
 * lines refer to each. Writes run on the connection as it is, so inside a
 * record's save they join the save's transaction.
 */
final readonly class VariantStore
{
    public const string ITEMS = 'item';

    public const string VARIANTS = 'item_variant';

    public const string ORDER_LINES = 'commerce_order_item';

    public function __construct(
        private SqlRows $rows,
        private ClockInterface $clock,
    ) {}

    /**
     * Adds the record's item, listed, returning its id.
     *
     * @throws SqlRuntimeException When the query can't be run.
     */
    public function addItem(VariantsDeclaration $declaration, int|string $record): int
    {
        $now = $this->now();
        $this->rows->run($this->rows
            ->sql
            ->insert(self::ITEMS)
            ->values([
                $declaration->key => $record,
                'status'          => ItemStatus::Listed->value,
                'created'         => $now,
                'updated'         => $now,
            ]));

        return $this->rows->lastId();
    }

    /**
     * The id of the record's item, or null when it has none yet.
     *
     * @throws SqlRuntimeException When the query can't be run.
     */
    public function item(VariantsDeclaration $declaration, int|string $record): ?int
    {
        $select = $this->rows
            ->sql
            ->select(self::ITEMS)
            ->columns(['item_id'])
            ->where([$declaration->key => $record])
            ->order('item_id ASC')
            ->limit(1);
        $found = $this->rows->rows($select);

        return [] === $found ? null : Typed::id($found[0]['item_id'] ?? null);
    }

    /**
     * Makes the item's variants the rows posted, in their order: a variant
     * left out is deleted, one with an id is changed and one without is
     * added. The site's columns the declaration names are written too, an
     * empty one as null.
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    public function replace(VariantsDeclaration $declaration, int $item, PostedVariants $posted): void
    {
        $stored = array_map(
            static fn(StoredVariant $variant): int => $variant->id,
            $this->variants($declaration, $item),
        );
        $gone = array_values(array_diff($stored, $posted->ids()));
        if ([] !== $gone) {
            $this->rows->run($this->rows->sql->delete(self::VARIANTS)->where(['item_variant_id' => $gone]));
        }

        $now = $this->now();
        foreach ($posted->rows as $sequence => $row) {
            $values = $row->values($declaration) + ['sequence' => $sequence, 'updated' => $now];
            $this->rows->run(
                null === $row->id
                    ? $this->rows->sql->insert(self::VARIANTS)->values(['item_id' => $item, 'created' => $now]
                        + $values)
                    : $this->rows
                        ->sql
                        ->update(self::VARIANTS)
                        ->set($values)
                        ->where(['item_variant_id' => $row->id, 'item_id' => $item]),
            );
        }
    }

    /**
     * The item's variants in display order, with the site's columns the
     * declaration names and how many orders each is on.
     *
     * @return list<StoredVariant>
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    public function variants(VariantsDeclaration $declaration, int $item): array
    {
        $columns = [
            'item_variant_id',
            'label',
            'sku',
            'price',
            'stock',
            'shipping_class_id',
            ...array_map(static fn(VariantColumn $column): string => $column->name, $declaration->columns),
        ];
        $select = $this->rows
            ->sql
            ->select(self::VARIANTS)
            ->columns($columns)
            ->where(['item_id' => $item])
            ->order(['sequence ASC', 'item_variant_id ASC']);
        $rows     = $this->rows->rows($select);
        $lines    = $this->ordersOf(array_values(array_map(Typed::id(...), array_column($rows, 'item_variant_id'))));
        $variants = [];
        foreach ($rows as $row) {
            $variants[] = StoredVariant::of($row, $declaration, $lines);
        }

        return $variants;
    }

    private function now(): string
    {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }

    /**
     * How many orders each of the variants is on, by id, for those any
     * order is on.
     *
     * @param list<int> $ids
     *
     * @return array<int, int>
     *
     * @throws SqlRuntimeException When the query can't be run.
     */
    private function ordersOf(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $select = $this->rows
            ->sql
            ->select(self::ORDER_LINES)
            ->columns(['item_variant_id', 'lines' => new Expression('COUNT(DISTINCT order_id)')])
            ->where(['item_variant_id' => $ids])
            ->group('item_variant_id');

        $counts = [];
        foreach ($this->rows->rows($select) as $row) {
            $counts[Typed::id($row['item_variant_id'] ?? null)] = Typed::id($row['lines'] ?? null);
        }

        return $counts;
    }
}
