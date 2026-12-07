<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Payment;

use Contenir\Commerce\Payment\DirectChargeGatewayInterface;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Psr\Container\ContainerExceptionInterface;

use function is_array;
use function is_file;
use function sprintf;

/**
 * How the Commerce area refunds an order paid by a direct charge: through
 * the DirectChargeGatewayInterface the host lends, or, when the site's
 * config/autoload/extensions/commerce.global.php (or its .local.php) sets
 * 'refunds' to 'recorded', by recording the refund for staff to make in the
 * payment provider's portal. Otherwise there is none, and contenir-commerce
 * refuses those refunds.
 */
final class DirectCharges
{
    public const string RECORDED = 'recorded';

    /**
     * @throws ContainerExceptionInterface When the host can't make the gateway it lends.
     */
    public static function of(ExtensionContextInterface $context): ?DirectChargeGatewayInterface
    {
        $host = $context->services();
        if ($host->has(DirectChargeGatewayInterface::class)) {
            return $host->get(DirectChargeGatewayInterface::class);
        }

        return self::refunds($context) === self::RECORDED ? new RecordedRefunds() : null;
    }

    /**
     * The site's 'refunds' setting, the local file's over the global one's.
     *
     * @mago-expect analysis:mixed-assignment A config file returns whatever it returns.
     */
    private static function refunds(ExtensionContextInterface $context): mixed
    {
        $refunds = null;
        foreach (['global', 'local'] as $kind) {
            $path = sprintf(
                '%s/config/autoload/extensions/%s.%s.php',
                $context->sitePath(),
                $context->handle()->value,
                $kind,
            );
            $config = is_file($path) ? (require $path) : null;
            $own    = is_array($config) ? $config['extensions'][$context->handle()->value] ?? null : null;
            if (is_array($own)) {
                $refunds = $own['refunds'] ?? $refunds;
            }
        }

        return $refunds;
    }
}
