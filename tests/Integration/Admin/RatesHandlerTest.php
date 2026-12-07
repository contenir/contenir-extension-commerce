<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\RatesHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_contains;

/**
 * Shipping › Classes and rates: the grid of classes and zones, and saving it
 * whole.
 */
#[Group('integration')]
#[Group('handler')]
final class RatesHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    private int $home;

    private int $away;

    #[Test]
    public function answersWithTheGridTitledClassesAndRates(): void
    {
        $template = $this->page(RatesHandler::class)->template;

        static::assertSame(['shipping/rates', 'Classes and rates'], [$template?->name, $template?->title]);
    }

    #[Test]
    public function asksForZonesWhenThereAreNone(): void
    {
        $this->database->query('DELETE FROM shipping_zone', []);

        static::assertStringContainsString(
            'There are no zones yet.',
            $this->drawn($this->page(RatesHandler::class)),
        );
    }

    #[Test]
    public function drawsARowForEachClassAndTwoColumnsForEachZone(): void
    {
        $book = $this->addClass('Book', 1_250);
        $this->addRate($book, $this->home, 2_475, 820);
        $html = $this->drawn($this->page(RatesHandler::class));

        static::assertSame(...self::holds(
            $html,
            [
                '<table class="table table--editable table--compact rate-grid" data-table-paste>',
                '<th class="table__head" scope="col">Home <span class="rate-grid__unit text--muted">first</span></th>',
                '<th class="table__head" scope="col">Away <span class="rate-grid__unit text--muted">each extra</span></th>',
                "name=\"class[{$book}][name]\" value=\"Book\"",
                "name=\"class[{$book}][weight]\" value=\"1.25\"",
                "name=\"class[{$book}][first][{$this->home}]\" value=\"24.75\" placeholder=\"No rate\" aria-label=\"Home, first item\"",
                "name=\"class[{$book}][extra][{$this->home}]\" value=\"8.20\"",
                "name=\"class[{$book}][first][{$this->away}]\" value=\"\" placeholder=\"No rate\"",
                '<tr class="table__row table__row--new"><td class="table__cell"><input type="text" class="table__control table__control--wide" name="new[name][]" value="" placeholder="New class"',
                "name=\"new[first][{$this->away}][]\"",
                '<template id="rate-row"><tr class="table__row table__row--new">',
                'aria-controls="rate-rows" data-rate-grid-add="rate-row"',
            ],
            ['Nothing was saved', 'There are no zones yet', 'aria-invalid'],
        ));
    }

    #[Test]
    public function keepsWhenAClassAndARateWereCreated(): void
    {
        $book = $this->insert('shipping_class', ['name' => 'Book', 'created' => '2026-01-01 09:00:00']);
        $this->insert('shipping_rate', [
            'shipping_class_id' => $book,
            'shipping_zone_id'  => $this->home,
            'first_item'        => 100,
            'created'           => '2026-01-01 09:00:00',
        ]);
        $posted = [
            'class' => [$book => ['name' => 'Book', 'first' => [$this->home => '2'], 'extra' => [$this->home => '1']]],
        ];

        $this->page(RatesHandler::class, 'POST', [], $posted);

        static::assertSame(
            [
                [['created' => '2026-01-01 09:00:00', 'updated' => '2027-02-04 10:00:00']],
                [['created' => '2026-01-01 09:00:00', 'first_item' => 200]],
            ],
            [
                $this->rows('shipping_class', ['created', 'updated'], 'shipping_class_id'),
                $this->rows('shipping_rate', ['created', 'first_item'], 'shipping_rate_id'),
            ],
        );
    }

    #[Test]
    public function offersToDeleteEachSavedClass(): void
    {
        $book = $this->addClass('Book');
        $html = $this->drawn($this->page(RatesHandler::class));

        static::assertSame(...self::holds(
            $html,
            [
                "commandfor=\"class-delete-{$book}\" command=\"show-modal\" aria-label=\"Delete Book\"",
                "<h2 class=\"alertdialog__title\" id=\"class-delete-{$book}-title\">Delete Book?</h2>",
                "action=\"/admin/extension/commerce/class-delete?class={$book}\"",
                '<td class="table__cell table__actions"></td></tr>',
            ],
            [],
        ));
    }

    #[Test]
    public function readsAPostWithoutABodyAsNoChange(): void
    {
        $this->addClass('Book');
        $result = (new RatesHandler())->handle(
            new ServerRequest('POST', '/admin/extension/commerce/rates'),
            $this->context(),
        );

        static::assertSame(
            ['/admin/extension/commerce/rates', [['name' => 'Book']]],
            [$result->url, $this->rows('shipping_class', ['name'], 'shipping_class_id')],
        );
    }

    #[Test]
    public function savesTheWholeGrid(): void
    {
        $book   = $this->addClass('Book', 1_000, 1);
        $poster = $this->addClass('Poster', null, 2);
        $this->addRate($book, $this->home, 1_000, 500);
        $this->addRate($book, $this->away, 2_000, 1_000);
        $posted = [
            'class' => [
                $book   => [
                    'name'   => 'Large book',
                    'weight' => '1.5',
                    'first'  => [$this->home => '12', $this->away => ''],
                    'extra'  => [$this->home => '6', $this->away => ''],
                ],
                $poster => [
                    'name'   => 'Poster',
                    'weight' => '',
                    'first'  => [$this->home => '0', $this->away => '30'],
                    'extra'  => [$this->home => '0', $this->away => '10.50'],
                ],
            ],
            'new'   => [
                'name'   => ['Calendar', ''],
                'weight' => ['0.4', ''],
                'first'  => [$this->home => ['8', ''], $this->away => ['', '']],
                'extra'  => [$this->home => ['0', ''], $this->away => ['', '']],
            ],
        ];

        $result = $this->page(RatesHandler::class, 'POST', [], $posted);

        static::assertSame(
            [
                '/admin/extension/commerce/rates',
                [['level' => 'success', 'text' => 'Classes and rates saved.']],
                [
                    ['shipping_class_id' => $book, 'name' => 'Large book', 'weight' => 1_500, 'sequence' => 1],
                    ['shipping_class_id' => $poster, 'name' => 'Poster', 'weight' => null, 'sequence' => 2],
                    ['shipping_class_id' => $poster + 1, 'name' => 'Calendar', 'weight' => 400, 'sequence' => 3],
                ],
                [
                    [
                        'shipping_class_id' => $book,
                        'shipping_zone_id'  => $this->home,
                        'first_item'        => 1_200,
                        'each_additional'   => 600,
                    ],
                    [
                        'shipping_class_id' => $poster,
                        'shipping_zone_id'  => $this->home,
                        'first_item'        => 0,
                        'each_additional'   => 0,
                    ],
                    [
                        'shipping_class_id' => $poster,
                        'shipping_zone_id'  => $this->away,
                        'first_item'        => 3_000,
                        'each_additional'   => 1_050,
                    ],
                    [
                        'shipping_class_id' => $poster + 1,
                        'shipping_zone_id'  => $this->home,
                        'first_item'        => 800,
                        'each_additional'   => 0,
                    ],
                ],
            ],
            [
                $result->url,
                $result->messages,
                $this->rows('shipping_class', ['shipping_class_id', 'name', 'weight', 'sequence'], 'shipping_class_id'),
                $this->rows(
                    'shipping_rate',
                    ['shipping_class_id', 'shipping_zone_id', 'first_item', 'each_additional'],
                    'shipping_class_id, shipping_zone_id',
                ),
            ],
        );
    }

    #[Test]
    public function showsTheProblemsAndSavesNothing(): void
    {
        $book = $this->addClass('Book', 1_000);
        $this->addRate($book, $this->home, 1_000, 500);
        $posted = [
            'class' => [
                $book => [
                    'name'  => 'Large book',
                    'first' => [$this->home => '12', $this->away => '5'],
                    'extra' => [$this->home => '6', $this->away => ''],
                ],
            ],
            'new'   => ['name' => [''], 'weight' => ['heavy']],
        ];

        $result = $this->page(RatesHandler::class, 'POST', [], $posted);
        $html   = $this->drawn($result);

        static::assertSame(
            [
                [true, true, true, true, true, true],
                [['name' => 'Book', 'weight' => 1_000]],
                [['first_item' => 1_000]],
            ],
            [
                [
                    str_contains($html, '<h2 class="alert__title">Nothing was saved</h2>'),
                    str_contains($html, '<li>Large book, Away: Enter both prices, or neither for no rate.</li>'),
                    str_contains($html, '<li>New class: Name the class.</li>'),
                    str_contains($html, '<li>New class: Enter the weight in kilograms, such as 2.25.</li>'),
                    str_contains(
                        $html,
                        "name=\"class[{$book}][first][{$this->away}]\" value=\"5\" placeholder=\"No rate\" aria-label=\"Away, first item\" aria-invalid=\"true\" title=\"Enter both prices, or neither for no rate.\"",
                    ),
                    str_contains(
                        $html,
                        'name="new[weight][]" value="heavy" aria-label="Weight in kilograms" aria-invalid="true"',
                    ),
                ],
                $this->rows('shipping_class', ['name', 'weight'], 'shipping_class_id'),
                $this->rows('shipping_rate', ['first_item'], 'shipping_rate_id'),
            ],
        );
    }

    #[Test]
    public function stampsWhatItSaves(): void
    {
        $posted = [
            'new' => ['name' => ['Book'], 'first' => [$this->home => ['1']], 'extra' => [$this->home => ['1']]],
        ];

        $this->page(RatesHandler::class, 'POST', [], $posted);

        static::assertSame(
            [
                [['created' => '2027-02-04 10:00:00', 'updated' => '2027-02-04 10:00:00', 'sequence' => 0]],
                [['created' => '2027-02-04 10:00:00', 'updated' => '2027-02-04 10:00:00']],
            ],
            [
                $this->rows('shipping_class', ['created', 'updated', 'sequence'], 'shipping_class_id'),
                $this->rows('shipping_rate', ['created', 'updated'], 'shipping_rate_id'),
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
        $this->home = $this->addZone('Home', ['AU']);
        $this->away = $this->addZone('Away', ['NZ']);
    }
}
