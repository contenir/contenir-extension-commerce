<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Persistence;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

use function sprintf;

/**
 * Asked for a service that neither contenir-commerce nor the add-on provides.
 */
final class ServiceNotFoundException extends RuntimeException implements NotFoundExceptionInterface
{
    public static function named(string $id): self
    {
        return new self(sprintf('contenir-commerce has no service "%s"', $id));
    }
}
