<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Config\CommerceSettings;
use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Model\Entity\AbstractEmailLogEntity;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Model\Entity\AbstractOrderItemEntity;
use Contenir\Commerce\Money\Money;

use function array_filter;
use function implode;

/**
 * One order as its screen shows it: the status badge's tone, the delivery
 * address, zone and tracking, the billing address, the lines with the items' total, shipping,
 * total and the tax it includes (or that it's a tax-free export), what has
 * been refunded and is left, the timeline, and the actions its status
 * offers.
 */
final readonly class OrderView
{
    /**
     * @param list<string>                  $address
     * @param list<string>                  $billing
     * @param list<AbstractOrderItemEntity> $lines
     * @param list<TimelineEntry>           $timeline
     *
     * @mago-expect lint:excessive-parameter-list One parameter for each part of the screen.
     */
    public function __construct(
        public AbstractOrderEntity $order,
        public string $tone,
        public array $address,
        public array $billing,
        public ?string $zone,
        public string $tracking,
        public array $lines,
        public Money $items,
        public string $taxNote,
        public Money $left,
        public array $timeline,
        public OrderActions $actions,
    ) {}

    /**
     * What a line is, under its title: its variant's label and its
     * description, where it has them.
     */
    public static function detail(AbstractOrderItemEntity $line): string
    {
        return implode(' · ', array_filter(
            [(string) $line->variantLabel, (string) $line->description],
            static fn(string $part): bool => '' !== $part,
        ));
    }

    /**
     * What the discount line of the totals reads: "Discount", with the voucher's code when the order used one; empty
     * for an order without a discount.
     */
    public static function discount(AbstractOrderEntity $order): string
    {
        if ($order->discount <= 0) {
            return '';
        }

        $code = (string) $order->voucherCode;

        return '' === $code ? 'Discount' : "Discount · {$code}";
    }

    /**
     * @param list<AbstractOrderItemEntity> $lines  the order's lines, in the order they were added
     * @param list<AbstractEmailLogEntity>  $emails the emails sent about it
     * @param string|null                   $zone   the shipping zone of its delivery country, if it has one
     *
     * @throws InvalidArgumentException When a stored amount is negative.
     * @throws OverflowException        When the lines' total exceeds the integer range of cents.
     */
    public static function of(
        AbstractOrderEntity $order,
        array $lines,
        array $emails,
        ?string $zone,
        Destination $destination = new Destination(),
    ): self {
        $items = Money::zero();
        foreach ($lines as $line) {
            $items = $items->add($line->getTotal());
        }

        return new self(
            $order,
            StatusBadge::tone($order->status),
            $destination->address($order),
            $destination->billing($order),
            $zone,
            self::tracking($order),
            $lines,
            $items,
            self::taxNote($order, $destination),
            $order->getTotal()->subtract($order->getRefundedAmount()),
            Timeline::of($order, $emails),
            OrderActions::for($order),
        );
    }

    /**
     * @throws InvalidArgumentException When the stored tax is negative.
     */
    private static function taxNote(AbstractOrderEntity $order, Destination $destination): string
    {
        $label = CommerceSettings::DEFAULT_TAX_LABEL;
        if ($order->gstAmount > 0) {
            return "includes {$label} of {$order->getGstAmount()->format()}";
        }

        return $destination->isOverseas($order) ? "{$label}-free export" : "no {$label}";
    }

    /**
     * The carrier and tracking number of a dispatched order, "Not given" when
     * staff gave neither; empty before it is dispatched.
     */
    private static function tracking(AbstractOrderEntity $order): string
    {
        if (null === $order->dispatchedAt) {
            return '';
        }

        $tracking = implode(' · ', array_filter(
            [(string) $order->carrier, (string) $order->trackingNumber],
            static fn(string $part): bool => '' !== $part,
        ));

        return '' === $tracking ? 'Not given' : $tracking;
    }
}
