<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Persistence;

use Contenir\Extension\Api\Testing\MemoryLogger;
use Contenir\Extension\Commerce\Persistence\OrderEvents;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

#[Group('unit')]
final class OrderEventsTest extends TestCase
{
    #[Test]
    public function aListenerThatFailsIsLoggedAndTheEventStillReturned(): void
    {
        $logger = new MemoryLogger();
        $event  = new stdClass();
        $events = new OrderEvents(static function (object $event): void {
            throw new RuntimeException('no such table: commerce_order_email_queue');
        }, $logger);

        static::assertSame(
            [
                $event,
                'error',
                'The order email for {event} could not be queued: {reason}',
                stdClass::class,
                'no such table: commerce_order_email_queue',
            ],
            [
                $events->dispatch($event),
                $logger->entries()[0]['level'] ?? null,
                $logger->entries()[0]['message'] ?? null,
                $logger->entries()[0]['context']['event'] ?? null,
                $logger->entries()[0]['context']['reason'] ?? null,
            ],
        );
    }

    #[Test]
    public function theListenerIsGivenEachEvent(): void
    {
        $heard  = [];
        $logger = new MemoryLogger();
        $first  = new stdClass();
        $second = new stdClass();
        $events = new OrderEvents(static function (object $event) use (&$heard): void {
            $heard[] = $event;
        }, $logger);

        static::assertSame(
            [$first, $second, [$first, $second], []],
            [$events->dispatch($first), $events->dispatch($second), $heard, $logger->entries()],
        );
    }
}
