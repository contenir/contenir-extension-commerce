<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit;

use Contenir\Extension\Api\Handler\HandlerDeclaration;
use Contenir\Extension\Api\Handler\Privilege;
use Contenir\Extension\Api\Registry;
use Contenir\Extension\Commerce\Admin\OrderActionHandler;
use Contenir\Extension\Commerce\Admin\OrderHandler;
use Contenir\Extension\Commerce\Admin\OrdersHandler;
use Contenir\Extension\Commerce\Admin\OrdersMenu;
use Contenir\Extension\Commerce\CommerceExtension;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;

#[Group('unit')]
final class CommerceExtensionTest extends TestCase
{
    #[Test]
    public function declaresTheCommerceAreaWithItsOrderScreens(): void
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
                    'orders'       => new HandlerDeclaration(
                        'orders',
                        OrdersHandler::class,
                        "{$path}orders",
                        Privilege::View,
                    ),
                    'order'        => new HandlerDeclaration(
                        'order',
                        OrderHandler::class,
                        "{$path}order",
                        Privilege::View,
                    ),
                    'order-action' => new HandlerDeclaration(
                        'order-action',
                        OrderActionHandler::class,
                        "{$path}order-action",
                        Privilege::Update,
                    ),
                ],
            ],
            [
                $registration->module->adminXml,
                $registration->module->menu,
                $registration->module->templates,
                $registration->module->assets,
                $registration->handlers,
            ],
        );
    }
}
