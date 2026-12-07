<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce;

use Contenir\Extension\Api\Event\Record\RecordPreSave;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Api\ExtensionInterface;
use Contenir\Extension\Api\Handler\Privilege;
use Contenir\Extension\Api\Registry;
use Contenir\Extension\Commerce\Admin\OrderActionHandler;
use Contenir\Extension\Commerce\Admin\OrderHandler;
use Contenir\Extension\Commerce\Admin\OrdersHandler;
use Contenir\Extension\Commerce\Admin\OrdersMenu;
use Contenir\Extension\Commerce\Admin\RatesHandler;
use Contenir\Extension\Commerce\Admin\ZoneHandler;
use Contenir\Extension\Commerce\Admin\ZonesHandler;
use Contenir\Extension\Commerce\Listener\CheckVariants;
use Contenir\Extension\Commerce\Listener\SaveVariants;
use Contenir\Extension\Commerce\Variant\VariantsBlock;
use Contenir\Extension\Commerce\Variant\VariantsField;
use Override;

use function dirname;

/**
 * The commerce add-on, as a module: the Commerce area in the navigation
 * rail, which opens on the shop's orders, with a screen for each order and
 * the steps staff take on it, and the shipping zones and the classes and
 * rates grid, over contenir/contenir-commerce's tables in the site's
 * database; and the Variants field type, commerce:variants, which edits a
 * record's variants on its own form.
 */
final readonly class CommerceExtension implements ExtensionInterface
{
    public const string HANDLE = 'commerce';

    /**
     * The search box that narrows a zone's country checklist.
     */
    public const string COUNTRY_FILTER = '[data-country-filter]';

    /**
     * The Add class button of the Classes and rates grid.
     */
    public const string RATE_GRID = '[data-rate-grid-add]';

    /**
     * The control of a Variants field, drawn as its editable table.
     */
    public const string VARIANTS = '[data-commerce-variants]';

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
        $registry->handler(ZonesHandler::NAME, ZonesHandler::class, Privilege::View);
        $registry->handler(ZoneHandler::NAME, ZoneHandler::class);
        $registry->handler(RatesHandler::NAME, RatesHandler::class);
        $registry->component(self::COUNTRY_FILTER, 'js/CountryFilter.js');
        $registry->component(self::RATE_GRID, 'js/RateGrid.js');
        $registry->fieldType(VariantsField::NAME, VariantsField::class);
        $registry->sectionBlock(VariantsBlock::class);
        $registry->listen(CheckVariants::NAME, RecordPreSave::class, CheckVariants::class);
        $registry->listen(SaveVariants::NAME, RecordSave::class, SaveVariants::class);
        $registry->component(self::VARIANTS, 'js/Variants.js');
    }
}
