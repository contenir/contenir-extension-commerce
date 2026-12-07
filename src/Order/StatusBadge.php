<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Order\OrderStatus;

/**
 * How an order's status is drawn: its label in a badge of the dashboard's
 * tone for it, from waiting (paid) through on its way to done.
 */
final class StatusBadge
{
    public static function tone(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Paid, OrderStatus::AwaitingPickup => 'info-muted',
            OrderStatus::Processing                        => 'warning-muted',
            OrderStatus::Dispatched                        => 'success-muted',
            OrderStatus::Delivered, OrderStatus::Collected => 'success',
            OrderStatus::Refunded                          => 'secondary',
            OrderStatus::Pending, OrderStatus::Cancelled   => 'outline',
        };
    }
}
