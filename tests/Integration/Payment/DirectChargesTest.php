<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Payment;

use Contenir\Commerce\Payment\DirectChargeGatewayInterface;
use Contenir\Extension\Commerce\Payment\DirectCharges;
use Contenir\Extension\Commerce\Payment\RecordedRefunds;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;
use function get_debug_type;

/**
 * Which direct-charge gateway the Commerce area refunds through: the
 * host's, or recorded refunds when the site's config asks for them.
 */
#[Group('integration')]
final class DirectChargesTest extends TestCase
{
    use CommerceHostTrait;

    /**
     * @return array<string, array{string, string}>
     */
    public static function siteProvider(): array
    {
        return [
            'refunds recorded'                => ['recorded', RecordedRefunds::class],
            'recorded in the local file only' => ['local-only', RecordedRefunds::class],
            'taken back by the local file'    => ['overridden', 'null'],
            'a file that returns no list'     => ['malformed', 'null'],
            'no config'                       => ['none', 'null'],
        ];
    }

    private static function site(string $name): string
    {
        return dirname(__DIR__, levels: 2) . "/TestAsset/Site/{$name}";
    }

    #[Test]
    #[DataProvider('siteProvider')]
    public function followsTheSiteConfig(string $site, string $expected): void
    {
        $this->boot([], self::site($site));

        static::assertSame($expected, get_debug_type(DirectCharges::of($this->context())));
    }

    #[Test]
    public function takesTheGatewayTheHostLendsFirst(): void
    {
        $gateway = $this->createStub(DirectChargeGatewayInterface::class);
        $this->boot([DirectChargeGatewayInterface::class => $gateway], self::site('recorded'));

        static::assertSame($gateway, DirectCharges::of($this->context()));
    }
}
