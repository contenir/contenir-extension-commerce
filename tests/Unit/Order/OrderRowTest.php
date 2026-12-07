<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\OrderStatus;
use Contenir\Extension\Commerce\Order\Destination;
use Contenir\Extension\Commerce\Order\OrderRow;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\OrderFactory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function range;

#[Group('unit')]
final class OrderRowTest extends TestCase
{
    /**
     * @return array<string, array{int, list<string>, int}>
     */
    public static function linesProvider(): array
    {
        return [
            'none'  => [0, [], 0],
            'one'   => [1, ['Item 1'], 0],
            'three' => [3, ['Item 1', 'Item 2', 'Item 3'], 0],
            'four'  => [4, ['Item 1', 'Item 2', 'Item 3'], 1],
            'six'   => [6, ['Item 1', 'Item 2', 'Item 3'], 3],
        ];
    }

    #[Test]
    #[DataProvider('linesProvider')]
    public function listsUpToThreeLinesAndCountsTheRest(int $count, array $lines, int $more): void
    {
        $row = OrderRow::of(
            OrderFactory::order(),
            array_map(static fn(int $n) => OrderFactory::line("Item {$n}"), $count > 0 ? range(1, $count) : []),
            new Destination(),
        );

        static::assertSame([$lines, $more], [$row->lines, $row->more]);
    }

    #[Test]
    public function readsABuyerWithoutANameOrEmailAsBlank(): void
    {
        $row = OrderRow::of(
            OrderFactory::order(['customerName' => null, 'customerEmail' => null]),
            [],
            new Destination(),
        );

        static::assertSame(['', ''], [$row->name, $row->email]);
    }

    #[Test]
    public function readsTheOrderForItsRow(): void
    {
        $placed = new DateTimeImmutable('2027-02-02 21:39');
        $row    = OrderRow::of(
            OrderFactory::shipped('NZ', [
                'orderId'  => 7,
                'orderRef' => 'ORD-2027-0007',
                'created'  => $placed,
                'status'   => OrderStatus::Processing,
            ]),
            [],
            new Destination(),
        );

        static::assertEquals(
            new OrderRow(
                7,
                'ORD-2027-0007',
                'Alex Buyer',
                'buyer@example.com',
                [],
                0,
                'Exampleton VIC 3000, New Zealand',
                $placed,
                OrderStatus::Processing,
                Money::fromCents(12_000),
            ),
            $row,
        );
    }

    #[Test]
    public function showsTheQuantityOfALineOfMoreThanOne(): void
    {
        $row = OrderRow::of(
            OrderFactory::order(),
            [OrderFactory::line('Harbour at dawn', quantity: 2), OrderFactory::line('Street corner', quantity: 1)],
            new Destination(),
        );

        static::assertSame(['Harbour at dawn × 2', 'Street corner'], $row->lines);
    }
}
