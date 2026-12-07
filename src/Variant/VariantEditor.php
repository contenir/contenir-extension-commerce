<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Commerce\Persistence\SiteDatabase;
use Contenir\Extension\Commerce\Persistence\SqlRows;
use LogicException;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;

use function implode;
use function is_int;
use function is_string;

/**
 * The Variants field on one section's records, as the section's block
 * declares it: the data its table starts from, what is wrong with a posted
 * table, and saving one.
 */
final readonly class VariantEditor
{
    public function __construct(
        public VariantsDeclaration $declaration,
        private VariantStore $store,
        private VariantChoices $choices,
    ) {}

    /**
     * The section's editor, or null when its block declares no variants.
     *
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make it.
     */
    public static function for(ExtensionContextInterface $context, string $section): ?self
    {
        $declaration = VariantsDeclaration::of($context->sections()->block($section));
        if (null === $declaration) {
            return null;
        }

        $rows = new SqlRows(SiteDatabase::of($context));

        return new self($declaration, new VariantStore($rows, $context->clock()), new VariantChoices($rows));
    }

    /**
     * The record's id as its values hold it, or null.
     */
    private static function id(mixed $value): int|string|null
    {
        return is_int($value) || is_string($value) && '' !== $value ? $value : null;
    }

    /**
     * What the table starts from for a record, given its values: the site's
     * columns with their choices, the shipping classes, and the record's
     * variants with how many order lines refer to each.
     *
     * @param array<string, mixed> $record
     *
     * @return array{field: string, columns: list<array{name: string, label: string, options: list<array{value: string, text: string}>|null}>, classes: list<array{value: string, text: string}>, variants: list<array{id: int, label: string, shippingClass: string, price: string, stock: string, columns: array<string, string>, orders: int}>}
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    public function controlData(array $record): array
    {
        $variants = [];
        foreach ($this->stored(self::id($record[$this->declaration->recordKey] ?? null)) as $variant) {
            $variants[] = $variant->row();
        }

        return [
            'field'    => $this->declaration->field,
            'columns'  => $this->choices->columns($this->declaration),
            'classes'  => VariantChoices::listed($this->choices->classes()),
            'variants' => $variants,
        ];
    }

    /**
     * What is wrong with the table posted for a record, null for one not yet
     * created, as the form shows it.
     *
     * @return list<string>
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    public function problems(int|string|null $record, PostedVariants $posted): array
    {
        if ([] !== $posted->problems) {
            return $posted->problems;
        }

        return (new VariantCheck($this->declaration, $this->choices))->problems($posted, $this->stored($record));
    }

    /**
     * Saves the table posted for a saved record, adding its item when it
     * has none and there are variants to save.
     *
     * @throws VariantsRefusedException When the table has a problem, such as a variant removed since it was checked that an order line now refers to.
     * @throws SqlRuntimeException      When a query can't be run.
     */
    public function save(int|string $record, PostedVariants $posted): void
    {
        $problems = $this->problems($record, $posted);
        if ([] !== $problems) {
            throw VariantsRefusedException::because(implode(' ', $problems));
        }

        $item = $this->store->item($this->declaration, $record);
        if (null === $item && [] === $posted->rows) {
            return;
        }

        $this->store->replace($this->declaration, $item ?? $this->store->addItem($this->declaration, $record), $posted);
    }

    /**
     * The record's variants as saved; none for a record not yet created, or with no item.
     *
     * @return list<StoredVariant>
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    private function stored(int|string|null $record): array
    {
        $item = null === $record ? null : $this->store->item($this->declaration, $record);

        return null === $item ? [] : $this->store->variants($this->declaration, $item);
    }
}
