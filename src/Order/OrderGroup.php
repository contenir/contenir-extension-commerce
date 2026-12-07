<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Order\OrderStatus;

use function array_filter;
use function array_values;
use function in_array;
use function is_string;

/**
 * The pills over the Orders list: Active (paid and waiting to go out, the
 * default), Completed (sent or collected), Refunded & cancelled, and All.
 * Pending orders, whose buyer hasn't paid, are in none of them: staff never
 * see them.
 */
enum OrderGroup: string
{
    case Active    = 'active';
    case Completed = 'completed';
    case Closed    = 'closed';
    case All       = 'all';

    /**
     * The group an address asks for, Active when it asks for none it knows.
     */
    public static function asked(mixed $value): self
    {
        return is_string($value) ? self::tryFrom($value) ?? self::Active : self::Active;
    }

    public function holds(OrderStatus $status): bool
    {
        return in_array($status, $this->statuses(), strict: true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Completed => 'Completed',
            self::Closed => 'Refunded & cancelled',
            self::All => 'All',
        };
    }

    /**
     * @return list<OrderStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::Active => [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::AwaitingPickup],
            self::Completed => [OrderStatus::Dispatched, OrderStatus::Delivered, OrderStatus::Collected],
            self::Closed => [OrderStatus::Refunded, OrderStatus::Cancelled],
            self::All => array_values(
                array_filter(
                    OrderStatus::cases(),
                    static fn(OrderStatus $status): bool => OrderStatus::Pending !== $status,
                ),
            ),
        };
    }
}
