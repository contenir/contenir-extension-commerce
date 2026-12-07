<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\ZoneHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_contains;

/**
 * A zone's screen: its name and countries, the countries other zones hold,
 * the classes with no rate there, and saving the name and countries together.
 */
#[Group('integration')]
#[Group('handler')]
final class ZoneHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    #[Test]
    public function addsANewZoneAfterTheOthers(): void
    {
        $this->insert('shipping_zone', ['name' => 'Home', 'sequence' => 4]);
        $result = $this->page(ZoneHandler::class, 'POST', body: ['name' => 'Pacific', 'countries' => ['NZ']]);
        $rows   = $this->rows('shipping_zone', ['shipping_zone_id', 'name', 'sequence', 'created'], 'shipping_zone_id');

        static::assertSame(
            [
                '/admin/extension/commerce/zone?zone=2',
                [
                    ['shipping_zone_id' => 1, 'name' => 'Home', 'sequence' => 4, 'created' => null],
                    ['shipping_zone_id' => 2, 'name' => 'Pacific', 'sequence' => 5, 'created' => '2027-02-04 10:00:00'],
                ],
                [['shipping_zone_id' => 2, 'country_code' => 'NZ']],
            ],
            [
                $result->url,
                $rows,
                $this->rows('shipping_zone_country', ['shipping_zone_id', 'country_code'], 'country_code'),
            ],
        );
    }

    #[Test]
    public function answersWithTheZoneUnderZones(): void
    {
        $zone     = $this->addZone('Home', ['AU']);
        $template = $this->page(ZoneHandler::class, query: ['zone' => $zone])->template;

        static::assertSame(
            ['shipping/zone', 'Home', 'Zones', 'zones'],
            [$template?->name, $template?->title, $template?->parent?->title, $template?->parent?->handler],
        );
    }

    #[Test]
    public function drawsTheNameAndTheCountriesTickedOrHeldElsewhere(): void
    {
        $zone = $this->addZone('Home', ['AU']);
        $this->addZone('Pacific', ['NZ']);
        $html = $this->drawn($this->page(ZoneHandler::class, query: ['zone' => $zone]));

        static::assertSame(...self::holds(
            $html,
            [
                '<h1 class="pageheader__title">Update Zone</h1>',
                'name="name" class="input form__control" value="Home"',
                'name="countries[]" value="AU" checked><span class="checkbox__label">Australia</span>',
                '<label class="checkbox checkbox--disabled" data-country="new zealand"><input type="checkbox" class="checkbox__input" name="countries[]" value="NZ" disabled><span class="checkbox__label">New Zealand <span class="text--muted">· Pacific</span></span></label>',
                'name="countries[]" value="FR">',
                '<span data-country-count>1 country</span> selected.',
                "action=\"/admin/extension/commerce/zone?zone={$zone}\"",
                'aria-controls="zone-countries" data-country-filter',
            ],
            ['aria-invalid'],
        ));
    }

    #[Test]
    public function goesBackToTheZonesForAZoneThatIsNotThere(): void
    {
        $result = $this->page(ZoneHandler::class, query: ['zone' => 99]);

        static::assertSame(
            ['/admin/extension/commerce/zones', [['level' => 'warning', 'text' => 'That zone isn’t there.']]],
            [$result->url, $result->messages],
        );
    }

    #[Test]
    public function keepsACountryTheListDoesNotName(): void
    {
        $zone = $this->addZone('Home', ['AU', 'QQ']);
        $html = $this->drawn($this->page(ZoneHandler::class, query: ['zone' => $zone]));
        $this->page(ZoneHandler::class, 'POST', ['zone' => $zone], ['name' => 'Home', 'countries' => ['QQ']]);

        static::assertSame(
            [true, [['country_code' => 'QQ']]],
            [
                str_contains($html, 'name="countries[]" value="QQ" checked><span class="checkbox__label">QQ</span>'),
                $this->rows('shipping_zone_country', ['country_code'], 'country_code'),
            ],
        );
    }

    #[Test]
    public function keepsWhenTheZoneWasCreated(): void
    {
        $zone = $this->insert('shipping_zone', ['name' => 'Home', 'created' => '2026-01-01 09:00:00']);
        $this->page(ZoneHandler::class, 'POST', ['zone' => $zone], ['name' => 'Australia']);

        static::assertSame(
            [['created' => '2026-01-01 09:00:00', 'updated' => '2027-02-04 10:00:00']],
            $this->rows('shipping_zone', ['created', 'updated'], 'shipping_zone_id'),
        );
    }

    #[Test]
    public function namesTheClassesWithNoRateInTheZone(): void
    {
        $zone = $this->addZone('Home', ['AU', 'NZ']);
        $book = $this->addClass('Book', sequence: 1);
        $this->addClass('Poster', sequence: 2);
        $this->addClass('Tote', sequence: 3);
        $this->addRate($book, $zone, 1_000, 500);
        $html = $this->drawn($this->page(ZoneHandler::class, query: ['zone' => $zone]));

        static::assertSame(
            [true, true],
            [
                str_contains(
                    $html,
                    'Poster, Tote have no rate here, so a cart holding any of them can’t be sent here.',
                ),
                str_contains($html, '<span data-country-count>2 countries</span>'),
            ],
        );
    }

    #[Test]
    public function namesTheOneClassWithNoRate(): void
    {
        $zone = $this->addZone('Home', ['AU']);
        $this->addClass('Poster');

        static::assertStringContainsString(
            'Poster has no rate here, so a cart holding it can’t be sent here.',
            $this->drawn($this->page(ZoneHandler::class, query: ['zone' => $zone])),
        );
    }

    #[Test]
    public function offersToDeleteASavedZone(): void
    {
        $zone = $this->addZone('Home', ['AU', 'NF']);
        $html = $this->drawn($this->page(ZoneHandler::class, query: ['zone' => $zone]));

        static::assertSame(...self::holds(
            $html,
            [
                'commandfor="zone-delete" command="show-modal"',
                '<h2 class="alertdialog__title" id="zone-delete-title">Delete Home?</h2>',
                'This removes the zone with its 2 countries and its rates.',
                "action=\"/admin/extension/commerce/zone-delete?zone={$zone}\"",
            ],
            [],
        ));
    }

    #[Test]
    public function readsAPostWithoutABodyAsEmpty(): void
    {
        $zone = $this->addZone('Home', ['AU']);
        $html = $this->drawn((new ZoneHandler())->handle(
            (new ServerRequest('POST', '/admin/extension/commerce/zone'))->withQueryParams(['zone' => $zone]),
            $this->context(),
        ));

        static::assertStringContainsString('Name the zone.', $html);
    }

    #[Test]
    public function savesTheNameAndCountriesTogether(): void
    {
        $zone   = $this->addZone('Home', ['AU', 'NF']);
        $result = $this->page(
            ZoneHandler::class,
            'POST',
            ['zone' => $zone],
            [
                'name'      => ' Australia ',
                'countries' => ['AU', 'CX'],
            ],
        );

        static::assertSame(
            [
                "/admin/extension/commerce/zone?zone={$zone}",
                [['level' => 'success', 'text' => 'Australia saved.']],
                [['name' => 'Australia', 'updated' => '2027-02-04 10:00:00']],
                [
                    ['shipping_zone_id' => $zone, 'country_code' => 'AU'],
                    ['shipping_zone_id' => $zone, 'country_code' => 'CX'],
                ],
            ],
            [
                $result->url,
                $result->messages,
                $this->rows('shipping_zone', ['name', 'updated'], 'shipping_zone_id'),
                $this->rows('shipping_zone_country', ['shipping_zone_id', 'country_code'], 'country_code'),
            ],
        );
    }

    #[Test]
    public function saysWhenEveryClassHasARate(): void
    {
        $zone = $this->addZone('Home', ['AU']);
        $this->addRate($this->addClass('Book'), $zone, 0, 0);

        static::assertStringContainsString(
            'Every class has a rate in this zone.',
            $this->drawn($this->page(ZoneHandler::class, query: ['zone' => $zone])),
        );
    }

    #[Test]
    public function showsTheProblemsAndSavesNothing(): void
    {
        $zone = $this->addZone('Home', ['AU']);
        $this->addZone('Pacific', ['NZ']);
        $result = $this->page(
            ZoneHandler::class,
            'POST',
            ['zone' => $zone],
            [
                'name'      => '',
                'countries' => ['AU', 'NZ', 'FR'],
            ],
        );
        $html = $this->drawn($result);

        static::assertSame(
            [
                [true, true, true, true],
                [['name' => 'Home'], ['name' => 'Pacific']],
                [['country_code' => 'AU'], ['country_code' => 'NZ']],
            ],
            [
                [
                    str_contains($html, '<p class="form__error" id="zone-name-error">Name the zone.</p>'),
                    str_contains($html, '<p class="form__error">New Zealand is in Pacific already.</p>'),
                    str_contains($html, 'name="countries[]" value="FR" checked>'),
                    str_contains($html, 'name="countries[]" value="NZ" checked>'),
                ],
                $this->rows('shipping_zone', ['name'], 'shipping_zone_id'),
                $this->rows('shipping_zone_country', ['country_code'], 'country_code'),
            ],
        );
    }

    #[Test]
    public function startsANewZone(): void
    {
        $this->addZone('Pacific', ['NZ']);
        $result = $this->page(ZoneHandler::class);
        $html   = $this->drawn($result);

        static::assertSame(
            ['New zone', true, true, true, false],
            [
                $result->template?->title,
                str_contains($html, '<h1 class="pageheader__title">Add Zone</h1>'),
                str_contains($html, 'action="/admin/extension/commerce/zone"'),
                str_contains($html, 'Save the zone, then give its classes rates in Classes and rates.'),
                str_contains($html, 'zone-delete'),
            ],
        );
    }

    #[Test]
    public function startsTheFirstZoneAtTheTop(): void
    {
        $this->page(ZoneHandler::class, 'POST', body: ['name' => 'Home']);

        static::assertSame([['sequence' => 0]], $this->rows('shipping_zone', ['sequence'], 'shipping_zone_id'));
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
