<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Order\OrderFilter;
use Contenir\Extension\Commerce\Order\OrderList;
use Contenir\Extension\Commerce\Order\OrderPages;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The Orders list, where the Commerce area opens: a pill for each group of
 * statuses with how many orders it holds (Active first, and the default),
 * a search by reference, name or email, and the group's orders newest
 * first, a page at a time. A row has no actions of its own: its reference
 * opens the order.
 */
final class OrdersHandler implements HandlerInterface
{
    public const string NAME = 'orders';

    /**
     * @throws DbModelException
     * @throws SqlRuntimeException         When the counts can't be read.
     * @throws InvalidArgumentException    When a stored total is negative.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $list   = new OrderList(Commerce::of($context));
        $filter = OrderFilter::of($request);
        $counts = $list->counts($filter->search);
        $pages  = new OrderPages($filter->page, $counts[$filter->group->value] ?? 0);

        return HandlerResult::template('orders/index', 'Orders', [
            'filter' => $filter,
            'counts' => $counts,
            'pages'  => $pages,
            'orders' => $list->page($filter, $pages),
        ]);
    }
}
