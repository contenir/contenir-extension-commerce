<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use JsonException;

use function array_is_list;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function sprintf;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * The Variants table as its component posts it: a JSON list with a row for
 * each variant, in the order staff left them, each with its id (none for a
 * new variant), label, shipping class, price including GST, stock and the
 * site's own columns, all as typed. Read, it is the rows and what is wrong
 * with them, each problem naming the row by its place in the table.
 */
final readonly class PostedVariants
{
    /**
     * @param list<PostedVariant> $rows
     * @param list<string>        $problems
     */
    private function __construct(
        public array $rows,
        public array $problems,
    ) {}

    /**
     * The table a field's value holds, or null for an empty value, which
     * leaves the variants as they are.
     */
    public static function from(mixed $value): ?self
    {
        return is_string($value) && '' !== trim($value) ? self::read($value) : null;
    }

    /**
     * @mago-expect analysis:mixed-assignment Decoded JSON is untyped; each row is checked before use.
     */
    public static function read(string $posted): self
    {
        try {
            $decoded = json_decode($posted, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }

        if (! is_array($decoded) || ! array_is_list($decoded)) {
            return new self([], ['The variants could not be read. Reload the page and make the changes again.']);
        }

        $rows     = [];
        $problems = [];
        foreach ($decoded as $index => $row) {
            $name = sprintf('Variant %d', $index + 1);
            $read = PostedRow::read(is_array($row) ? $row : [], $name);
            if (is_string($read)) {
                $problems[] = $read;

                continue;
            }

            if (null !== $read->id && in_array($read->id, self::idsOf($rows), strict: true)) {
                $problems[] = "{$name} is in the table twice. Reload the page and make the changes again.";

                continue;
            }

            $rows[] = $read;
        }

        return new self($rows, $problems);
    }

    /**
     * @param list<PostedVariant> $rows
     *
     * @return list<int>
     */
    private static function idsOf(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if (null === $row->id) {
                continue;
            }

            $ids[] = $row->id;
        }

        return $ids;
    }

    /**
     * The ids of the variants posted that already exist.
     *
     * @return list<int>
     */
    public function ids(): array
    {
        return self::idsOf($this->rows);
    }
}
