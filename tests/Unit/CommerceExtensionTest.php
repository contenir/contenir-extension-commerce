<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit;

use Contenir\Extension\Api\Event\Record\RecordPreSave;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Api\Field\FieldTypeDeclaration;
use Contenir\Extension\Api\Handler\HandlerDeclaration;
use Contenir\Extension\Api\Handler\Privilege;
use Contenir\Extension\Api\Listener\ListenerDeclaration;
use Contenir\Extension\Api\Module\Component;
use Contenir\Extension\Api\Registry;
use Contenir\Extension\Commerce\Admin\OrderActionHandler;
use Contenir\Extension\Commerce\Admin\OrderHandler;
use Contenir\Extension\Commerce\Admin\OrdersHandler;
use Contenir\Extension\Commerce\Admin\OrdersMenu;
use Contenir\Extension\Commerce\Admin\RatesHandler;
use Contenir\Extension\Commerce\Admin\ZoneHandler;
use Contenir\Extension\Commerce\Admin\ZonesHandler;
use Contenir\Extension\Commerce\CommerceExtension;
use Contenir\Extension\Commerce\Listener\CheckVariants;
use Contenir\Extension\Commerce\Listener\SaveVariants;
use Contenir\Extension\Commerce\Variant\VariantsBlock;
use Contenir\Extension\Commerce\Variant\VariantsField;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function dirname;

#[Group('unit')]
final class CommerceExtensionTest extends TestCase
{
    #[Test]
    public function declaresTheCommerceAreaWithItsOrderAndShippingScreens(): void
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
                    'zones'        => new HandlerDeclaration(
                        'zones',
                        ZonesHandler::class,
                        "{$path}zones",
                        Privilege::View,
                    ),
                    'zone'         => new HandlerDeclaration('zone', ZoneHandler::class, "{$path}zone"),
                    'rates'        => new HandlerDeclaration('rates', RatesHandler::class, "{$path}rates"),
                ],
                [
                    new Component('[data-country-filter]', 'js/CountryFilter.js'),
                    new Component('[data-rate-grid-add]', 'js/RateGrid.js'),
                    new Component('[data-commerce-variants]', 'js/Variants.js'),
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

    #[Test]
    public function declaresTheVariantsFieldTypeWithItsBlockAndListeners(): void
    {
        $registry = new Registry(CommerceExtension::HANDLE);
        (new CommerceExtension())->register($registry);
        $registration = $registry->registration();

        static::assertEquals(
            [
                ['commerce:variants' => new FieldTypeDeclaration(
                    'commerce:variants',
                    'variants',
                    VariantsField::class,
                )],
                VariantsBlock::class,
                [
                    [CheckVariants::NAME, RecordPreSave::class, CheckVariants::class],
                    [SaveVariants::NAME,  RecordSave::class,    SaveVariants::class],
                ],
            ],
            [
                $registration->fieldTypes,
                $registration->sectionBlock,
                array_map(
                    static fn(ListenerDeclaration $listener): array => [
                        $listener->name,
                        $listener->event,
                        $listener->listener,
                    ],
                    $registration->listeners,
                ),
            ],
        );
    }
}
