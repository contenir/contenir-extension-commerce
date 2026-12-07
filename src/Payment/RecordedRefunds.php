<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Payment;

use Contenir\Commerce\Exception\PaymentFailedException;
use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Payment\DirectCharge;
use Contenir\Commerce\Payment\DirectChargeGatewayInterface;
use Contenir\Commerce\Payment\DirectChargeRequest;
use Contenir\Commerce\Payment\RefundResult;
use Override;
use SensitiveParameter;

/**
 * Refunds of direct charges that staff make in the payment provider's own
 * portal: a refund is only recorded against the order, and the provider is
 * never called. The Commerce area never charges a card.
 */
final readonly class RecordedRefunds implements DirectChargeGatewayInterface
{
    public const string STATUS = 'recorded';

    /**
     * @throws PaymentFailedException Always.
     */
    #[Override]
    public function charge(#[SensitiveParameter] DirectChargeRequest $request): DirectCharge
    {
        throw PaymentFailedException::directChargeNotConfigured();
    }

    #[Override]
    public function refund(string $chargeId, ?Money $amount = null, ?string $idempotencyKey = null): RefundResult
    {
        return new RefundResult("recorded-{$chargeId}", self::STATUS);
    }
}
