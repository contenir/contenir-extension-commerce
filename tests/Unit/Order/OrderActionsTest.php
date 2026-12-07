<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Commerce\Order\OrderStatus;
use Contenir\Extension\Commerce\Order\OrderAction;
use Contenir\Extension\Commerce\Order\OrderActions;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\OrderFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_filter;
use function array_values;
use function in_array;

#[Group('unit')]
final class OrderActionsTest extends TestCase
{
    /**
     * @return array<string, array{OrderStatus, ?OrderAction, list<OrderAction>, list<OrderAction>, bool}>
     */
    public static function statusProvider(): array
    {
        return [
            'paid'            => [
                OrderStatus::Paid,
                OrderAction::Dispatch,
                [OrderAction::Processing],
                [OrderAction::Refund, OrderAction::Cancel],
                true,
            ],
            'processing'      => [
                OrderStatus::Processing,
                OrderAction::Dispatch,
                [],
                [OrderAction::Refund, OrderAction::Cancel],
                true,
            ],
            'dispatched'      => [OrderStatus::Dispatched, OrderAction::Deliver, [], [OrderAction::Refund], false],
            'delivered'       => [OrderStatus::Delivered, null, [], [OrderAction::Refund], false],
            'awaiting pickup' => [
                OrderStatus::AwaitingPickup,
                OrderAction::Collect,
                [],
                [OrderAction::Refund, OrderAction::Cancel],
                false,
            ],
            'collected'       => [OrderStatus::Collected, null, [], [OrderAction::Refund], false],
            'refunded'        => [OrderStatus::Refunded, null, [], [], false],
            'cancelled'       => [OrderStatus::Cancelled, null, [], [], false],
            'pending'         => [OrderStatus::Pending, null, [], [], false],
        ];
    }

    #[Test]
    public function namesACancelThatRefundsNothing(): void
    {
        $pickup = OrderActions::for(OrderFactory::order(['status' => OrderStatus::AwaitingPickup]));
        $paid   = OrderActions::for(OrderFactory::order());

        static::assertSame(
            ['Cancel order…', 'Cancel and refund…', 'Refund…', 'Refund…'],
            [
                $pickup->label(OrderAction::Cancel),
                $paid->label(OrderAction::Cancel),
                $pickup->label(OrderAction::Refund),
                $paid->label(OrderAction::Refund),
            ],
        );
    }

    #[Test]
    public function offersARefundOfWhatIsLeftAfterAPartOne(): void
    {
        $actions = OrderActions::for(OrderFactory::order([
            'status'         => OrderStatus::Delivered,
            'refundedAmount' => 11_999,
        ]));

        static::assertSame([OrderAction::Refund], $actions->closing);
    }

    /**
     * @param list<OrderAction> $steps
     * @param list<OrderAction> $closing
     */
    #[Test]
    #[DataProvider('statusProvider')]
    public function offersExactlyWhatItLists(
        OrderStatus $status,
        ?OrderAction $primary,
        array $steps,
        array $closing,
    ): void {
        $actions = OrderActions::for(OrderFactory::order(['status' => $status]));

        $listed = [$primary, ...$steps, ...$closing];

        static::assertSame(
            array_values(array_filter(
                OrderAction::cases(),
                static fn(OrderAction $action): bool => in_array($action, $listed, strict: true),
            )),
            array_values(array_filter(OrderAction::cases(), $actions->offers(...))),
        );
    }

    #[Test]
    public function offersNoRefundOnceTheWholeTotalIsRefunded(): void
    {
        $actions = OrderActions::for(OrderFactory::order([
            'status'         => OrderStatus::Delivered,
            'refundedAmount' => 12_000,
        ]));

        static::assertSame([], $actions->closing);
    }

    /**
     * @param list<OrderAction> $steps
     * @param list<OrderAction> $closing
     */
    #[Test]
    #[DataProvider('statusProvider')]
    public function offersWhatTheStatusAllows(
        OrderStatus $status,
        ?OrderAction $primary,
        array $steps,
        array $closing,
        bool $cancelRefunds,
    ): void {
        $actions = OrderActions::for(OrderFactory::order(['status' => $status]));

        static::assertSame([$primary, $steps, $closing, $cancelRefunds], [
            $actions->primary,
            $actions->steps,
            $actions->closing,
            $actions->cancelRefunds,
        ]);
    }
}
