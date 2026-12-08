<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Persistence;

use Contenir\Commerce\Model\Repository\EmailLogRepository;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Commerce\Model\Repository\OrderRepository;
use Contenir\Commerce\Model\Repository\ShippingClassRepository;
use Contenir\Commerce\Model\Repository\ShippingRateRepository;
use Contenir\Commerce\Model\Repository\ShippingZoneCountryRepository;
use Contenir\Commerce\Model\Repository\ShippingZoneRepository;
use Contenir\Commerce\Order\Email\OrderEmailQueue;
use Contenir\Commerce\Order\FulfilmentService;
use Contenir\Commerce\Payment\PaymentGatewayInterface;
use Contenir\Commerce\Payment\UnconfiguredGateway;
use Contenir\Db\Model\EntityManager;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use LogicException;
use PhpDb\Adapter\AdapterInterface;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * contenir-commerce over the site's database, as the add-on's screens use
 * it: the orders and their lines, the emails sent about them, the shipping
 * zones, classes and rates, the FulfilmentService that moves an order along,
 * and the EntityManager the repositories share, for saving in one
 * transaction. Times come from the host's clock.
 *
 * Refunds go through the PaymentGatewayInterface the host lends, which a
 * site or another add-on provides; without one, the gateway is
 * contenir-commerce's UnconfiguredGateway, which refuses to move money.
 *
 * The steps' events go to OrderEvents, which queues the buyer's emails in
 * contenir-commerce's commerce_order_email_queue for the site to send.
 */
final readonly class Commerce
{
    /**
     * @mago-expect lint:excessive-parameter-list One parameter for each service the screens use.
     */
    private function __construct(
        public AdapterInterface $database,
        public OrderRepository $orders,
        public OrderItemRepository $lines,
        public EmailLogRepository $emails,
        public ShippingZoneRepository $zones,
        public ShippingZoneCountryRepository $zoneCountries,
        public FulfilmentService $fulfilment,
        public EntityManager $em,
        public ShippingClassRepository $classes,
        public ShippingRateRepository $rates,
    ) {}

    /**
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host or contenir-commerce can't make a service.
     */
    public static function of(ExtensionContextInterface $context): self
    {
        $database  = SiteDatabase::of($context);
        $em        = new EntityManager($database);
        $container = new CommerceContainer([
            AdapterInterface::class         => $database,
            EntityManager::class            => $em,
            ClockInterface::class           => $context->clock(),
            PaymentGatewayInterface::class  => self::gateway($context),
            EventDispatcherInterface::class => new OrderEvents((new OrderEmailQueue($em))(...), $context->logger()),
        ]);

        return new self(
            $database,
            $container->service(OrderRepository::class),
            $container->service(OrderItemRepository::class),
            $container->service(EmailLogRepository::class),
            $container->service(ShippingZoneRepository::class),
            $container->service(ShippingZoneCountryRepository::class),
            $container->service(FulfilmentService::class),
            $em,
            $container->service(ShippingClassRepository::class),
            $container->service(ShippingRateRepository::class),
        );
    }

    /**
     * @throws ContainerExceptionInterface When the host can't make it.
     */
    private static function gateway(ExtensionContextInterface $context): PaymentGatewayInterface
    {
        $host = $context->services();

        return $host->has(PaymentGatewayInterface::class)
            ? $host->get(PaymentGatewayInterface::class)
            : new UnconfiguredGateway();
    }
}
