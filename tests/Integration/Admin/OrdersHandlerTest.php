<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\OrdersHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function sprintf;
use function str_contains;
use function strpos;

/**
 * The Orders list: the pills and their counts, the group's orders newest
 * first, the search, the rows and the pages.
 */
#[Group('integration')]
#[Group('handler')]
final class OrdersHandlerTest extends TestCase
{
    use CommerceHostTrait;

    /**
     * @return array<string, array{array<string, string>, list<string>, list<string>}>
     */
    public static function groupProvider(): array
    {
        $every = [
            'ORD-PAID',
            'ORD-PROCESSING',
            'ORD-PICKUP',
            'ORD-DISPATCHED',
            'ORD-DELIVERED',
            'ORD-COLLECTED',
            'ORD-REFUNDED',
            'ORD-CANCELLED',
        ];

        return [
            'active, by default'   => [
                [],
                ['ORD-PAID', 'ORD-PROCESSING', 'ORD-PICKUP'],
                ['ORD-DISPATCHED', 'ORD-REFUNDED', 'ORD-PENDING'],
            ],
            'completed'            => [
                ['group' => 'completed'],
                ['ORD-DISPATCHED', 'ORD-DELIVERED', 'ORD-COLLECTED'],
                ['ORD-PAID', 'ORD-REFUNDED', 'ORD-PENDING'],
            ],
            'refunded & cancelled' => [
                ['group' => 'closed'],
                ['ORD-REFUNDED', 'ORD-CANCELLED'],
                ['ORD-PAID', 'ORD-DELIVERED', 'ORD-PENDING'],
            ],
            'all but pending'      => [['group' => 'all'], $every, ['ORD-PENDING']],
            'an unknown group'     => [['group' => 'pending'], ['ORD-PAID'], ['ORD-PENDING']],
        ];
    }

    /**
     * @return array<string, array{string, list<string>, list<string>}>
     */
    public static function searchProvider(): array
    {
        return [
            'a reference' => ['0002', ['ORD-2027-0002'], ['ORD-2027-0001', 'ORD-2027-0003']],
            'a name'      => ['sam', ['ORD-2027-0003'], ['ORD-2027-0001', 'ORD-2027-0002']],
            'an email'    => ['@example.net', ['ORD-2027-0001', 'ORD-2027-0002'], ['ORD-2027-0003']],
        ];
    }

    /**
     * The orders' references as the list links them.
     *
     * @param list<string> $refs
     *
     * @return list<string>
     */
    private static function links(array $refs): array
    {
        return array_map(static fn(string $ref): string => ">{$ref}</a>", $refs);
    }

    private static function pill(string $label, int $count): string
    {
        return sprintf('<span>%s</span><span class="badge badge--secondary badge--sm">%d</span>', $label, $count);
    }

    #[Test]
    public function answersWithTheOrdersTemplateTitledOrders(): void
    {
        $template = $this->page(OrdersHandler::class)->template;

        static::assertSame(['orders/index', 'Orders'], [$template?->name, $template?->title]);
    }

    #[Test]
    public function countsEachPillLeavingPendingOrdersOut(): void
    {
        $this->everyStatus();
        $html = $this->drawn($this->page(OrdersHandler::class));

        static::assertSame(
            [true, true, true, true, true],
            [
                str_contains($html, 'aria-current="page"><span>Active</span>'),
                str_contains($html, self::pill('Active', 3)),
                str_contains($html, self::pill('Completed', 3)),
                str_contains($html, self::pill('Refunded &amp; cancelled', 2)),
                str_contains($html, self::pill('All', 8)),
            ],
        );
    }

    #[Test]
    public function countsWhatTheSearchFindsAndKeepsItInThePills(): void
    {
        $this->addOrder(['customer_name' => 'Sam Buyer']);
        $this->addOrder(['customer_name' => 'Sam Buyer', 'status' => 'delivered']);
        $this->addOrder(['customer_name' => 'Jo Buyer']);
        $html = $this->drawn($this->page(OrdersHandler::class, query: ['q' => 'Sam']));

        static::assertSame(
            [true, true, true, true],
            [
                str_contains($html, self::pill('Active', 1)),
                str_contains($html, self::pill('All', 2)),
                str_contains($html, 'href="/admin/extension/commerce/orders?group=completed&amp;q=Sam"'),
                str_contains($html, 'name="q" value="Sam"'),
            ],
        );
    }

    #[Test]
    public function drawsARowWithUpToThreeItemsAndWhereItGoes(): void
    {
        $id = $this->addOrder(
            [
                'delivery_name'      => 'Alex Buyer',
                'delivery_address_1' => '1 Sample Street',
                'delivery_suburb'    => 'Exampleton',
                'delivery_state'     => 'NY',
                'delivery_postcode'  => '10001',
                'delivery_country'   => 'US',
            ],
            [
                ['title' => 'Harbour at dawn', 'quantity' => 2],
                ['title' => 'Street corner'],
                ['title' => 'Beach at noon'],
                ['title' => 'City lights'],
                ['title' => 'Night market'],
            ],
        );
        $html = $this->drawn($this->page(OrdersHandler::class));

        static::assertStringContainsString(
            "<td class=\"table__cell\"><a class=\"text--medium\" href=\"/admin/extension/commerce/order?order={$id}&amp;group=active\">ORD-2027-0001</a></td>"
                . "\n"
                . '                                        <td class="table__cell">Alex Buyer<br><span class="text--muted">buyer@example.com</span></td>'
                . "\n"
                . '                                        <td class="table__cell">Harbour at dawn × 2<br>Street corner<br>Beach at noon<br><span class="text--muted">and 2 more</span></td>'
                . "\n"
                . '                                        <td class="table__cell">Exampleton NY 10001, United States</td>'
                . "\n"
                . '                                        <td class="table__cell text--muted"><time datetime="2027-02-02T21:39:00+00:00">2 Feb 2027</time></td>'
                . "\n"
                . '                                        <td class="table__cell"><span class="badge badge--info-muted">Paid</span></td>'
                . "\n"
                . '                                        <td class="table__cell text--right text--tabular">$120.00</td>',
            $html,
        );
    }

    #[Test]
    public function drawsEachRowWithItsOwnItems(): void
    {
        $this->addOrder(['order_ref' => 'ORD-2027-0001'], [['title' => 'Harbour at dawn']]);
        $this->addOrder(['order_ref' => 'ORD-2027-0002'], [['title' => 'Street corner']]);
        $html = $this->drawn($this->page(OrdersHandler::class));

        static::assertSame(
            [true, true],
            [
                str_contains($html, '<td class="table__cell">Harbour at dawn</td>'),
                str_contains($html, '<td class="table__cell">Street corner</td>'),
            ],
        );
    }

    /**
     * @param list<string> $shown
     * @param list<string> $hidden
     */
    #[Test]
    #[DataProvider('searchProvider')]
    public function findsOrdersByReferenceNameOrEmail(string $search, array $shown, array $hidden): void
    {
        $this->addOrder(['order_ref' => 'ORD-2027-0001', 'customer_email' => 'alex@example.net']);
        $this->addOrder(['order_ref' => 'ORD-2027-0002', 'customer_email' => 'jo@example.net']);
        $this->addOrder(['order_ref' => 'ORD-2027-0003', 'customer_name' => 'Sam Buyer']);
        $this->addOrder(['order_ref' => 'ORD-2027-0004', 'status' => 'delivered', 'customer_name' => 'Sam Buyer']);
        $html = $this->drawn($this->page(OrdersHandler::class, query: ['q' => $search]));

        static::assertSame(...self::holds($html, self::links($shown), self::links($hidden)));
    }

    #[Test]
    public function listsTheNewestFirst(): void
    {
        $this->addOrder(['order_ref' => 'ORD-OLDER']);
        $this->addOrder(['order_ref' => 'ORD-NEWER']);
        $html = $this->drawn($this->page(OrdersHandler::class));

        static::assertTrue(strpos($html, needle: '>ORD-NEWER</a>') < strpos($html, needle: '>ORD-OLDER</a>'));
    }

    #[Test]
    public function pagesThroughManyOrders(): void
    {
        for ($n = 1; $n <= 51; $n++) {
            $this->addOrder(['order_ref' => sprintf('ORD-2027-%04d', $n)]);
        }

        $first  = $this->drawn($this->page(OrdersHandler::class));
        $second = $this->drawn($this->page(OrdersHandler::class, query: ['pg' => '2']));

        static::assertSame(
            [true, true, false, true, true, true],
            [
                str_contains($first, 'Showing <strong>1</strong> to <strong>50</strong> of <strong>51</strong>'),
                str_contains($first, '>ORD-2027-0002</a>'),
                str_contains($first, '>ORD-2027-0001</a>'),
                str_contains(
                    $first,
                    'href="/admin/extension/commerce/orders?group=active&amp;pg=2" aria-label="Next page"',
                ),
                str_contains($second, '>ORD-2027-0001</a>'),
                str_contains(
                    $second,
                    'href="/admin/extension/commerce/orders?group=active&amp;pg=1" aria-label="Previous page"',
                ),
            ],
        );
    }

    #[Test]
    public function saysWhenAGroupHasNoOrders(): void
    {
        $html = $this->drawn($this->page(OrdersHandler::class, query: ['group' => 'closed']));

        static::assertSame(
            [true, false],
            [
                str_contains($html, '<h2 class="empty__title">No refunded &amp; cancelled orders</h2>'),
                str_contains($html, 'pagination'),
            ],
        );
    }

    #[Test]
    public function saysWhenAnOrderIsNotShipped(): void
    {
        $this->addOrder();

        static::assertStringContainsString(
            '<span class="text--muted">Not shipped</span>',
            $this->drawn($this->page(OrdersHandler::class)),
        );
    }

    #[Test]
    public function saysWhenTheSearchFindsNothing(): void
    {
        $this->addOrder();

        static::assertStringContainsString(
            'No active order has “nobody” in its reference, name or email.',
            $this->drawn($this->page(OrdersHandler::class, query: ['q' => 'nobody'])),
        );
    }

    /**
     * @param array<string, string> $query
     * @param list<string>          $shown
     * @param list<string>          $hidden
     */
    #[Test]
    #[DataProvider('groupProvider')]
    public function showsTheGroupThePillAsksFor(array $query, array $shown, array $hidden): void
    {
        $this->everyStatus();
        $html = $this->drawn($this->page(OrdersHandler::class, query: $query));

        static::assertSame(...self::holds($html, self::links($shown), self::links($hidden)));
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }

    private function everyStatus(): void
    {
        foreach ([
            'pending'         => 'ORD-PENDING',
            'paid'            => 'ORD-PAID',
            'processing'      => 'ORD-PROCESSING',
            'awaiting_pickup' => 'ORD-PICKUP',
            'dispatched'      => 'ORD-DISPATCHED',
            'delivered'       => 'ORD-DELIVERED',
            'collected'       => 'ORD-COLLECTED',
            'refunded'        => 'ORD-REFUNDED',
            'cancelled'       => 'ORD-CANCELLED',
        ] as $status => $ref) {
            $this->addOrder(['status' => $status, 'order_ref' => $ref]);
        }
    }
}
