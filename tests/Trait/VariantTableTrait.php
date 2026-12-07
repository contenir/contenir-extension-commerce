<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Trait;

use function json_encode;

use const JSON_THROW_ON_ERROR;

/**
 * A section of products with the Variants field and a `<commerce>` block
 * declaring it, whose items are found by their page_id, with a finish chosen
 * from a table and a typed note as the site's own columns; and items,
 * variants and finishes put straight into the site database's tables. For a
 * test that also uses CommerceHostTrait: call setUpVariants() from setUp(),
 * after setUpHost().
 */
trait VariantTableTrait
{
    private const string PRODUCTS = 'library.shop.products';

    private const string BLOCK =
        '<commerce><variants key="page_id" record-key="id">'
            . '<column name="finish_id" label="Finish" table="finish" value="finish_id" text="title"/>'
            . '<column name="note" label="Note"/>'
            . '</variants></commerce>';

    /**
     * The Variants table as the component posts it.
     *
     * @param list<array<string, mixed>> $rows
     */
    private static function posted(array $rows): string
    {
        return json_encode($rows, JSON_THROW_ON_ERROR);
    }

    /**
     * Adds a product's item, returning its id.
     */
    private function addItem(int $page): int
    {
        return $this->insert('item', ['page_id' => $page, 'status' => 'listed']);
    }

    /**
     * Adds a variant of the item, returning its id.
     *
     * @param array<string, scalar|null> $columns
     */
    private function addVariant(int $item, string $label, int $sequence, array $columns = []): int
    {
        return $this->insert('item_variant', [
            'item_id'  => $item,
            'label'    => $label,
            'price'    => 4_950,
            'sequence' => $sequence,
            ...$columns,
        ]);
    }

    /**
     * The site's own columns and the finishes table, and the products
     * section with its block.
     */
    private function setUpVariants(): void
    {
        $this->database->query('ALTER TABLE item ADD COLUMN page_id INTEGER', []);
        $this->database->query('ALTER TABLE item_variant ADD COLUMN finish_id TEXT', []);
        $this->database->query('ALTER TABLE item_variant ADD COLUMN note TEXT', []);
        $this->database->query('CREATE TABLE finish (finish_id TEXT PRIMARY KEY, title TEXT)', []);
        $this->insert('finish', ['finish_id' => 'matte', 'title' => 'Matte']);
        $this->insert('finish', ['finish_id' => 'gloss', 'title' => 'Gloss']);
        $this->insert('finish', ['finish_id' => '', 'title' => 'Unnamed']);
        $this->host->block(self::PRODUCTS, self::BLOCK, ['title', 'variants']);
    }

    /**
     * The item's variants as stored now, in display order.
     *
     * @return list<array<string, mixed>>
     */
    private function storedVariants(int $item): array
    {
        return $this->database
            ->query(
                'SELECT item_variant_id, label, price, stock, shipping_class_id, sequence, finish_id, note'
                    . ' FROM item_variant WHERE item_id = ? ORDER BY sequence, item_variant_id',
                [$item],
            )
            ->toArray();
    }
}
