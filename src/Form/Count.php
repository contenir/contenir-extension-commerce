<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Form;

/**
 * A number of things as staff read it: "1 country", "3 countries".
 */
final class Count
{
    public static function of(int $count, string $one, string $many): string
    {
        return 1 === $count ? "1 {$one}" : "{$count} {$many}";
    }
}
