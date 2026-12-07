<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

/**
 * A zone as the Zones list shows it: its name, the countries it covers, and
 * how many of the classes have a rate there.
 */
final readonly class ZoneRow
{
    /**
     * @param list<string> $countries The countries' names, in alphabetical order
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $countries,
        public int $rated,
        public int $classes,
    ) {}
}
