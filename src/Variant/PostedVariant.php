<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

/**
 * One row of the Variants table as staff posted it, read: the variant it
 * edits (none for a new one), its label, shipping class, price including GST
 * in cents, stock (null when it isn't counted) and the site's own columns,
 * and whether staff changed the stock from what the table was loaded with:
 * a saved variant's unchanged stock isn't written, so a sale made while the
 * form was open isn't undone.
 */
final readonly class PostedVariant
{
    public const int LENGTH = 255;

    /**
     * @param array<string, string> $columns By column name
     *
     * @mago-expect lint:excessive-parameter-list One parameter for each column a row edits.
     */
    public function __construct(
        public ?int $id,
        public ?string $label,
        public ?int $shippingClass,
        public int $price,
        public ?int $stock,
        public array $columns = [],
        public bool $stockChanged = true,
    ) {}

    /**
     * What the row holds in the site's column $name, or '' when nothing.
     */
    public function column(string $name): string
    {
        return $this->columns[$name] ?? '';
    }

    /**
     * What the row writes, by column: the columns every shop has and the
     * site's own the declaration names, each empty one as null.
     *
     * @return array<string, scalar|null>
     */
    public function values(VariantsDeclaration $declaration): array
    {
        $values = [
            'label'             => $this->label,
            'price'             => $this->price,
            'shipping_class_id' => $this->shippingClass,
        ];
        if (null === $this->id || $this->stockChanged) {
            $values['stock'] = $this->stock;
        }

        foreach ($declaration->columns as $column) {
            $values[$column->name] = '' === $this->column($column->name) ? null : $this->column($column->name);
        }

        return $values;
    }
}
