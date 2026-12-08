<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Commerce\Form\Typed;
use Contenir\Extension\Commerce\Persistence\SqlRows;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;

/**
 * What a variant's shipping class and the site's chosen columns are chosen
 * from: the shipping classes, and the rows of the table a column names.
 */
final readonly class VariantChoices
{
    public const string CLASSES = 'shipping_class';

    public function __construct(
        private SqlRows $rows,
    ) {}

    /**
     * Choices as the Variants table's component reads them.
     *
     * @param array<array-key, string> $choices
     *
     * @return list<array{value: string, text: string}>
     */
    public static function listed(array $choices): array
    {
        $listed = [];
        foreach ($choices as $value => $text) {
            $listed[] = ['value' => (string) $value, 'text' => $text];
        }

        return $listed;
    }

    /**
     * The shipping classes, in display order, their names by id.
     *
     * @return array<int, string>
     *
     * @throws SqlRuntimeException When the query can't be run.
     */
    public function classes(): array
    {
        $select = $this->rows
            ->sql
            ->select(self::CLASSES)
            ->columns(['shipping_class_id', 'name'])
            ->order(['sequence ASC', 'shipping_class_id ASC']);

        $classes = [];
        foreach ($this->rows->rows($select) as $row) {
            $classes[Typed::id($row['shipping_class_id'] ?? null)] = Typed::text($row['name'] ?? null);
        }

        return $classes;
    }

    /**
     * The site's columns the declaration names as the Variants table's
     * component reads them, each with its choices, or null for a typed one.
     *
     * @return list<array{name: string, label: string, options: list<array{value: string, text: string}>|null}>
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    public function columns(VariantsDeclaration $declaration): array
    {
        $columns = [];
        foreach ($declaration->columns as $column) {
            $columns[] = [
                'name'    => $column->name,
                'label'   => $column->label,
                'options' => $column->isChosen() ? self::listed($this->options($column)) : null,
            ];
        }

        return $columns;
    }

    /**
     * The rows the site's column is chosen from, their text by value, in the
     * order of their text; none for a typed column.
     *
     * @return array<string, string>
     *
     * @throws SqlRuntimeException When the query can't be run.
     */
    public function options(VariantColumn $column): array
    {
        if (null === $column->table) {
            return [];
        }

        $select = $this->rows
            ->sql
            ->select($column->table)
            ->columns(['value' => $column->value, 'text' => $column->text])
            ->order("{$column->text} ASC");

        $options = [];
        foreach ($this->rows->rows($select) as $row) {
            $value = Typed::text($row['value'] ?? null);
            if ('' === $value) {
                continue;
            }

            $options[$value] = Typed::text($row['text'] ?? null);
        }

        return $options;
    }
}
