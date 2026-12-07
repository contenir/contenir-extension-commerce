<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;

use function array_map;
use function in_array;
use function mb_strlen;
use function sprintf;

/**
 * What is wrong with a Variants table posted for a record, beyond how its
 * rows read: a variant that isn't the record's, a shipping class or a site
 * column's choice that isn't on its list, a site column typed too long, and
 * a variant removed that an order line refers to (see RemovedVariants).
 */
final readonly class VariantCheck
{
    public function __construct(
        private VariantsDeclaration $declaration,
        private VariantChoices $choices,
    ) {}

    /**
     * @param array<string, string> $options
     */
    private static function columnProblem(string $name, VariantColumn $column, string $typed, array $options): ?string
    {
        return match (true) {
            '' === $typed                             => null,
            $column->isChosen() && null === ($options[$typed] ?? null)
                => "{$name}: choose a {$column->label} from the list.",
            mb_strlen($typed) > PostedVariant::LENGTH => sprintf(
                '%s: keep the %s to %d characters.',
                $name,
                $column->label,
                PostedVariant::LENGTH,
            ),
            default                                   => null,
        };
    }

    /**
     * @param list<StoredVariant> $stored The record's variants as saved
     *
     * @return list<string>
     *
     * @throws SqlRuntimeException When a query can't be run.
     */
    public function problems(PostedVariants $posted, array $stored): array
    {
        $ids      = array_map(static fn(StoredVariant $variant): int => $variant->id, $stored);
        $classes  = $this->choices->classes();
        $options  = [];
        $problems = [];
        foreach ($this->declaration->columns as $column) {
            $options[$column->name] = $this->choices->options($column);
        }

        foreach ($posted->rows as $index => $row) {
            $name = sprintf('Variant %d', $index + 1);
            if (null !== $row->id && ! in_array($row->id, $ids, strict: true)) {
                $problems[] = "{$name} is no longer this record’s. Reload the page to see its variants as they are now.";
            }

            if (null !== $row->shippingClass && null === ($classes[$row->shippingClass] ?? null)) {
                $problems[] = "{$name}: choose a shipping class from the list.";
            }

            foreach ($this->declaration->columns as $column) {
                $problem = self::columnProblem(
                    $name,
                    $column,
                    $row->column($column->name),
                    $options[$column->name] ?? [],
                );
                if (null === $problem) {
                    continue;
                }

                $problems[] = $problem;
            }
        }

        return [...$problems, ...RemovedVariants::problems($posted, $stored)];
    }
}
