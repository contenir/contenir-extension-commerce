<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Form;

use DateTimeImmutable;
use DateTimeZone;

/**
 * A day staff choose in a date field (YYYY-MM-DD), as the midnight that
 * starts it in the site's time zone.
 */
final class Day
{
    /**
     * Whether $typed is blank or a real day.
     */
    public static function isBlankOrDay(string $typed, DateTimeZone $zone): bool
    {
        return '' === $typed || null !== self::start($typed, $zone);
    }

    /**
     * The midnight that starts the day, or null when $typed isn't a real day.
     */
    public static function start(string $typed, DateTimeZone $zone): ?DateTimeImmutable
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $typed, $zone);

        return false !== $day && $day->format('Y-m-d') === $typed ? $day : null;
    }
}
