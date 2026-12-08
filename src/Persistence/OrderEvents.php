<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Persistence;

use Closure;
use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The PSR-14 dispatcher the add-on gives contenir-commerce's
 * FulfilmentService, which hands each order event to one listener:
 * contenir-commerce's OrderEmailQueue, which queues the buyer's dispatched
 * and refund emails for the site to send, since the CMS runs none of the
 * site's own listeners. A step is saved before its events are dispatched,
 * so a listener that fails is logged and never thrown: staff see the step
 * done, and no email is queued for it.
 */
final readonly class OrderEvents implements EventDispatcherInterface
{
    /**
     * @param Closure(object): void $listener
     */
    public function __construct(
        private Closure $listener,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function dispatch(object $event): object
    {
        try {
            ($this->listener)($event);
        } catch (Throwable $e) {
            $this->logger->error('The order email for {event} could not be queued: {reason}', [
                'event'     => $event::class,
                'reason'    => $e->getMessage(),
                'exception' => $e,
            ]);
        }

        return $event;
    }
}
