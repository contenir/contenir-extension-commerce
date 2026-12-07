<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Form\Count;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\ShippingRemoval;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Deletes the zone the zone screen posts (zone=<id>), with its countries and
 * its rates, all together, and goes back to the zones. Buyers in those
 * countries can't check out until the countries are in another zone.
 */
final class ZoneDeleteHandler implements HandlerInterface
{
    public const string NAME = 'zone-delete';

    /**
     * @throws DbModelException
     * @throws Throwable                   What deleting throws, after rolling back.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $commerce = Commerce::of($context);
        $zone     = $commerce->zones->find(Urls::id($request, 'zone'));
        if (null === $zone) {
            return HandlerResult::redirect(Urls::handler(ZonesHandler::NAME))->withMessage(
                'warning',
                'That zone isn’t there.',
            );
        }

        if ('POST' !== $request->getMethod()) {
            return HandlerResult::redirect(Urls::handler(ZoneHandler::NAME, ['zone' => $zone->shippingZoneId ?? 0]));
        }

        [$countries, $rates] = (new ShippingRemoval($commerce))->deleteZone($zone);

        $removed = Count::of($countries, 'country', 'countries') . ' and ' . Count::of($rates, 'rate', 'rates');

        return HandlerResult::redirect(Urls::handler(ZonesHandler::NAME))->withMessage(
            'success',
            "{$zone->name} deleted, with its {$removed}.",
        );
    }
}
