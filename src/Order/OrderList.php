<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Model\Entity\AbstractOrderItemEntity;
use Contenir\Commerce\Order\OrderStatus;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Persistence\Commerce;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use PhpDb\Sql\Expression;
use PhpDb\Sql\Predicate\Like;
use PhpDb\Sql\Predicate\PredicateSet;
use PhpDb\Sql\Select;
use PhpDb\Sql\Sql;

use function array_map;
use function array_sum;
use function is_array;
use function is_numeric;
use function is_string;

/**
 * The orders the Orders list shows: how many each pill holds, and one page of
 * a pill's orders, newest first, with their lines. A search narrows both to
 * orders whose reference, buyer's name or email holds it.
 */
final readonly class OrderList
{
    /**
     * The table contenir-commerce keeps orders in.
     */
    private const string TABLE = 'commerce_order';

    public function __construct(
        private Commerce $commerce,
        private Destination $destination = new Destination(),
    ) {}

    private static function search(Select $select, string $search): void
    {
        if ('' === $search) {
            return;
        }

        $like = "%{$search}%";
        $select->where(new PredicateSet(
            [
                new Like('order_ref', $like),
                new Like('customer_name', $like),
                new Like('customer_email', $like),
            ],
            PredicateSet::OP_OR,
        ));
    }

    /**
     * How many orders each group holds, by the group's value.
     *
     * @return array<string, int>
     *
     * @throws SqlRuntimeException When the query can't be run.
     *
     * @mago-expect analysis:mixed-assignment A result's rows are untyped; each is checked before use.
     */
    public function counts(string $search = ''): array
    {
        $sql    = new Sql($this->commerce->database);
        $select = $sql->select(self::TABLE)
            ->columns(['status', 'orders' => new Expression('COUNT(*)')])
            ->group('status');
        self::search($select, $search);

        $byStatus = [];
        foreach ($sql->prepareStatementForSqlObject($select)->execute() ?? [] as $row) {
            $values = is_array($row) ? $row : [];
            $status = $values['status'] ?? null;
            $orders = $values['orders'] ?? null;
            if (is_string($status) && is_numeric($orders)) {
                $byStatus[$status] = (int) $orders;
            }
        }

        $counts = [];
        foreach (OrderGroup::cases() as $group) {
            $counts[$group->value] = array_sum(array_map(
                static fn(OrderStatus $status): int => $byStatus[$status->value] ?? 0,
                $group->statuses(),
            ));
        }

        return $counts;
    }

    /**
     * One page of the filter's orders, newest first.
     *
     * @return list<OrderRow>
     *
     * @throws DbModelException
     * @throws InvalidArgumentException When a stored total is negative.
     */
    public function page(OrderFilter $filter, OrderPages $pages): array
    {
        $select = $this->commerce->orders->createSelect();
        self::search($select, $filter->search);
        $orders = $this->commerce->orders->findBy(
            ['status' => $filter->group->statuses()],
            ['orderId' => 'DESC'],
            OrderPages::PER_PAGE,
            $pages->offset(),
            $select,
        );
        $lines = $this->linesOf($orders);

        return array_map(
            fn(AbstractOrderEntity $order): OrderRow => OrderRow::of(
                $order,
                $lines[$order->orderId ?? 0] ?? [],
                $this->destination,
            ),
            $orders,
        );
    }

    /**
     * The lines of the orders, in the order they were added, by order id.
     *
     * @param list<AbstractOrderEntity> $orders
     *
     * @return array<int, list<AbstractOrderItemEntity>>
     *
     * @throws DbModelException
     */
    private function linesOf(array $orders): array
    {
        if ([] === $orders) {
            return [];
        }

        $byOrder = [];
        foreach ($this->commerce->lines->findBy(
            ['orderId' => array_map(static fn(AbstractOrderEntity $order): int => $order->orderId ?? 0, $orders)],
            ['orderItemId' => 'ASC'],
        ) as $line) {
            $byOrder[$line->orderId][] = $line;
        }

        return $byOrder;
    }
}
