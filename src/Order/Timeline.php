<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Model\Entity\AbstractEmailLogEntity;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;

use function array_filter;
use function array_map;
use function array_reverse;
use function array_values;
use function implode;
use function usort;

/**
 * An order's timeline, newest first, from what the order records: when it
 * was placed, paid, dispatched (with the carrier and tracking number),
 * delivered, collected, refunded in full and cancelled, and the emails sent
 * about it, from the email log. contenir-commerce keeps no time for a
 * partial refund or for Processing, so those don't show.
 */
final class Timeline
{
    /**
     * @param list<AbstractEmailLogEntity> $emails
     *
     * @return list<TimelineEntry>
     *
     * @throws InvalidArgumentException When the stored refunded amount is negative.
     */
    public static function of(AbstractOrderEntity $order, array $emails): array
    {
        $steps = [
            null === $order->created ? null : new TimelineEntry($order->created, 'Order placed'),
            null === $order->paidAt ? null : new TimelineEntry($order->paidAt, 'Paid', $order->getTotal()->format()),
            null === $order->dispatchedAt
                ? null
                : new TimelineEntry(
                    $order->dispatchedAt,
                    'Dispatched',
                    implode(' · ', array_filter(
                        [
                            (string) $order->carrier,
                            (string) $order->trackingNumber,
                        ],
                        static fn(string $part): bool => '' !== $part,
                    )),
                ),
            null === $order->deliveredAt ? null : new TimelineEntry($order->deliveredAt, 'Delivered'),
            null === $order->collectedAt ? null : new TimelineEntry($order->collectedAt, 'Collected'),
            null === $order->refundedAt
                ? null
                : new TimelineEntry(
                    $order->refundedAt,
                    'Refunded in full',
                    $order->getRefundedAmount()->format(),
                    TimelineKind::Money,
                ),
            null === $order->cancelledAt ? null : new TimelineEntry($order->cancelledAt, 'Cancelled'),
            ...array_map(self::email(...), $emails),
        ];

        return self::newestFirst(array_values(array_filter($steps)));
    }

    private static function email(AbstractEmailLogEntity $email): ?TimelineEntry
    {
        if (null === $email->created) {
            return null;
        }

        $failed = 'failed' === $email->status;

        return new TimelineEntry(
            $email->created,
            $failed ? "Not sent: {$email->subject}" : $email->subject,
            $failed && null !== $email->error ? "To {$email->recipient}: {$email->error}" : "To {$email->recipient}",
            $failed ? TimelineKind::FailedEmail : TimelineKind::Email,
        );
    }

    /**
     * Newest first; of two at the same time, the later step first, as the
     * sort keeps the reversed order of equals.
     *
     * @param list<TimelineEntry> $entries in the order they happen
     *
     * @return list<TimelineEntry>
     */
    private static function newestFirst(array $entries): array
    {
        $newest = array_reverse($entries);
        usort($newest, static fn(TimelineEntry $a, TimelineEntry $b): int => $b->at <=> $a->at);

        return $newest;
    }
}
