<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Commerce\Money\Money;
use Contenir\Commerce\Order\OrderStatus;
use Contenir\Extension\Commerce\Order\Destination;
use Contenir\Extension\Commerce\Order\OrderAction;
use Contenir\Extension\Commerce\Order\OrderView;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\OrderFactory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class OrderViewTest extends TestCase
{
    /**
     * @return array<string, array{?string, ?string, string}>
     */
    public static function detailProvider(): array
    {
        return [
            'label and description' => ['40 × 50 cm', 'Signed', '40 × 50 cm · Signed'],
            'label alone'           => ['40 × 50 cm', null, '40 × 50 cm'],
            'description alone'     => [null, 'Signed', 'Signed'],
            'neither'               => [null, '', ''],
        ];
    }

    /**
     * @return array<string, array{int, ?string, string}>
     */
    public static function discountProvider(): array
    {
        return [
            'a voucher'                => [1_500, 'SUMMER15', 'Discount · SUMMER15'],
            'a discount with no code'  => [1_500, null, 'Discount'],
            'a discount, code emptied' => [1, '', 'Discount'],
            'no discount'              => [0, null, ''],
            'a code that took nothing' => [0, 'SUMMER15', ''],
        ];
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function taxProvider(): array
    {
        return [
            'tax included'          => ['AU', 1_091, 'includes GST of $10.91'],
            'tax included overseas' => ['NZ', 1_091, 'includes GST of $10.91'],
            'a tax-free export'     => ['NZ', 0, 'GST-free export'],
            'no tax at home'        => ['AU', 0, 'no GST'],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function trackingProvider(): array
    {
        $at = new DateTimeImmutable('2027-02-02 10:00');

        return [
            'not dispatched'     => [[], ''],
            'carrier and number' => [
                ['dispatchedAt' => $at, 'carrier' => 'DHL', 'trackingNumber' => '1234'],
                'DHL · 1234',
            ],
            'carrier alone'      => [['dispatchedAt' => $at, 'carrier' => 'DHL'], 'DHL'],
            'number alone'       => [['dispatchedAt' => $at, 'trackingNumber' => '1234'], '1234'],
            'neither given'      => [['dispatchedAt' => $at, 'carrier' => ''], 'Not given'],
        ];
    }

    #[Test]
    public function addsUpTheItemsAndWhatIsLeftAfterRefunds(): void
    {
        $view = OrderView::of(
            OrderFactory::order(['total' => 13_500, 'refundedAmount' => 2_500]),
            [OrderFactory::line('Harbour at dawn', 4_000, 2), OrderFactory::line('Street corner', 3_000)],
            [],
            null,
        );

        static::assertEquals([Money::fromCents(11_000), Money::fromCents(11_000)], [$view->items, $view->left]);
    }

    #[Test]
    #[DataProvider('detailProvider')]
    public function describesALineUnderItsTitle(?string $label, ?string $description, string $detail): void
    {
        static::assertSame(
            $detail,
            OrderView::detail(OrderFactory::line('Harbour at dawn', variantLabel: $label, description: $description)),
        );
    }

    #[Test]
    public function gathersTheScreen(): void
    {
        $order = OrderFactory::shipped('US', [
            'status'          => OrderStatus::Processing,
            'created'         => new DateTimeImmutable('2027-02-01 09:00'),
            'billingName'     => 'Accounts',
            'billingAddress1' => '2 Example Road',
            'billingSuburb'   => 'Carlton',
            'billingCountry'  => 'AU',
        ]);
        $lines = [OrderFactory::line('Harbour at dawn')];
        $view  = OrderView::of($order, $lines, [], 'Rest of world', new Destination());

        static::assertSame(
            [
                $order,
                'warning-muted',
                ['Alex Buyer', '1 Sample Street', 'Exampleton VIC 3000', 'United States'],
                ['Accounts', '2 Example Road', 'Carlton'],
                'Rest of world',
                $lines,
                ['Order placed'],
                OrderAction::Dispatch,
            ],
            [
                $view->order,
                $view->tone,
                $view->address,
                $view->billing,
                $view->zone,
                $view->lines,
                [$view->timeline[0]->title],
                $view->actions->primary,
            ],
        );
    }

    #[Test]
    #[DataProvider('discountProvider')]
    public function namesTheDiscountWithItsVoucher(int $discount, ?string $code, string $label): void
    {
        static::assertSame(
            $label,
            OrderView::discount(OrderFactory::order(['discount' => $discount, 'voucherCode' => $code])),
        );
    }

    #[Test]
    public function saysAnOrderNotShippedHasNoTaxWhenItHasNone(): void
    {
        static::assertSame('no GST', OrderView::of(OrderFactory::order(), [], [], null)->taxNote);
    }

    /**
     * @param array<string, mixed> $properties
     */
    #[Test]
    #[DataProvider('trackingProvider')]
    public function saysHowItWasDispatched(array $properties, string $tracking): void
    {
        static::assertSame($tracking, OrderView::of(OrderFactory::order($properties), [], [], null)->tracking);
    }

    #[Test]
    #[DataProvider('taxProvider')]
    public function saysWhatTaxTheTotalIncludes(string $country, int $tax, string $note): void
    {
        $order = OrderFactory::shipped($country, ['gstAmount' => $tax]);

        static::assertSame($note, OrderView::of($order, [], [], null)->taxNote);
    }
}
