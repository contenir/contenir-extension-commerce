<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Form;

use function is_array;
use function is_int;
use function is_numeric;
use function is_scalar;
use function is_string;
use function preg_match;
use function trim;

/**
 * Values of no known type, as a decoded form or a database row holds them,
 * read as the type they should be.
 */
final class Typed
{
    /**
     * Whether text typed now differs from what it was loaded as; true when
     * there is nothing to say what it was.
     */
    public static function changed(mixed $was, string $now): bool
    {
        return null === $was || self::text($was) !== $now;
    }

    /**
     * A number as the database gives it, or 0 when it isn't one.
     */
    public static function id(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A number as the database gives it, or null when it gives none.
     */
    public static function number(mixed $value): ?int
    {
        return null === $value ? null : self::id($value);
    }

    /**
     * Text, or null when there is none.
     */
    public static function optional(string $text): ?string
    {
        return '' === $text ? null : $text;
    }

    /**
     * A scalar as text, trimmed, or '' when it isn't one.
     */
    public static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * A map's values as text, trimmed, by key; none when it isn't a map.
     *
     * @return array<string, string>
     *
     * @mago-expect analysis:mixed-assignment A decoded map is untyped; each value is read as text.
     */
    public static function texts(mixed $values): array
    {
        $texts = [];
        foreach (is_array($values) ? $values : [] as $key => $value) {
            $texts[(string) $key] = self::text($value);
        }

        return $texts;
    }

    /**
     * A whole number of at least zero, given as a number or typed as text,
     * or null when it isn't one.
     */
    public static function whole(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        return is_string($value) && 1 === preg_match('/^\d{1,9}$/D', trim($value)) ? (int) trim($value) : null;
    }
}
