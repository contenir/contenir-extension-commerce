<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

/**
 * What an entry in an order's timeline records, which sets its marker: a
 * step in the order's life, an email (sent, or failed), or money moving.
 */
enum TimelineKind
{
    case Step;
    case Email;
    case FailedEmail;
    case Money;

    public function icon(): string
    {
        return match ($this) {
            self::Step => 'check',
            self::Email => 'mail',
            self::FailedEmail => 'mail-x',
            self::Money => 'receipt-refund',
        };
    }

    /**
     * The marker's modifier in the dashboard's timeline.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Step => 'primary',
            self::Email => 'info',
            self::FailedEmail => 'error',
            self::Money => 'warning',
        };
    }
}
