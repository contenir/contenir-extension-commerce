<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Api\Handler\ParentPage;
use Contenir\Extension\Api\Handler\ResultKind;
use Contenir\Extension\Commerce\Admin\OrderHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_contains;
use function strpos;

/**
 * One order's screen, to Contenir's record-screen standards.
 */
#[Group('integration')]
#[Group('handler')]
final class OrderHandlerTest extends TestCase
{
    use CommerceHostTrait;

    /**
     * @return array<string, array{string, list<string>, list<string>}>
     */
    public static function actionsProvider(): array
    {
        return [
            'paid'            => [
                'paid',
                [
                    'commandfor="order-dispatch" command="show-modal" class="btn btn--primary"',
                    'form="order-processing" class="dropdown__item" role="menuitem"',
                    'commandfor="order-refund" command="show-modal" class="dropdown__item" role="menuitem"',
                    'commandfor="order-cancel" command="show-modal" class="dropdown__item dropdown__item--destructive"',
                    '<div class="dropdown__divider" role="separator"></div>',
                    '<dialog class="sheet sheet--right" id="order-dispatch"',
                    '<form id="order-processing" method="post"',
                    'Cancel and refund…',
                ],
                ['form="order-deliver"'],
            ],
            'dispatched'      => [
                'dispatched',
                [
                    'type="submit" form="order-deliver" class="btn btn--primary"',
                    'commandfor="order-refund" command="show-modal" class="btn btn--outline"',
                    '<form id="order-deliver" method="post"',
                ],
                ['id="order-actions"', 'id="order-dispatch"', 'id="order-cancel"'],
            ],
            'awaiting pickup' => [
                'awaiting_pickup',
                [
                    'form="order-collect" class="btn btn--primary"',
                    'Cancel order…',
                    'The order is cancelled, without a refund.',
                ],
                ['Cancel and refund'],
            ],
            'cancelled'       => [
                'cancelled',
                [],
                ['btn--primary', 'id="order-actions"', '<dialog', '<form id="order-'],
            ],
        ];
    }

    /**
     * @return array<string, array{array<string, scalar|null>, bool}>
     */
    public static function discountProvider(): array
    {
        return [
            'a voucher'   => [['total' => 10_500, 'discount' => 1_500, 'voucher_code' => 'SUMMER15'], true],
            'no discount' => [['voucher_code' => 'SUMMER15'], false],
        ];
    }

    /**
     * @return array<string, array{array<string, scalar>}>
     */
    public static function missingProvider(): array
    {
        return [
            'no order named' => [[]],
            'no such order'  => [['order' => 99]],
        ];
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function newsletterProvider(): array
    {
        return [
            'opted in'     => [1, 'Yes'],
            'not opted in' => [0, 'No'],
        ];
    }

    #[Test]
    public function asksHowMuchToRefundOfWhatIsLeft(): void
    {
        $id   = $this->addOrder(['refunded_amount' => 2_000]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, 'Paid $120.00, $20.00 already refunded. Up to $100.00 can be refunded.'),
                str_contains($html, 'name="amount" value="$100.00"'),
                str_contains($html, 'The order is cancelled and $100.00 refunded. This can’t be undone.'),
            ],
        );
    }

    #[Test]
    public function asksWhereADispatchGoes(): void
    {
        $id = $this->addOrder([
            'delivery_name'      => 'Alex Buyer',
            'delivery_address_1' => '1 Street',
            'delivery_suburb'    => 'Town',
            'delivery_country'   => 'NZ',
        ]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, '<p class="sheet__description">ORD-2027-0001 to Alex Buyer, New Zealand.</p>'),
                str_contains($html, '<option>Australia Post</option>'),
                str_contains($html, 'name="tracking" placeholder="Optional"'),
            ],
        );
    }

    #[Test]
    public function asksWhereADispatchGoesWithoutAnAddress(): void
    {
        $id = $this->addOrder(['customer_name' => null]);

        static::assertStringContainsString(
            '<p class="sheet__description">ORD-2027-0001 to the buyer.</p>',
            $this->drawn($this->page(OrderHandler::class, query: ['order' => $id])),
        );
    }

    #[Test]
    public function callsFreeShippingFreeAndLeavesItOutOfAnOrderNotShipped(): void
    {
        $shipped = $this->addOrder([
            'delivery_country'   => 'AU',
            'delivery_name'      => 'Alex Buyer',
            'delivery_address_1' => '1 Street',
            'delivery_suburb'    => 'Exampleton',
            'gst_amount'         => 1_091,
        ]);
        $unsent   = $this->addOrder(['order_ref' => 'ORD-2027-0002']);
        $withShip = $this->drawn($this->page(OrderHandler::class, query: ['order' => $shipped]));
        $without  = $this->drawn($this->page(OrderHandler::class, query: ['order' => $unsent]));

        static::assertSame(
            [true, true, false, false],
            [
                str_contains(
                    $withShip,
                    'Shipping</td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular">Free</td>',
                ),
                str_contains($withShip, 'includes GST of $10.91'),
                str_contains($without, 'Shipping'),
                str_contains($without, 'Net paid'),
            ],
        );
    }

    #[Test]
    public function drawsPaymentThenTheTimelineNewestFirst(): void
    {
        $id = $this->addOrder(['refunded_amount' => 2_000]);
        $this->addEmail($id, 'Your order', '2027-02-02 21:41:00');
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            [true, true, true, true, true],
            [
                str_contains(
                    $html,
                    '<dt class="datalist__label">Paid</dt><dd class="datalist__value"><time datetime="2027-02-02T21:40:00+00:00">2 Feb 2027 9:40pm</time></dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Payment reference</dt><dd class="datalist__value">pi_test</dd>',
                ),
                str_contains($html, '<dt class="datalist__label">Refunded</dt><dd class="datalist__value">$20.00</dd>'),
                str_contains(
                    $html,
                    '<span class="timeline__marker timeline__marker--info"><svg class="icon" data-icon="mail" aria-hidden="true"></svg></span>',
                ),
                strpos($html, needle: 'timeline__title">Your order<') < strpos($html, needle: 'timeline__title">Paid<')
                    && strpos($html, needle: 'timeline__title">Paid<') < strpos(
                        $html,
                        needle: 'timeline__title">Order placed<',
                    ),
            ],
        );
    }

    #[Test]
    public function drawsTheBillingAddressTheBuyerGave(): void
    {
        $id = $this->addOrder([
            'delivery_name'      => 'Alex Buyer',
            'delivery_address_1' => '1 Sample Street',
            'delivery_suburb'    => 'Exampleton',
            'delivery_country'   => 'AU',
            'billing_name'       => 'Accounts',
            'billing_address_1'  => '2 Example Road',
            'billing_address_2'  => 'Level 3',
            'billing_suburb'     => 'Wellington',
            'billing_postcode'   => '6011',
            'billing_country'    => 'NZ',
        ]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertStringContainsString(
            '<dt class="datalist__label">Invoice to</dt><dd class="datalist__value">Accounts<br>2 Example Road<br>Level 3<br>Wellington 6011<br>New Zealand</dd>',
            $html,
        );
    }

    #[Test]
    public function drawsTheBuyerDeliveryAndBillingCards(): void
    {
        $this->addZone('Rest of world', ['US']);
        $id = $this->addOrder([
            'customer_phone'     => '+1 555 0100',
            'delivery_name'      => 'Alex Buyer',
            'delivery_address_1' => '200 Example Avenue',
            'delivery_suburb'    => 'Brooklyn',
            'delivery_state'     => 'NY',
            'delivery_postcode'  => '11201',
            'delivery_country'   => 'US',
            'dispatched_at'      => '2027-02-03 10:00:00',
            'status'             => 'dispatched',
            'carrier'            => 'DHL',
            'tracking_number'    => 'JD0001',
        ]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            [true, true, true, true, true, true],
            [
                str_contains($html, '<div class="grid grid--3 grid--gap-md">'),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Email</dt><dd class="datalist__value"><a href="mailto:buyer@example.com">buyer@example.com</a></dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Address</dt><dd class="datalist__value">Alex Buyer<br>200 Example Avenue<br>Brooklyn NY 11201<br>United States</dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Ship to</dt><dd class="datalist__value">Rest of world</dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Tracking</dt><dd class="datalist__value">DHL · JD0001</dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Invoice to</dt><dd class="datalist__value"><span class="text--muted">Same as delivery</span></dd>',
                ),
            ],
        );
    }

    #[Test]
    public function drawsTheItemsWithTheirTotals(): void
    {
        $this->addZone('Rest of world', ['US']);
        $id = $this->addOrder(
            [
                'delivery_country'   => 'US',
                'delivery_name'      => 'Alex Buyer',
                'delivery_address_1' => '1 Avenue',
                'delivery_suburb'    => 'Brooklyn',
                'total'              => 18_500,
                'shipping_charge'    => 1_500,
                'refunded_amount'    => 2_000,
            ],
            [
                ['title' => 'Harbour at dawn', 'variant_label' => '40 × 50 cm', 'unit_price' => 5_000, 'quantity' => 2],
                ['title' => 'Street corner', 'unit_price' => 7_000],
            ],
        );
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            [true, true, true, true, true, true, true],
            [
                str_contains(
                    $html,
                    '<td class="table__cell"><strong>Harbour at dawn</strong><br><span class="text--muted">40 × 50 cm</span></td>'
                        . "\n"
                        . '                                            <td class="table__cell">2</td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular">$100.00</td>',
                ),
                str_contains($html, '<td class="table__cell"><strong>Street corner</strong></td>'),
                str_contains(
                    $html,
                    'Items</td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular">$170.00</td>',
                ),
                str_contains(
                    $html,
                    'Shipping · Rest of world</td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular">$15.00</td>',
                ),
                str_contains(
                    $html,
                    '<strong>Total</strong> <span class="text--muted">GST-free export</span></td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular"><strong>$185.00</strong></td>',
                ),
                str_contains(
                    $html,
                    'Refunded</td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular">−$20.00</td>',
                ),
                str_contains(
                    $html,
                    '<strong>Net paid</strong></td>'
                        . "\n"
                        . '                                            <td class="table__cell text--right text--tabular"><strong>$165.00</strong></td>',
                ),
            ],
        );
    }

    #[Test]
    public function drawsTheStatusBesideTheReferenceAndBackToThePill(): void
    {
        $id   = $this->addOrder(['status' => 'processing']);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id, 'group' => 'all']));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, '<div class="pageheader pageheader--row pageheader--sticky">'),
                str_contains(
                    $html,
                    '<h1 class="pageheader__title">ORD-2027-0001</h1>'
                        . "\n"
                        . '                            <span class="badge badge--warning-muted">Processing</span>',
                ),
                str_contains($html, '<a class="btn btn--ghost" href="/admin/extension/commerce/orders?group=all">'),
            ],
        );
    }

    /**
     * @param array<string, scalar|null> $order
     */
    #[Test]
    #[DataProvider('discountProvider')]
    public function drawsTheVoucherDiscountBetweenTheItemsAndTheTotal(array $order, bool $drawn): void
    {
        $id   = $this->addOrder($order, [['title' => 'Harbour at dawn', 'unit_price' => 12_000]]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            $drawn,
            str_contains(
                $html,
                '<td class="table__cell text--muted" colspan="2">Discount · SUMMER15</td>'
                    . "\n"
                    . '                                            <td class="table__cell text--right text--tabular">−$15.00</td>',
            ),
        );
    }

    #[Test]
    public function drawsWhatTheBuyerWrote(): void
    {
        $id   = $this->addOrder(['customer_notes' => "Please pack flat.\nThank you"]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertStringContainsString(
            '<dt class="datalist__label">Note</dt>'
                . "\n"
                . '                                        <dd class="datalist__value">Please pack flat.<br />'
                . "\n"
                . 'Thank you</dd>',
            $html,
        );
    }

    #[Test]
    public function keepsAPendingOrderFromStaff(): void
    {
        $id = $this->addOrder(['status' => 'pending']);

        static::assertSame(ResultKind::Redirect, $this->page(OrderHandler::class, query: ['order' => $id])->kind);
    }

    /**
     * @param list<string> $present
     * @param list<string> $absent
     */
    #[Test]
    #[DataProvider('actionsProvider')]
    public function offersTheStepsTheStatusAllows(string $status, array $present, array $absent): void
    {
        $id   = $this->addOrder(['status' => $status]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(...self::holds($html, $present, $absent));
    }

    #[Test]
    public function postsEveryStepWithTheTokenToTheActionHandler(): void
    {
        $id   = $this->addOrder();
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));
        $url  = "/admin/extension/commerce/order-action?order={$id}&amp;group=active";

        static::assertSame(
            [true, true, true],
            [
                str_contains(
                    $html,
                    "<form id=\"order-processing\" method=\"post\" action=\"{$url}\" hidden><input type=\"hidden\" name=\"token\" value=\"in-memory\"><input type=\"hidden\" name=\"action\" value=\"processing\"></form>",
                ),
                str_contains($html, "id=\"order-refund-form\" method=\"post\" action=\"{$url}\">"),
                str_contains($html, '<input type="hidden" name="action" value="dispatch">'),
            ],
        );
    }

    #[Test]
    public function readsEmptyValuesAsNotSet(): void
    {
        $id   = $this->addOrder(['customer_email' => null, 'stripe_payment_intent_id' => null, 'paid_at' => null]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertSame(
            [true, true, true, true, true],
            [
                str_contains(
                    $html,
                    '<dt class="datalist__label">Email</dt><dd class="datalist__value"><span class="text--muted">Not set</span></dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Phone</dt><dd class="datalist__value"><span class="text--muted">Not set</span></dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Address</dt><dd class="datalist__value"><span class="text--muted">Not set</span></dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Paid</dt><dd class="datalist__value"><span class="text--muted">Not set</span></dd>',
                ),
                str_contains(
                    $html,
                    '<dt class="datalist__label">Payment reference</dt><dd class="datalist__value"><span class="text--muted">Not set</span></dd>',
                ),
            ],
        );
    }

    #[Test]
    public function saysNothingHasBeenRefundedYet(): void
    {
        $id = $this->addOrder();

        static::assertStringContainsString(
            '<dt class="datalist__label">Refunded</dt><dd class="datalist__value"><span class="text--muted">None</span></dd>',
            $this->drawn($this->page(OrderHandler::class, query: ['order' => $id])),
        );
    }

    #[Test]
    #[DataProvider('newsletterProvider')]
    public function saysWhetherTheBuyerAskedForTheNewsletter(int $optIn, string $answer): void
    {
        $id   = $this->addOrder(['newsletter_opt_in' => $optIn]);
        $html = $this->drawn($this->page(OrderHandler::class, query: ['order' => $id]));

        static::assertStringContainsString(
            '<dt class="datalist__label">Newsletter</dt>'
                . "\n"
                . "                                        <dd class=\"datalist__value\">{$answer}</dd>",
            $html,
        );
    }

    #[Test]
    #[DataProvider('missingProvider')]
    public function sendsAnOrderThatIsNotThereBackToTheList(array $query): void
    {
        $result = $this->page(OrderHandler::class, query: $query + ['group' => 'closed']);

        static::assertSame(
            [
                ResultKind::Redirect,
                '/admin/extension/commerce/orders?group=closed',
                [['level' => 'warning', 'text' => 'That order isn’t there.']],
            ],
            [$result->kind, $result->url, $result->messages],
        );
    }

    #[Test]
    public function titlesTheScreenWithTheReferenceUnderOrders(): void
    {
        $id       = $this->addOrder();
        $template = $this->page(OrderHandler::class, query: ['order' => $id, 'group' => 'completed'])->template;

        static::assertEquals(
            ['orders/order', 'ORD-2027-0001', new ParentPage('Orders', 'orders', ['group' => 'completed'])],
            [$template?->name, $template?->title, $template?->parent],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
