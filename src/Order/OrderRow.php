<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Model\Entity\AbstractOrderItemEntity;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\OrderStatus;
use DateTimeImmutable;

use function array_map;
use function array_slice;
use function count;

/**
 * One order as the Orders list shows it: its reference, the buyer and their
 * email, up to three of its lines (each with "× n" when there is more than
 * one) and how many more, where it goes, when it was placed, its status and
 * its total.
 */
final readonly class OrderRow
{
    /**
     * How many lines a row lists before "and n more".
     */
    public const int LINES = 3;

    /**
     * @param list<string> $lines
     *
     * @mago-expect lint:excessive-parameter-list One parameter for each column of the list.
     */
    public function __construct(
        public int $id,
        public string $reference,
        public string $name,
        public string $email,
        public array $lines,
        public int $more,
        public string $place,
        public ?DateTimeImmutable $placed,
        public OrderStatus $status,
        public Money $total,
    ) {}

    /**
     * @param list<AbstractOrderItemEntity> $lines the order's lines, in the order they were added
     *
     * @throws InvalidArgumentException When the stored total is negative.
     */
    public static function of(AbstractOrderEntity $order, array $lines, Destination $destination): self
    {
        return new self(
            $order->orderId ?? 0,
            $order->orderRef,
            (string) $order->customerName,
            (string) $order->customerEmail,
            array_map(self::line(...), array_slice($lines, offset: 0, length: self::LINES)),
            count($lines) > self::LINES ? count($lines) - self::LINES : 0,
            $destination->place($order),
            $order->created,
            $order->status,
            $order->getTotal(),
        );
    }

    private static function line(AbstractOrderItemEntity $line): string
    {
        return $line->quantity > 1 ? "{$line->title} × {$line->quantity}" : $line->title;
    }
}
