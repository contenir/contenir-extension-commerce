<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit;

use Contenir\Extension\Api\Registry;
use Contenir\Extension\Commerce\CommerceExtension;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CommerceExtensionTest extends TestCase
{
    #[Test]
    public function declaresNothingYet(): void
    {
        $registry = new Registry(CommerceExtension::HANDLE);
        (new CommerceExtension())->register($registry);

        static::assertEquals((new Registry(CommerceExtension::HANDLE))->registration(), $registry->registration());
    }
}
