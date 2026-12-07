<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use DateTimeImmutable;

/**
 * One thing that happened to an order, when it happened, with a detail
 * line when there is more to say.
 */
final readonly class TimelineEntry
{
    public function __construct(
        public DateTimeImmutable $at,
        public string $title,
        public string $detail = '',
        public TimelineKind $kind = TimelineKind::Step,
    ) {}
}
