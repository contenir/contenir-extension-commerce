<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

/**
 * One row of the Variants table as staff posted it, read: the variant it
 * edits (none for a new one), its label, shipping class, price including GST
 * in cents, stock (null when it isn't counted) and the site's own columns.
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
            'stock'             => $this->stock,
            'shipping_class_id' => $this->shippingClass,
        ];
        foreach ($declaration->columns as $column) {
            $values[$column->name] = '' === $this->column($column->name) ? null : $this->column($column->name);
        }

        return $values;
    }
}
