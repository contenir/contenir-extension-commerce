<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingClassEntity;
use Contenir\Commerce\Model\Entity\ShippingRateEntity;
use Contenir\Extension\Commerce\Form\Decimal;
use Contenir\Extension\Commerce\Form\Name;

use function array_filter;
use function array_map;
use function is_array;
use function is_string;
use function trim;

/**
 * One row of the rates grid: a shipping class, its name and weight in
 * kilograms, and its rate in each zone, as staff see and type them, with what
 * is wrong with them. A row for a class not saved yet has no class.
 */
final readonly class RateRow
{
    /**
     * Three decimals for kilograms as grams.
     */
    private const int GRAMS = 3;

    /**
     * @param array<int, RateCell>  $cells  Each zone's rate, by the zone's id
     * @param array<string, string> $errors What is wrong, by "name", "weight" or self::zone()
     */
    public function __construct(
        public ?ShippingClassEntity $class,
        public string $name,
        public string $weight = '',
        public array $cells = [],
        public array $errors = [],
    ) {}

    /**
     * The row staff posted, its fields being "name", "weight", and "first"
     * and "extra" each holding a price by zone id, checked.
     *
     * @param array<array-key, mixed> $fields
     * @param list<int>               $zones  The zones' ids
     */
    public static function posted(?ShippingClassEntity $class, array $fields, array $zones): self
    {
        $name   = self::text($fields, 'name');
        $weight = self::text($fields, 'weight');
        $first  = is_array($fields['first'] ?? null) ? $fields['first'] : [];
        $extra  = is_array($fields['extra'] ?? null) ? $fields['extra'] : [];
        $cells  = [];
        $errors = [
            'name'   => Name::problem($name, 'Name the class.'),
            'weight' => self::weightProblem($weight),
        ];
        foreach ($zones as $zone) {
            $cells[$zone]              = new RateCell(self::text($first, $zone), self::text($extra, $zone));
            $errors[self::zone($zone)] = $cells[$zone]->problem();
        }

        return new self($class, $name, $weight, $cells, array_filter($errors));
    }

    /**
     * The class as stored, with its rates.
     *
     * @param array<int, ShippingRateEntity> $rates The class's rates, by zone id
     */
    public static function stored(ShippingClassEntity $class, array $rates): self
    {
        return new self(
            $class,
            $class->name,
            null === $class->weight ? '' : Decimal::trimmed($class->weight, self::GRAMS),
            array_map(RateCell::of(...), $rates),
        );
    }

    /**
     * The key of a zone's prices in errors.
     */
    public static function zone(int $zone): string
    {
        return "zone-{$zone}";
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    private static function text(array $fields, int|string $name): string
    {
        return is_string($fields[$name] ?? null) ? trim($fields[$name]) : '';
    }

    /**
     * What is wrong with a weight in kilograms, or null when nothing is: blank
     * is no weight.
     */
    private static function weightProblem(string $weight): ?string
    {
        if ('' === $weight || null !== Decimal::parse($weight, self::GRAMS)) {
            return null;
        }

        return 'Enter the weight in kilograms, such as 2.25.';
    }

    /**
     * A zone's rate as typed; blank when there is none.
     */
    public function cell(int $zone): RateCell
    {
        return $this->cells[$zone] ?? new RateCell();
    }

    /**
     * The weight in grams, or null for none.
     */
    public function grams(): ?int
    {
        return Decimal::parse($this->weight, self::GRAMS);
    }

    /**
     * A new row left empty, which saving skips.
     */
    public function isBlank(): bool
    {
        return (
            null === $this->class
                && '' === $this->name
                && '' === $this->weight
                && [] === array_filter($this->cells, static fn(RateCell $cell): bool => ! $cell->isBlank())
        );
    }
}
