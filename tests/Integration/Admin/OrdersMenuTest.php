<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Api\Module\MenuGroup;
use Contenir\Extension\Api\Module\MenuItem;
use Contenir\Extension\Commerce\CommerceExtension;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The Commerce area's section menu, as the host draws it.
 */
#[Group('integration')]
final class OrdersMenuTest extends TestCase
{
    use CommerceHostTrait;

    /**
     * @return array<string, array{string, bool, bool, bool, bool}>
     */
    public static function screenProvider(): array
    {
        return [
            'the list'           => ['/admin/extension/commerce/orders', true, false, false, false],
            'an order'           => ['/admin/extension/commerce/order', true, false, false, false],
            'a step'             => ['/admin/extension/commerce/order-action', true, false, false, false],
            'the zones'          => ['/admin/extension/commerce/zones', false, true, false, false],
            'a zone'             => ['/admin/extension/commerce/zone', false, true, false, false],
            'the rates'          => ['/admin/extension/commerce/rates', false, false, true, false],
            'the vouchers'       => ['/admin/extension/commerce/vouchers', false, false, false, true],
            'a voucher'          => ['/admin/extension/commerce/voucher', false, false, false, true],
            'another screen'     => ['/admin/extension/commerce/elsewhere', false, false, false, false],
            'a screen ending so' => ['/admin/extension/commerce/old-orders', false, false, false, false],
        ];
    }

    #[Test]
    #[DataProvider('screenProvider')]
    public function leadsToOrdersWithHowManyAreActiveThenToShippingAndVouchers(
        string $path,
        bool $orders,
        bool $zones,
        bool $rates,
        bool $vouchers,
    ): void {
        $this->addOrder();
        $this->addOrder(['status' => 'processing']);
        $this->addOrder(['status' => 'delivered']);
        $this->addOrder(['status' => 'pending']);

        static::assertEquals(
            [
                new MenuGroup('Commerce', [new MenuItem('Orders', 'orders', current: $orders, count: 2)]),
                new MenuGroup('Shipping', [
                    new MenuItem('Zones', 'zones', current: $zones),
                    new MenuItem('Classes and rates', 'rates', current: $rates),
                ]),
                new MenuGroup('Discounts', [new MenuItem('Vouchers', 'vouchers', current: $vouchers)]),
            ],
            $this->host->menu(CommerceExtension::HANDLE, new ServerRequest('GET', $path)),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
