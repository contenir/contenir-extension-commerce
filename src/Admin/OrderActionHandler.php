<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\InvalidTransitionException;
use Contenir\Commerce\Exception\PaymentFailedException;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Order\FulfilmentService;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Order\OrderAction;
use Contenir\Extension\Commerce\Order\OrderActions;
use Contenir\Extension\Commerce\Order\OrderFilter;
use Contenir\Extension\Commerce\Order\OrderScreen;
use Contenir\Extension\Commerce\Order\RefundAmount;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

use function is_array;
use function is_string;

/**
 * Takes the step the order screen posts (`action`) through
 * contenir-commerce's FulfilmentService, and goes back to the order with
 * what happened: Mark processing, Mark dispatched (with the carrier and
 * tracking number posted), Mark delivered, Mark collected, Refund (the
 * amount posted) and Cancel. A step the order's status doesn't offer, or
 * that contenir-commerce or the payment provider refuses, changes nothing
 * and says why.
 */
final class OrderActionHandler implements HandlerInterface
{
    public const string NAME = 'order-action';

    /**
     * Takes the step and says what was done.
     *
     * @param array<array-key, mixed> $posted
     *
     * @throws InvalidTransitionException When the order's status doesn't allow it.
     * @throws PaymentFailedException     When the payment provider refuses a refund.
     * @throws InvalidArgumentException   When the amount to refund isn't one, or is more than is left.
     * @throws DbModelException
     */
    private static function take(
        OrderAction $action,
        AbstractOrderEntity $order,
        FulfilmentService $fulfilment,
        array $posted,
    ): string {
        $ref = $order->orderRef;
        switch ($action) {
            case OrderAction::Processing:
                $fulfilment->markProcessing($order);

                return "{$ref} marked processing.";
            case OrderAction::Dispatch:
                $fulfilment->markDispatched($order, self::text($posted, 'carrier'), self::text($posted, 'tracking'));

                return "{$ref} marked dispatched.";
            case OrderAction::Deliver:
                $fulfilment->markDelivered($order);

                return "{$ref} marked delivered.";
            case OrderAction::Collect:
                $fulfilment->markCollected($order);

                return "{$ref} marked collected.";
            case OrderAction::Refund:
                $amount = RefundAmount::of(self::text($posted, 'amount'))
                    ?? throw new InvalidArgumentException('Enter the amount to refund, in dollars and cents.');
                $fulfilment->refundOrder($order, $amount);

                return "Refund of {$amount->format()} recorded on {$ref}.";
            case OrderAction::Cancel:
                $refunds = OrderActions::for($order)->cancelRefunds;
                $left    = $order->getTotal()->subtract($order->getRefundedAmount());
                $fulfilment->cancelOrder($order);

                return $refunds ? "{$ref} cancelled, and {$left->format()} refunded." : "{$ref} cancelled.";
        }
    }

    /**
     * @param array<array-key, mixed> $posted
     */
    private static function text(array $posted, string $name): string
    {
        return is_string($posted[$name] ?? null) ? $posted[$name] : '';
    }

    /**
     * @throws DbModelException
     * @throws InvalidTransitionException  Never: only the steps the order's status allows are taken.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $commerce = Commerce::of($context);
        $order    = (new OrderScreen($commerce))->order(Urls::orderId($request));
        $filter   = OrderFilter::of($request)->query();
        if (null === $order) {
            return HandlerResult::redirect(Urls::handler(OrdersHandler::NAME, $filter))->withMessage(
                'warning',
                'That order isn’t there.',
            );
        }

        $back = HandlerResult::redirect(Urls::handler(OrderHandler::NAME, ['order' => $order->orderId ?? 0]
            + $filter));
        $body   = $request->getParsedBody();
        $posted = is_array($body) ? $body : [];
        $action = OrderAction::tryFrom(self::text($posted, 'action'));
        if ('POST' !== $request->getMethod() || null === $action) {
            return $back;
        }

        if (! OrderActions::for($order)->offers($action)) {
            return $back->withMessage('warning', "{$order->orderRef} can’t be changed that way now.");
        }

        try {
            return $back->withMessage('success', self::take($action, $order, $commerce->fulfilment, $posted));
        } catch (PaymentFailedException $e) {
            return $back->withMessage('danger', "Nothing was refunded: {$e->getMessage()}");
        } catch (InvalidArgumentException $e) {
            return $back->withMessage('danger', $e->getMessage());
        }
    }
}
