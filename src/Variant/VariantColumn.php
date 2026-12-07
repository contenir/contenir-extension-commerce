<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Api\Section\Element;

use function in_array;
use function preg_match;
use function str_replace;
use function ucfirst;

/**
 * A column of the site's own on its variants, such as the kind of print, edited
 * in the Variants table beside the columns every shop has. With a table, it
 * is chosen from that table's rows, each by its value column and shown by
 * its text column; without one, it is typed.
 */
final readonly class VariantColumn
{
    public function __construct(
        public string $name,
        public string $label,
        public ?string $table = null,
        public string $value = '',
        public string $text = '',
    ) {}

    /**
     * Whether $name is a plain column name, as a site's tables use.
     */
    public static function named(string $name): bool
    {
        return 1 === preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $name);
    }

    /**
     * The column a `<column>` element declares: its name, its label (the
     * name, readably, by default) and, to choose it from a table, the
     * table, its value column (the column's own name by default) and its
     * text column (title by default). Null when a name isn't a plain column
     * name, or is one of the columns every shop has.
     */
    public static function read(Element $column): ?self
    {
        $name  = $column->attribute('name') ?? '';
        $table = $column->attribute('table');
        $value = $column->attribute('value') ?? $name;
        $text  = $column->attribute('text') ?? 'title';
        $label = $column->attribute('label') ?? ucfirst(str_replace('_', replace: ' ', subject: $name));
        if (! self::named($name) || in_array($name, VariantsDeclaration::CORE, strict: true)) {
            return null;
        }

        if (null === $table) {
            return new self($name, $label);
        }

        return self::named($table) && self::named($value) && self::named($text)
            ? new self($name, $label, $table, $value, $text)
            : null;
    }

    public function isChosen(): bool
    {
        return null !== $this->table;
    }
}
