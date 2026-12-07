<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Form;

use function mb_strlen;
use function sprintf;

/**
 * A name staff give a record, such as a zone or a shipping class: it must be
 * there, and fit the column it is stored in.
 */
final class Name
{
    public const int LENGTH = 255;

    /**
     * What is wrong with $name, or null when nothing is; $missing says what
     * to do when it is empty.
     */
    public static function problem(string $name, string $missing): ?string
    {
        return match (true) {
            '' === $name                    => $missing,
            mb_strlen($name) > self::LENGTH => sprintf('Keep the name to %d characters.', self::LENGTH),
            default                         => null,
        };
    }
}
