<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Persistence;

use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Testing\ServiceMap;
use Contenir\Extension\Commerce\Persistence\SiteDatabase;
use LogicException;
use PhpDb\Adapter\AdapterInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[Group('unit')]
final class SiteDatabaseTest extends TestCase
{
    #[Test]
    public function refusesAServiceThatIsNotADatabase(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The host offers no site database as "extensions.database.site"');

        SiteDatabase::of($this->context([SiteDatabase::SERVICE => new stdClass()]));
    }

    #[Test]
    public function takesTheSiteDatabaseTheHostOffers(): void
    {
        $database = $this->createStub(AdapterInterface::class);

        static::assertSame($database, SiteDatabase::of($this->context([SiteDatabase::SERVICE => $database])));
    }

    /**
     * @param array<string, object> $services
     */
    private function context(array $services): ExtensionContextInterface
    {
        $context = $this->createStub(ExtensionContextInterface::class);
        $context->method('services')->willReturn(new ServiceMap($services));

        return $context;
    }
}
