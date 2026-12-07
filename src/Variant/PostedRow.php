<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Commerce\Form\Decimal;
use Contenir\Extension\Commerce\Form\Typed;

use function is_array;
use function mb_strlen;
use function sprintf;

/**
 * One row of the Variants table as the component posts it, read into a
 * PostedVariant, or what is wrong with it: an id or columns that can't be
 * read, a shipping class that isn't a number, a price that isn't an amount,
 * a stock that isn't a whole number, or a label too long for its column.
 */
final class PostedRow
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function read(array $row, string $name): PostedVariant|string
    {
        $id    = Typed::whole($row['id'] ?? null) ?? 0;
        $class = Typed::text($row['shippingClass'] ?? null);
        $stock = Typed::text($row['stock'] ?? null);
        $label = Typed::text($row['label'] ?? null);
        $price = Decimal::parse(Typed::text($row['price'] ?? null), places: 2);

        return match (true) {
            null !== ($row['id'] ?? null) && 0 === $id,
            ! is_array($row['columns'] ?? []),
                => "{$name} could not be read. Reload the page and make the changes again.",
            '' !== $class && null === Typed::whole($class) => "{$name}: choose a shipping class from the list.",
            null === $price                                => "{$name}: give its price including GST, such as 49.50.",
            '' !== $stock && null === Typed::whole($stock)
                => "{$name}: give its stock as a whole number, or leave it blank when it isn’t counted.",
            mb_strlen($label) > PostedVariant::LENGTH      => sprintf(
                '%s: keep the label to %d characters.',
                $name,
                PostedVariant::LENGTH,
            ),
            default                                        => new PostedVariant(
                0 === $id ? null : $id,
                Typed::optional($label),
                Typed::whole($class),
                $price,
                Typed::whole($stock),
                self::columns($row['columns'] ?? []),
            ),
        };
    }

    /**
     * The site's columns as typed, by name.
     *
     * @return array<string, string>
     *
     * @mago-expect analysis:mixed-assignment A decoded row is untyped; each value is read as text.
     */
    private static function columns(mixed $columns): array
    {
        $read = [];
        foreach (is_array($columns) ? $columns : [] as $name => $value) {
            $read[(string) $name] = Typed::text($value);
        }

        return $read;
    }
}
