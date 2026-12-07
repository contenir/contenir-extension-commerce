<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Commerce\Order\OrderStatus;
use Contenir\Extension\Commerce\Order\StatusBadge;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class StatusBadgeTest extends TestCase
{
    /**
     * @return array<string, array{OrderStatus, string}>
     */
    public static function toneProvider(): array
    {
        return [
            'pending'         => [OrderStatus::Pending, 'outline'],
            'paid'            => [OrderStatus::Paid, 'info-muted'],
            'awaiting pickup' => [OrderStatus::AwaitingPickup, 'info-muted'],
            'processing'      => [OrderStatus::Processing, 'warning-muted'],
            'dispatched'      => [OrderStatus::Dispatched, 'success-muted'],
            'delivered'       => [OrderStatus::Delivered, 'success'],
            'collected'       => [OrderStatus::Collected, 'success'],
            'refunded'        => [OrderStatus::Refunded, 'secondary'],
            'cancelled'       => [OrderStatus::Cancelled, 'outline'],
        ];
    }

    #[Test]
    #[DataProvider('toneProvider')]
    public function drawsEachStatusInItsTone(OrderStatus $status, string $tone): void
    {
        static::assertSame($tone, StatusBadge::tone($status));
    }
}
