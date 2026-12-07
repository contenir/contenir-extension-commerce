<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Contenir\Commerce\Model\Entity\ShippingClassEntity;
use Contenir\Commerce\Model\Entity\ShippingZoneEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Persistence\Commerce;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use PhpDb\Sql\Sql;
use Throwable;

use function count;
use function is_array;
use function is_numeric;
use function is_string;

/**
 * Deletes a zone, with its countries and rates, or a class, with its rates,
 * each in one transaction so nothing is left half-deleted. A class that a
 * variant still ships as is not deleted: deleting it would leave those
 * variants with no class, and so unshippable.
 */
final readonly class ShippingRemoval
{
    /**
     * The table contenir-commerce keeps variants in.
     */
    private const string VARIANTS = 'item_variant';

    public function __construct(
        private Commerce $commerce,
    ) {}

    /**
     * A variant as staff know it: its label, its SKU, or its id.
     *
     * @param array<array-key, mixed> $variant
     *
     * @mago-expect analysis:mixed-assignment A result's row is untyped; each value is checked before use.
     */
    private static function describe(array $variant): string
    {
        $label = $variant['label'] ?? null;
        if (is_string($label) && '' !== $label) {
            return $label;
        }

        $sku = $variant['sku'] ?? null;
        if (is_string($sku) && '' !== $sku) {
            return $sku;
        }

        return 'variant ' . (is_numeric($variant['item_variant_id'] ?? null) ? $variant['item_variant_id'] : '');
    }

    /**
     * Deletes the class and its rates, returning how many rates went.
     *
     * @throws Throwable What deleting throws, after rolling back.
     */
    public function deleteClass(ShippingClassEntity $class): int
    {
        return $this->commerce->em->transactional(
            /**
             * @throws DbModelException
             */
            function () use ($class): int {
                $rates = $this->commerce->rates->findBy(['shippingClassId' => $class->shippingClassId]);
                foreach ($rates as $rate) {
                    $this->commerce->em->delete($rate);
                }

                $this->commerce->em->delete($class);

                return count($rates);
            },
        );
    }

    /**
     * Deletes the zone, its countries and its rates, returning how many
     * countries and rates went.
     *
     * @return array{int, int}
     *
     * @throws Throwable What deleting throws, after rolling back.
     */
    public function deleteZone(ShippingZoneEntity $zone): array
    {
        return $this->commerce->em->transactional(
            /**
             * @throws DbModelException
             */
            function () use ($zone): array {
                $id        = $zone->shippingZoneId ?? 0;
                $countries = $this->commerce->zoneCountries->findByZoneId($id);
                $rates     = $this->commerce->rates->findByZoneId($id);
                foreach ([...$countries, ...$rates] as $row) {
                    $this->commerce->em->delete($row);
                }

                $this->commerce->em->delete($zone);

                return [count($countries), count($rates)];
            },
        );
    }

    /**
     * The variants that ship as the class, each by its label, its SKU, or
     * its id when it has neither, in the order they were added.
     *
     * @return list<string>
     *
     * @throws SqlRuntimeException When the query can't be run.
     *
     * @mago-expect analysis:mixed-assignment A result's rows are untyped; each is checked before use.
     */
    public function variantsOf(ShippingClassEntity $class): array
    {
        $sql    = new Sql($this->commerce->database);
        $select = $sql->select(self::VARIANTS)
            ->columns(['item_variant_id', 'label', 'sku'])
            ->where(['shipping_class_id' => $class->shippingClassId])
            ->order('item_variant_id');

        $variants = [];
        foreach ($sql->prepareStatementForSqlObject($select)->execute() ?? [] as $row) {
            $variants[] = self::describe(is_array($row) ? $row : []);
        }

        return $variants;
    }
}
