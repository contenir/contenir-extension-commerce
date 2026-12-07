<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Exception\OverflowException;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Order\OrderStatus;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Persistence\Commerce;

/**
 * Reads one order for its screen: the order, unless it is still pending
 * (staff never see those), with its lines, the emails sent about it and the
 * shipping zone it goes to.
 */
final readonly class OrderScreen
{
    public function __construct(
        private Commerce $commerce,
        private Destination $destination = new Destination(),
    ) {}

    /**
     * The order with id $id, or null when there is none or it is pending.
     *
     * @throws DbModelException
     */
    public function order(int $id): ?AbstractOrderEntity
    {
        $order = $this->commerce->orders->find($id);

        return null === $order || OrderStatus::Pending === $order->status ? null : $order;
    }

    /**
     * @throws DbModelException
     * @throws InvalidArgumentException When a stored amount is negative.
     * @throws OverflowException        When the lines' total exceeds the integer range of cents.
     */
    public function view(AbstractOrderEntity $order): OrderView
    {
        $id = $order->orderId ?? 0;

        return OrderView::of(
            $order,
            $this->commerce->lines->findByOrderId($id),
            $this->commerce->emails->findByOrderId($id),
            $this->zone($order->deliveryCountry),
            $this->destination,
        );
    }

    /**
     * @throws DbModelException
     */
    private function zone(?string $country): ?string
    {
        $member = null === $country ? null : $this->commerce->zoneCountries->findOneByCountryCode($country);

        return null === $member ? null : $this->commerce->zones->find($member->shippingZoneId)?->name;
    }
}
