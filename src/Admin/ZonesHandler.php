<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\ZoneList;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Shipping › Zones: each zone in display order, with the countries it
 * covers and how many classes have a rate there. A zone's name opens it, and
 * Add starts a new one.
 */
final class ZonesHandler implements HandlerInterface
{
    public const string NAME = 'zones';

    /**
     * @throws DbModelException
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        return HandlerResult::template('shipping/zones', 'Zones', [
            'zones' => (new ZoneList(Commerce::of($context)))->rows(),
        ]);
    }
}
