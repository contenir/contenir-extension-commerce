<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\ZonesHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_contains;
use function strpos;

/**
 * Shipping › Zones: each zone with its countries and how many classes have a
 * rate there.
 */
#[Group('integration')]
#[Group('handler')]
final class ZonesHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    #[Test]
    public function answersWithTheZonesTemplateTitledZones(): void
    {
        $template = $this->page(ZonesHandler::class)->template;

        static::assertSame(['shipping/zones', 'Zones'], [$template?->name, $template?->title]);
    }

    #[Test]
    public function drawsAZoneWithNoCountries(): void
    {
        $this->addZone('Empty', []);
        $html = $this->drawn($this->page(ZonesHandler::class));

        static::assertStringContainsString('<td class="table__cell">0</td>', $html);
    }

    #[Test]
    public function drawsEachZoneWithItsCountriesAndRates(): void
    {
        $home  = $this->addZone('Home', ['AU']);
        $world = $this->addZone('World', ['US', 'CA', 'GB', 'FR', 'DE', 'IT']);
        $book  = $this->addClass('Book');
        $this->addClass('Poster');
        $this->addRate($book, $home, 1_000, 500);
        $html = $this->drawn($this->page(ZonesHandler::class));

        static::assertSame(
            [true, true, true, true, true],
            [
                str_contains($html, "href=\"/admin/extension/commerce/zone?zone={$home}\">Home</a>"),
                str_contains($html, '<td class="table__cell">1 <span class="text--muted">· Australia</span></td>'),
                str_contains($html, '<td class="table__cell">1 of 2</td>'),
                str_contains(
                    $html,
                    '<td class="table__cell">6 <span class="text--muted">· Canada, France, Germany, Italy, United Kingdom, …</span></td>',
                ),
                str_contains($html, "data-record=\"{$world}\""),
            ],
        );
    }

    #[Test]
    public function listsTheZonesInDisplayOrder(): void
    {
        $this->insert('shipping_zone', ['name' => 'Second', 'sequence' => 2]);
        $this->insert('shipping_zone', ['name' => 'First', 'sequence' => 1]);
        $html = $this->drawn($this->page(ZonesHandler::class));

        static::assertTrue(strpos($html, needle: '>First</a>') < strpos($html, needle: '>Second</a>'));
    }

    #[Test]
    public function saysWhenThereAreNoZones(): void
    {
        static::assertStringContainsString(
            '<h2 class="empty__title">No zones</h2>',
            $this->drawn($this->page(ZonesHandler::class)),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
