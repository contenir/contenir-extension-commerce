<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Payment;

use Contenir\Commerce\Exception\PaymentFailedException;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Payment\CardDetails;
use Contenir\Commerce\Payment\DirectChargeRequest;
use Contenir\Extension\Commerce\Payment\RecordedRefunds;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RecordedRefundsTest extends TestCase
{
    #[Test]
    public function neverChargesACard(): void
    {
        $this->expectException(PaymentFailedException::class);
        $this->expectExceptionMessage('No direct-charge gateway is configured');

        (new RecordedRefunds())->charge(new DirectChargeRequest(
            Money::fromCents(1_000),
            'AUD',
            'ORD-2027-0001',
            new CardDetails('Alex Buyer', '4111111111111111', 12, 2030, '123'),
            'key',
        ));
    }

    #[Test]
    public function recordsARefundAgainstTheCharge(): void
    {
        $refund = (new RecordedRefunds())->refund('nab-txn-1', Money::fromCents(500), 'key');

        static::assertSame(['recorded-nab-txn-1', 'recorded'], [$refund->id, $refund->status]);
    }
}
