<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Extension\Commerce\Order\Timeline;
use Contenir\Extension\Commerce\Order\TimelineEntry;
use Contenir\Extension\Commerce\Order\TimelineKind;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\OrderFactory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;

#[Group('unit')]
final class TimelineTest extends TestCase
{
    /**
     * @return array<string, array{TimelineKind, string, string}>
     */
    public static function kindProvider(): array
    {
        return [
            'a step'         => [TimelineKind::Step, 'check', 'primary'],
            'an email'       => [TimelineKind::Email, 'mail', 'info'],
            'a failed email' => [TimelineKind::FailedEmail, 'mail-x', 'error'],
            'money'          => [TimelineKind::Money, 'receipt-refund', 'warning'],
        ];
    }

    /**
     * @return array<string, array{?string, ?string, string}>
     */
    public static function trackingProvider(): array
    {
        return [
            'carrier and number' => ['DHL', '1234', 'DHL · 1234'],
            'carrier alone'      => ['DHL', null, 'DHL'],
            'number alone'       => [null, '1234', '1234'],
            'neither'            => [null, '', ''],
        ];
    }

    private static function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }

    #[Test]
    public function addsTheEmailsSentAboutTheOrder(): void
    {
        $order  = OrderFactory::order(['paidAt' => self::at('2027-02-01 09:01')]);
        $emails = [
            OrderFactory::email('It’s on its way', '2027-02-02 10:00'),
            OrderFactory::email('Your order', '2027-02-01 09:02', 'failed', 'Mailbox unavailable'),
            OrderFactory::email('Your order', '2027-02-01 09:03', 'failed'),
        ];

        static::assertEquals(
            [
                new TimelineEntry(
                    self::at('2027-02-02 10:00'),
                    'It’s on its way',
                    'To buyer@example.com',
                    TimelineKind::Email,
                ),
                new TimelineEntry(
                    self::at('2027-02-01 09:03'),
                    'Not sent: Your order',
                    'To buyer@example.com',
                    TimelineKind::FailedEmail,
                ),
                new TimelineEntry(
                    self::at('2027-02-01 09:02'),
                    'Not sent: Your order',
                    'To buyer@example.com: Mailbox unavailable',
                    TimelineKind::FailedEmail,
                ),
                new TimelineEntry(self::at('2027-02-01 09:01'), 'Paid', '$120.00'),
            ],
            Timeline::of($order, $emails),
        );
    }

    #[Test]
    public function leavesOutAnEmailWithNoTime(): void
    {
        $email          = OrderFactory::email('Your order', '2027-02-01 09:02');
        $email->created = null;

        static::assertSame([], Timeline::of(OrderFactory::order(), [$email]));
    }

    #[Test]
    public function leavesOutWhatHasNotHappened(): void
    {
        static::assertSame([], Timeline::of(OrderFactory::order(), []));
    }

    #[Test]
    public function listsEveryStepNewestFirst(): void
    {
        $order = OrderFactory::order([
            'created'        => self::at('2027-02-01 09:00'),
            'paidAt'         => self::at('2027-02-01 09:01'),
            'dispatchedAt'   => self::at('2027-02-02 10:00'),
            'deliveredAt'    => self::at('2027-02-05 12:00'),
            'collectedAt'    => self::at('2027-02-05 13:00'),
            'refundedAt'     => self::at('2027-02-06 09:00'),
            'cancelledAt'    => self::at('2027-02-06 09:30'),
            'refundedAmount' => 12_000,
            'carrier'        => 'StarTrack',
            'trackingNumber' => 'ST123',
        ]);

        static::assertEquals(
            [
                new TimelineEntry(self::at('2027-02-06 09:30'), 'Cancelled'),
                new TimelineEntry(self::at('2027-02-06 09:00'), 'Refunded in full', '$120.00', TimelineKind::Money),
                new TimelineEntry(self::at('2027-02-05 13:00'), 'Collected'),
                new TimelineEntry(self::at('2027-02-05 12:00'), 'Delivered'),
                new TimelineEntry(self::at('2027-02-02 10:00'), 'Dispatched', 'StarTrack · ST123'),
                new TimelineEntry(self::at('2027-02-01 09:01'), 'Paid', '$120.00'),
                new TimelineEntry(self::at('2027-02-01 09:00'), 'Order placed'),
            ],
            Timeline::of($order, []),
        );
    }

    #[Test]
    #[DataProvider('kindProvider')]
    public function marksEachKindOfEntry(TimelineKind $kind, string $icon, string $tone): void
    {
        static::assertSame([$icon, $tone], [$kind->icon(), $kind->tone()]);
    }

    #[Test]
    public function putsTheLaterOfTwoStepsAtTheSameTimeFirst(): void
    {
        $now   = self::at('2027-02-01 09:00');
        $order = OrderFactory::order([
            'created'     => $now,
            'paidAt'      => $now,
            'refundedAt'  => $now,
            'cancelledAt' => $now,
        ]);

        static::assertSame(
            ['Cancelled', 'Refunded in full', 'Paid', 'Order placed'],
            array_map(static fn(TimelineEntry $entry): string => $entry->title, Timeline::of($order, [])),
        );
    }

    #[Test]
    #[DataProvider('trackingProvider')]
    public function saysHowItWasDispatched(?string $carrier, ?string $number, string $detail): void
    {
        $order = OrderFactory::order([
            'dispatchedAt'   => self::at('2027-02-02 10:00'),
            'carrier'        => $carrier,
            'trackingNumber' => $number,
        ]);

        static::assertSame($detail, Timeline::of($order, [])[0]->detail);
    }
}
