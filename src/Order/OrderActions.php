<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Order\OrderStatus;

use function in_array;

/**
 * What staff can do to an order in its status, as the order screen's header
 * offers it: one primary button for the next step (Mark dispatched while it
 * waits to go out, Mark delivered once it has, Mark collected while it waits
 * for pickup), then an Actions menu with Mark processing for a paid order,
 * and Refund… and Cancel… after a line. A refund is offered while some of
 * the total is left to refund; a cancel until the order is sent.
 */
final readonly class OrderActions
{
    /**
     * @param list<OrderAction> $steps   the menu's steps, before the line
     * @param list<OrderAction> $closing the menu's refund and cancel, after it
     */
    private function __construct(
        public ?OrderAction $primary,
        public array $steps,
        public array $closing,
        public bool $cancelRefunds,
    ) {}

    public static function for(AbstractOrderEntity $order): self
    {
        $status  = $order->status;
        $closing = [];
        if ($status->canTransitionTo(OrderStatus::Refunded) && $order->refundedAmount < $order->total) {
            $closing[] = OrderAction::Refund;
        }

        if (OrderStatus::Pending !== $status && $status->canTransitionTo(OrderStatus::Cancelled)) {
            $closing[] = OrderAction::Cancel;
        }

        return new self(
            match ($status) {
                OrderStatus::Paid, OrderStatus::Processing => OrderAction::Dispatch,
                OrderStatus::Dispatched                    => OrderAction::Deliver,
                OrderStatus::AwaitingPickup                => OrderAction::Collect,
                default                                    => null,
            },
            OrderStatus::Paid === $status ? [OrderAction::Processing] : [],
            $closing,
            OrderStatus::Paid === $status || OrderStatus::Processing === $status,
        );
    }

    /**
     * The label of $action's button or menu item for this order: a cancel
     * that refunds nothing is "Cancel order…".
     */
    public function label(OrderAction $action): string
    {
        return OrderAction::Cancel === $action && ! $this->cancelRefunds ? 'Cancel order…' : $action->label();
    }

    /**
     * Whether the order screen offers $action now.
     */
    public function offers(OrderAction $action): bool
    {
        return (
            $action === $this->primary
                || in_array($action, $this->steps, strict: true)
                || in_array($action, $this->closing, strict: true)
        );
    }
}
