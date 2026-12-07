<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Persistence;

use Contenir\Commerce\ConfigProvider;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

use function array_key_exists;
use function get_debug_type;
use function sprintf;

/**
 * contenir-commerce's services as its ConfigProvider declares them, made by
 * its own factories on first use, over the services the add-on gives it: the
 * site's database and EntityManager, the host's clock and a payment gateway.
 * The CMS has no container of contenir-commerce's, so the add-on builds the
 * order services the way a site's container would.
 */
final class CommerceContainer implements ContainerInterface
{
    /**
     * @var array{
     *     aliases: array<class-string, class-string>,
     *     invokables: array<class-string, class-string>,
     *     factories: array<class-string, class-string>
     * }
     */
    private readonly array $dependencies;

    /**
     * @param array<string, mixed> $services What the add-on gives contenir-commerce, by name; these come first
     */
    public function __construct(
        private array $services,
    ) {
        $this->dependencies = (new ConfigProvider())->getDependencies();
    }

    /**
     * @throws ServiceNotFoundException    When there is no such service.
     * @throws ContainerExceptionInterface When a factory fails.
     *
     * @mago-expect analysis:mixed-assignment A container's services are untyped.
     */
    #[Override]
    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->services)) {
            return $this->services[$id];
        }

        $service             = $this->make($id);
        $this->services[$id] = $service;

        return $service;
    }

    #[Override]
    public function has(string $id): bool
    {
        return (
            array_key_exists($id, $this->services)
                || array_key_exists($id, $this->dependencies['aliases'])
                || array_key_exists($id, $this->dependencies['invokables'])
                || array_key_exists($id, $this->dependencies['factories'])
        );
    }

    /**
     * The service named $type, checked to be one.
     *
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T
     *
     * @throws ServiceNotFoundException    When there is no such service.
     * @throws ContainerExceptionInterface When a factory fails.
     * @throws LogicException              When the service is not a $type.
     *
     * @mago-expect analysis:mixed-assignment A container's services are untyped; the type is checked here.
     */
    public function service(string $type): object
    {
        $service = $this->get($type);
        if (! $service instanceof $type) {
            throw new LogicException(sprintf('Service "%s" is a %s', $type, get_debug_type($service)));
        }

        return $service;
    }

    /**
     * @param class-string $factory
     *
     * @mago-expect analysis:unknown-class-instantiation contenir-commerce's ConfigProvider names its factories by class-string.
     * @mago-expect analysis:invalid-callable Each of contenir-commerce's factories is invokable with the container and the name.
     */
    private function build(string $factory, string $id): mixed
    {
        return (new $factory())($this, $id);
    }

    /**
     * @throws ServiceNotFoundException    When there is no such service.
     * @throws ContainerExceptionInterface When a factory fails.
     *
     * @mago-expect analysis:unknown-class-instantiation contenir-commerce's ConfigProvider names its invokables by class-string.
     */
    private function make(string $id): mixed
    {
        $aliases    = $this->dependencies['aliases'];
        $invokables = $this->dependencies['invokables'];
        $factories  = $this->dependencies['factories'];

        return match (true) {
            array_key_exists($id, $aliases)    => $this->get($aliases[$id]),
            array_key_exists($id, $invokables) => new $invokables[$id](),
            array_key_exists($id, $factories)  => $this->build($factories[$id], $id),
            default                            => throw ServiceNotFoundException::named($id),
        };
    }
}
