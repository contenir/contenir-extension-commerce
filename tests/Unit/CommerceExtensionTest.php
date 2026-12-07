<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit;

use Contenir\Extension\Api\Handler\HandlerDeclaration;
use Contenir\Extension\Api\Handler\Privilege;
use Contenir\Extension\Api\Module\Component;
use Contenir\Extension\Api\Registry;
use Contenir\Extension\Commerce\Admin\OrderActionHandler;
use Contenir\Extension\Commerce\Admin\OrderHandler;
use Contenir\Extension\Commerce\Admin\OrdersHandler;
use Contenir\Extension\Commerce\Admin\OrdersMenu;
use Contenir\Extension\Commerce\Admin\RatesHandler;
use Contenir\Extension\Commerce\Admin\VoucherDeleteHandler;
use Contenir\Extension\Commerce\Admin\VoucherEndHandler;
use Contenir\Extension\Commerce\Admin\VoucherHandler;
use Contenir\Extension\Commerce\Admin\VouchersHandler;
use Contenir\Extension\Commerce\Admin\ZoneHandler;
use Contenir\Extension\Commerce\Admin\ZonesHandler;
use Contenir\Extension\Commerce\CommerceExtension;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;

#[Group('unit')]
final class CommerceExtensionTest extends TestCase
{
    #[Test]
    public function declaresTheCommerceAreaWithItsOrderShippingAndVoucherScreens(): void
    {
        $registry = new Registry(CommerceExtension::HANDLE);
        (new CommerceExtension())->register($registry);
        $registration = $registry->registration();
        $root         = dirname(__DIR__, levels: 2);
        $path         = '/admin/extension/commerce/';

        static::assertEquals(
            [
                "{$root}/config/admin.xml",
                OrdersMenu::class,
                "{$root}/templates",
                "{$root}/public",
                [
                    'orders'         => new HandlerDeclaration(
                        'orders',
                        OrdersHandler::class,
                        "{$path}orders",
                        Privilege::View,
                    ),
                    'order'          => new HandlerDeclaration(
                        'order',
                        OrderHandler::class,
                        "{$path}order",
                        Privilege::View,
                    ),
                    'order-action'   => new HandlerDeclaration(
                        'order-action',
                        OrderActionHandler::class,
                        "{$path}order-action",
                        Privilege::Update,
                    ),
                    'zones'          => new HandlerDeclaration(
                        'zones',
                        ZonesHandler::class,
                        "{$path}zones",
                        Privilege::View,
                    ),
                    'zone'           => new HandlerDeclaration('zone', ZoneHandler::class, "{$path}zone"),
                    'rates'          => new HandlerDeclaration('rates', RatesHandler::class, "{$path}rates"),
                    'vouchers'       => new HandlerDeclaration(
                        'vouchers',
                        VouchersHandler::class,
                        "{$path}vouchers",
                        Privilege::View,
                    ),
                    'voucher'        => new HandlerDeclaration('voucher', VoucherHandler::class, "{$path}voucher"),
                    'voucher-delete' => new HandlerDeclaration(
                        'voucher-delete',
                        VoucherDeleteHandler::class,
                        "{$path}voucher-delete",
                        Privilege::Delete,
                    ),
                    'voucher-end'    => new HandlerDeclaration(
                        'voucher-end',
                        VoucherEndHandler::class,
                        "{$path}voucher-end",
                        Privilege::Update,
                    ),
                ],
                [
                    new Component('[data-country-filter]', 'js/CountryFilter.js'),
                    new Component('[data-rate-grid-add]', 'js/RateGrid.js'),
                ],
            ],
            [
                $registration->module->adminXml,
                $registration->module->menu,
                $registration->module->templates,
                $registration->module->assets,
                $registration->handlers,
                $registration->module->components,
            ],
        );
    }
}
