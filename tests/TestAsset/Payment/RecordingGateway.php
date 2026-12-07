<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\TestAsset\Payment;

use Contenir\Commerce\Exception\PaymentFailedException;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Payment\CheckoutRequest;
use Contenir\Commerce\Payment\CheckoutSession;
use Contenir\Commerce\Payment\PaymentGatewayInterface;
use Contenir\Commerce\Payment\RefundResult;
use LogicException;
use Override;
use RuntimeException;

use function count;

/**
 * A payment provider that records the refunds it is asked for, or refuses
 * every one once told to. The order screen never takes a payment, so the
 * checkout methods are not expected to be called.
 */
final class RecordingGateway implements PaymentGatewayInterface
{
    /**
     * @var list<array{string, ?int}> Each refund's payment and amount in cents, null for what is left
     */
    public array $refunds = [];

    public bool $refuses = false;

    #[Override]
    public function createCheckoutSession(CheckoutRequest $request): CheckoutSession
    {
        throw new LogicException('The order screen takes no payment');
    }

    #[Override]
    public function expireCheckoutSession(string $sessionId): CheckoutSession
    {
        throw new LogicException('The order screen expires no checkout');
    }

    #[Override]
    public function refund(string $paymentIntentId, ?Money $amount = null, ?string $idempotencyKey = null): RefundResult
    {
        if ($this->refuses) {
            throw PaymentFailedException::fromProvider('refund', new RuntimeException('Card issuer declined'));
        }

        $this->refunds[] = [$paymentIntentId, $amount?->amount];

        return new RefundResult('re_' . (string) count($this->refunds), 'succeeded');
    }

    #[Override]
    public function retrieveCheckoutSession(string $sessionId): CheckoutSession
    {
        throw new LogicException('The order screen reads no checkout');
    }
}
