<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingClassEntity;
use Contenir\Commerce\Model\Entity\ShippingRateEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Psr\Clock\ClockInterface;
use Throwable;

use function array_map;
use function max;

/**
 * contenir-commerce's rate table as the Classes and rates grid edits it:
 * the zones, classes and rates read into a grid, and a checked grid saved
 * back in one transaction, every class and rate or none of them. A new
 * class goes after the others.
 */
final readonly class RateTable
{
    public function __construct(
        private Commerce $commerce,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws DbModelException
     */
    public function grid(): RateGrid
    {
        return RateGrid::stored(
            $this->commerce->zones->findAllOrdered(),
            $this->commerce->classes->findAllOrdered(),
            $this->commerce->rates->findBy([]),
        );
    }

    /**
     * The grid staff posted, checked.
     *
     * @param array<array-key, mixed> $posted
     *
     * @throws DbModelException
     */
    public function posted(array $posted): RateGrid
    {
        return RateGrid::posted(
            $posted,
            $this->commerce->zones->findAllOrdered(),
            $this->commerce->classes->findAllOrdered(),
            $this->commerce->rates->findBy([]),
        );
    }

    /**
     * Saves a grid that has no problems: each class's name and weight, and
     * in each zone its rate added, changed or, with both prices blank,
     * removed.
     *
     * @throws Throwable What saving throws, after rolling back.
     */
    public function save(RateGrid $grid): void
    {
        $this->commerce->em->transactional(
            /**
             * @throws DbModelException
             */
            function () use ($grid): void {
                $rates = [];
                foreach ($this->commerce->rates->findBy([]) as $rate) {
                    $rates[$rate->shippingClassId][$rate->shippingZoneId] = $rate;
                }

                $next = max([
                    -1,
                    ...array_map(
                        static fn(ShippingClassEntity $class): int => $class->sequence,
                        $this->commerce->classes->findAllOrdered(),
                    ),
                ]);
                foreach ($grid->rows as $row) {
                    $class = $row->class ?? $this->commerce->classes->newEntity();
                    if (null === $class->shippingClassId) {
                        $class->sequence = ++$next;
                    }

                    $id = $this->saveClass($class, $row);
                    foreach ($grid->zones as $zone) {
                        $zoneId = $zone->shippingZoneId ?? 0;
                        $this->saveRate($rates[$id][$zoneId] ?? null, $row->cell($zoneId)->rate(), $id, $zoneId);
                    }
                }
            },
        );
    }

    /**
     * @throws DbModelException
     */
    private function saveClass(ShippingClassEntity $class, RateRow $row): int
    {
        $now            = $this->clock->now();
        $class->name    = $row->name;
        $class->weight  = $row->grams();
        $class->updated = $now;
        $class->created ??= $now;
        $this->commerce->em->save($class);

        return $class->shippingClassId ?? 0;
    }

    /**
     * @param array{int, int}|null $prices
     *
     * @throws DbModelException
     */
    private function saveRate(?ShippingRateEntity $rate, ?array $prices, int $class, int $zone): void
    {
        if (null === $prices) {
            if (null !== $rate) {
                $this->commerce->em->delete($rate);
            }

            return;
        }

        $now                   = $this->clock->now();
        $rate                  ??= $this->commerce->rates->newEntity();
        $rate->shippingClassId = $class;
        $rate->shippingZoneId  = $zone;
        [$rate->firstItem, $rate->eachAdditional] = $prices;
        $rate->updated = $now;
        $rate->created ??= $now;
        $this->commerce->em->save($rate);
    }
}
