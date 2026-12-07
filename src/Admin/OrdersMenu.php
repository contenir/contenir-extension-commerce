<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Module\MenuGroup;
use Contenir\Extension\Api\Module\MenuInterface;
use Contenir\Extension\Api\Module\MenuItem;
use Contenir\Extension\Commerce\Order\OrderGroup;
use Contenir\Extension\Commerce\Order\OrderList;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

use function in_array;
use function preg_replace;

/**
 * The Commerce area's section menu: Commerce › Orders, with how many orders
 * are active (paid and waiting to go out) beside it, current on the list and
 * on any order; then Shipping › Zones (current on a zone too) and Classes
 * and rates; then Discounts › Vouchers (current on a voucher too).
 */
final class OrdersMenu implements MenuInterface
{
    /**
     * @throws DbModelException
     * @throws SqlRuntimeException         When the counts can't be read.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function groups(ServerRequestInterface $request, ExtensionContextInterface $context): array
    {
        $screen = preg_replace('#^.*/#', replacement: '', subject: $request->getUri()->getPath());

        return [
            new MenuGroup('Commerce', [new MenuItem(
                'Orders',
                OrdersHandler::NAME,
                current: in_array(
                    $screen,
                    [OrdersHandler::NAME, OrderHandler::NAME, OrderActionHandler::NAME],
                    strict: true,
                ),
                count: (new OrderList(Commerce::of($context)))->counts()[OrderGroup::Active->value] ?? 0,
            )]),
            new MenuGroup('Shipping', [
                new MenuItem(
                    'Zones',
                    ZonesHandler::NAME,
                    current: in_array($screen, [ZonesHandler::NAME, ZoneHandler::NAME], strict: true),
                ),
                new MenuItem('Classes and rates', RatesHandler::NAME, current: RatesHandler::NAME === $screen),
            ]),
            new MenuGroup('Discounts', [new MenuItem(
                'Vouchers',
                VouchersHandler::NAME,
                current: in_array($screen, [VouchersHandler::NAME, VoucherHandler::NAME], strict: true),
            )]),
        ];
    }
}
