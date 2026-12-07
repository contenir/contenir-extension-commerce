<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Commerce\Form\Decimal;
use Contenir\Extension\Commerce\Form\Typed;

/**
 * A variant as the site's database holds it, with the site's own columns the
 * section's block names, and how many order lines refer to it.
 */
final readonly class StoredVariant
{
    /**
     * @param array<string, string> $columns By column name
     *
     * @mago-expect lint:excessive-parameter-list One parameter for each column the table shows, and the order lines.
     */
    public function __construct(
        public int $id,
        public ?string $label,
        public ?string $sku,
        public ?int $shippingClass,
        public int $price,
        public ?int $stock,
        public array $columns = [],
        public int $orderLines = 0,
    ) {}

    /**
     * A variant's row as the database gives it.
     *
     * @param array<array-key, mixed> $row
     * @param array<int, int>         $lines How many order lines refer to each variant, by id
     */
    public static function of(array $row, VariantsDeclaration $declaration, array $lines): self
    {
        $id      = Typed::id($row['item_variant_id'] ?? null);
        $columns = [];
        foreach ($declaration->columns as $column) {
            $columns[$column->name] = Typed::text($row[$column->name] ?? null);
        }

        return new self(
            $id,
            Typed::optional(Typed::text($row['label'] ?? null)),
            Typed::optional(Typed::text($row['sku'] ?? null)),
            Typed::number($row['shipping_class_id'] ?? null),
            Typed::id($row['price'] ?? null),
            Typed::number($row['stock'] ?? null),
            $columns,
            $lines[$id] ?? 0,
        );
    }

    /**
     * The variant as staff know it: its label, its SKU, or its id.
     */
    public function name(): string
    {
        return $this->label ?? $this->sku ?? "Variant {$this->id}";
    }

    /**
     * The row as the Variants table's component reads it.
     *
     * @return array{id: int, label: string, shippingClass: string, price: string, stock: string, columns: array<string, string>, orders: int}
     */
    public function row(): array
    {
        return [
            'id'            => $this->id,
            'label'         => $this->label ?? '',
            'shippingClass' => null === $this->shippingClass ? '' : (string) $this->shippingClass,
            'price'         => Decimal::format($this->price, places: 2),
            'stock'         => null === $this->stock ? '' : (string) $this->stock,
            'columns'       => $this->columns,
            'orders'        => $this->orderLines,
        ];
    }
}
