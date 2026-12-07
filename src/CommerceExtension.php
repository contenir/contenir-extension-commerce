<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce;

use Contenir\Extension\Api\ExtensionInterface;
use Contenir\Extension\Api\Handler\Privilege;
use Contenir\Extension\Api\Registry;
use Contenir\Extension\Commerce\Admin\OrderActionHandler;
use Contenir\Extension\Commerce\Admin\OrderHandler;
use Contenir\Extension\Commerce\Admin\OrdersHandler;
use Contenir\Extension\Commerce\Admin\OrdersMenu;
use Override;

use function dirname;

/**
 * The commerce add-on, as a module: the Commerce area in the navigation
 * rail, which opens on the shop's orders, with a screen for each order and
 * the steps staff take on it, over contenir/contenir-commerce's tables in
 * the site's database.
 */
final readonly class CommerceExtension implements ExtensionInterface
{
    public const string HANDLE = 'commerce';

    #[Override]
    public function register(Registry $registry): void
    {
        $root = dirname(__DIR__);
        $registry->module("{$root}/config/admin.xml");
        $registry->menu(OrdersMenu::class);
        $registry->templates("{$root}/templates");
        $registry->assets("{$root}/public");
        $registry->handler(OrdersHandler::NAME, OrdersHandler::class, Privilege::View);
        $registry->handler(OrderHandler::NAME, OrderHandler::class, Privilege::View);
        $registry->handler(OrderActionHandler::NAME, OrderActionHandler::class, Privilege::Update);
    }
}
