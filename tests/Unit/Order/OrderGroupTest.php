<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Commerce\Order\OrderStatus;
use Contenir\Extension\Commerce\Order\OrderGroup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_filter;
use function array_map;
use function array_values;

#[Group('unit')]
final class OrderGroupTest extends TestCase
{
    /**
     * @return array<string, array{mixed, OrderGroup}>
     */
    public static function askedProvider(): array
    {
        return [
            'nothing'        => [null, OrderGroup::Active],
            'active'         => ['active', OrderGroup::Active],
            'completed'      => ['completed', OrderGroup::Completed],
            'closed'         => ['closed', OrderGroup::Closed],
            'all'            => ['all', OrderGroup::All],
            'an unknown one' => ['pending', OrderGroup::Active],
            'not text'       => [['all'], OrderGroup::Active],
        ];
    }

    /**
     * @return array<string, array{OrderStatus, OrderGroup}>
     */
    public static function statusProvider(): array
    {
        return [
            'paid'            => [OrderStatus::Paid, OrderGroup::Active],
            'processing'      => [OrderStatus::Processing, OrderGroup::Active],
            'awaiting pickup' => [OrderStatus::AwaitingPickup, OrderGroup::Active],
            'dispatched'      => [OrderStatus::Dispatched, OrderGroup::Completed],
            'delivered'       => [OrderStatus::Delivered, OrderGroup::Completed],
            'collected'       => [OrderStatus::Collected, OrderGroup::Completed],
            'refunded'        => [OrderStatus::Refunded, OrderGroup::Closed],
            'cancelled'       => [OrderStatus::Cancelled, OrderGroup::Closed],
        ];
    }

    #[Test]
    public function labelsThePills(): void
    {
        static::assertSame(
            ['Active', 'Completed', 'Refunded & cancelled', 'All'],
            array_map(static fn(OrderGroup $group): string => $group->label(), OrderGroup::cases()),
        );
    }

    #[Test]
    public function leavesPendingOrdersOutOfEveryGroup(): void
    {
        static::assertSame(
            [false, false, false, false],
            array_map(static fn(OrderGroup $group): bool => $group->holds(OrderStatus::Pending), OrderGroup::cases()),
        );
    }

    #[Test]
    #[DataProvider('statusProvider')]
    public function putsEachStatusInOneGroupAndInAll(OrderStatus $status, OrderGroup $group): void
    {
        static::assertSame(
            [$group, OrderGroup::All],
            array_values(array_filter(OrderGroup::cases(), static fn(OrderGroup $case): bool => $case->holds($status))),
        );
    }

    #[Test]
    #[DataProvider('askedProvider')]
    public function readsTheGroupAnAddressAsksFor(mixed $value, OrderGroup $group): void
    {
        static::assertSame($group, OrderGroup::asked($value));
    }
}
