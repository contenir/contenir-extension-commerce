<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Persistence;

use Contenir\Commerce\Clock\SystemClock;
use Contenir\Commerce\Model\Repository\OrderRepository;
use Contenir\Commerce\Order\FulfilmentService;
use Contenir\Commerce\Payment\PaymentGatewayInterface;
use Contenir\Commerce\Payment\UnconfiguredGateway;
use Contenir\Db\Model\EntityManager;
use Contenir\Extension\Commerce\Persistence\CommerceContainer;
use Contenir\Extension\Commerce\Persistence\ServiceNotFoundException;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use LogicException;
use Override;
use PhpDb\Adapter\AdapterInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use stdClass;

/**
 * contenir-commerce's services, made by its own factories over what the
 * add-on gives it.
 */
#[Group('integration')]
final class CommerceContainerTest extends TestCase
{
    use CommerceHostTrait;

    #[Test]
    public function givesWhatItWasGivenFirst(): void
    {
        $container = new CommerceContainer([OrderRepository::class => 'given']);

        static::assertSame('given', $container->get(OrderRepository::class));
    }

    #[Test]
    public function makesAnInvokableAndFollowsAnAlias(): void
    {
        $container = $this->container();

        static::assertSame(
            [true, true],
            [
                $container->get(SystemClock::class) instanceof SystemClock,
                $container->get(ClockInterface::class) === $container->get(SystemClock::class),
            ],
        );
    }

    #[Test]
    public function makesEachServiceOnceWithItsFactory(): void
    {
        $container = $this->container();
        $service   = $container->service(FulfilmentService::class);

        static::assertSame($service, $container->get(FulfilmentService::class));
    }

    #[Test]
    public function refusesAServiceItDoesNotHave(): void
    {
        $this->expectException(ServiceNotFoundException::class);
        $this->expectExceptionMessage('contenir-commerce has no service "missing"');

        $this->container()->get('missing');
    }

    #[Test]
    public function refusesAServiceOfTheWrongType(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Service "Contenir\\Commerce\\Model\\Repository\\OrderRepository" is a stdClass');

        (new CommerceContainer([OrderRepository::class => new stdClass()]))->service(OrderRepository::class);
    }

    #[Test]
    public function saysWhatItHas(): void
    {
        $container = new CommerceContainer(['given' => 1]);

        static::assertSame(
            [true, true, true, true, false],
            [
                $container->has('given'),
                $container->has(ClockInterface::class),
                $container->has(SystemClock::class),
                $container->has(FulfilmentService::class),
                $container->has('missing'),
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }

    private function container(): CommerceContainer
    {
        return new CommerceContainer([
            AdapterInterface::class        => $this->database,
            EntityManager::class           => new EntityManager($this->database),
            PaymentGatewayInterface::class => new UnconfiguredGateway(),
        ]);
    }
}
