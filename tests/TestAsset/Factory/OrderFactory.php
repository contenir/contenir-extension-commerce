<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\TestAsset\Factory;

use Contenir\Commerce\Model\Entity\EmailLogEntity;
use Contenir\Commerce\Model\Entity\OrderEntity;
use Contenir\Commerce\Model\Entity\OrderItemEntity;
use Contenir\Commerce\Order\OrderStatus;
use DateTimeImmutable;

/**
 * Orders, their lines and the emails sent about them, in memory, as
 * contenir-commerce hydrates them: a paid order for \$120 by default, with
 * whatever properties a test gives it.
 */
final class OrderFactory
{
    public static function email(
        string $subject,
        string $at,
        string $status = 'sent',
        ?string $error = null,
    ): EmailLogEntity {
        $email            = new EmailLogEntity();
        $email->orderId   = 1;
        $email->recipient = 'buyer@example.com';
        $email->subject   = $subject;
        $email->status    = $status;
        $email->error     = $error;
        $email->created   = new DateTimeImmutable($at);

        return $email;
    }

    public static function line(
        string $title,
        int $unitPrice = 5_000,
        int $quantity = 1,
        ?string $variantLabel = null,
        ?string $description = null,
    ): OrderItemEntity {
        $line               = new OrderItemEntity();
        $line->orderId      = 1;
        $line->title        = $title;
        $line->unitPrice    = $unitPrice;
        $line->quantity     = $quantity;
        $line->variantLabel = $variantLabel;
        $line->description  = $description;

        return $line;
    }

    /**
     * @param array<string, mixed> $properties
     */
    public static function order(array $properties = []): OrderEntity
    {
        $order                = new OrderEntity();
        $order->orderId       = 1;
        $order->orderRef      = 'ORD-2027-0001';
        $order->status        = OrderStatus::Paid;
        $order->total         = 12_000;
        $order->customerName  = 'Alex Buyer';
        $order->customerEmail = 'buyer@example.com';
        foreach ($properties as $property => $value) {
            $order->{$property} = $value;
        }

        return $order;
    }

    /**
     * An order shipped to an address in $country.
     *
     * @param array<string, mixed> $properties
     */
    public static function shipped(string $country = 'AU', array $properties = []): OrderEntity
    {
        return self::order(
            $properties
                + [
                    'deliveryName'     => 'Alex Buyer',
                    'deliveryAddress1' => '1 Sample Street',
                    'deliverySuburb'   => 'Exampleton',
                    'deliveryState'    => 'VIC',
                    'deliveryPostcode' => '3000',
                    'deliveryCountry'  => $country,
                ],
        );
    }
}
