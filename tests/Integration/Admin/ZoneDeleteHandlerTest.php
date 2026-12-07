<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\ZoneDeleteHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Override;
use PhpDb\Adapter\Exception\InvalidQueryException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Deleting a zone: its countries and rates go with it, all or nothing, and
 * other zones are left alone.
 */
#[Group('integration')]
#[Group('handler')]
final class ZoneDeleteHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    #[Test]
    public function deletesAZoneWithNothingInIt(): void
    {
        $zone = $this->addZone('Empty', []);

        static::assertSame(
            [['level' => 'success', 'text' => 'Empty deleted, with its 0 countries and 0 rates.']],
            $this->page(ZoneDeleteHandler::class, 'POST', ['zone' => $zone])->messages,
        );
    }

    #[Test]
    public function deletesNothingWhenAnyPartFails(): void
    {
        $zone = $this->addZone('Home', ['AU']);
        $this->addRate($this->addClass('Book'), $zone, 1_000, 500);
        $this->database->query(
            'CREATE TRIGGER keep_zones BEFORE DELETE ON shipping_zone BEGIN SELECT RAISE(ABORT, \'kept\'); END',
            [],
        );
        $failed = null;
        try {
            $this->page(ZoneDeleteHandler::class, 'POST', ['zone' => $zone]);
        } catch (InvalidQueryException $e) {
            $failed = $e;
        }

        static::assertSame(
            [true, [['name' => 'Home']], [['country_code' => 'AU']], [['first_item' => 1_000]]],
            [
                $failed instanceof InvalidQueryException,
                $this->rows('shipping_zone', ['name'], 'shipping_zone_id'),
                $this->rows('shipping_zone_country', ['country_code'], 'country_code'),
                $this->rows('shipping_rate', ['first_item'], 'shipping_rate_id'),
            ],
        );
    }

    #[Test]
    public function deletesTheZoneWithItsCountriesAndRates(): void
    {
        $home  = $this->addZone('Home', ['AU']);
        $away  = $this->addZone('Pacific', ['NZ', 'FJ']);
        $class = $this->addClass('Book');
        $this->addRate($class, $home, 1_000, 500);
        $this->addRate($class, $away, 2_000, 1_000);
        $result = $this->page(ZoneDeleteHandler::class, 'POST', ['zone' => $away]);

        static::assertSame(
            [
                '/admin/extension/commerce/zones',
                [['level' => 'success', 'text' => 'Pacific deleted, with its 2 countries and 1 rate.']],
                [['name' => 'Home']],
                [['country_code' => 'AU']],
                [['shipping_zone_id' => $home]],
            ],
            [
                $result->url,
                $result->messages,
                $this->rows('shipping_zone', ['name'], 'shipping_zone_id'),
                $this->rows('shipping_zone_country', ['country_code'], 'country_code'),
                $this->rows('shipping_rate', ['shipping_zone_id'], 'shipping_rate_id'),
            ],
        );
    }

    #[Test]
    public function goesBackToTheZonesForAZoneThatIsNotThere(): void
    {
        $result = $this->page(ZoneDeleteHandler::class, 'POST', ['zone' => 99]);

        static::assertSame(
            ['/admin/extension/commerce/zones', [['level' => 'warning', 'text' => 'That zone isn’t there.']]],
            [$result->url, $result->messages],
        );
    }

    #[Test]
    public function goesBackToTheZoneWithoutAPost(): void
    {
        $zone   = $this->addZone('Home', ['AU']);
        $result = $this->page(ZoneDeleteHandler::class, query: ['zone' => $zone]);

        static::assertSame(
            ["/admin/extension/commerce/zone?zone={$zone}", [['name' => 'Home']]],
            [$result->url, $this->rows('shipping_zone', ['name'], 'shipping_zone_id')],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
