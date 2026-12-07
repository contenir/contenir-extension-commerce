<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\OverflowException;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Api\Handler\ParentPage;
use Contenir\Extension\Commerce\Order\OrderFilter;
use Contenir\Extension\Commerce\Order\OrderScreen;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * One order's screen, as a Contenir record screen: its reference with its
 * status beside it, Back to the pill it was opened from, an Actions menu
 * and the next step; the buyer, delivery and billing, the items, what the
 * buyer wrote; payment and the timeline beside them. The breadcrumb shows
 * it under Orders. An order that isn't there, or is still pending, goes back
 * to the list.
 */
final class OrderHandler implements HandlerInterface
{
    public const string NAME = 'order';

    /**
     * @throws DbModelException
     * @throws InvalidArgumentException    When a stored amount is negative.
     * @throws OverflowException           When the lines' total exceeds the integer range of cents.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $screen = new OrderScreen(Commerce::of($context));
        $order  = $screen->order(Urls::orderId($request));
        $back   = OrderFilter::of($request)->query();
        if (null === $order) {
            return HandlerResult::redirect(Urls::handler(OrdersHandler::NAME, $back))->withMessage(
                'warning',
                'That order isn’t there.',
            );
        }

        return HandlerResult::template(
            'orders/order',
            $order->orderRef,
            ['view' => $screen->view($order), 'back' => $back],
            [],
            new ParentPage('Orders', OrdersHandler::NAME, $back),
        );
    }
}
