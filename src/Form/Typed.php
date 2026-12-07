<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Form;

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
