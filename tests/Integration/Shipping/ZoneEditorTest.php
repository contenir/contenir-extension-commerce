<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Shipping;

use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\ZoneEditor;
use Contenir\Extension\Commerce\Shipping\ZoneForm;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Override;
use PhpDb\Adapter\Exception\InvalidQueryException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Saving a zone is all or nothing: a country another zone took in the
 * meantime fails the save, and the zone's name and countries stay as they
 * were.
 */
#[Group('integration')]
final class ZoneEditorTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    #[Test]
    public function savesNothingWhenACountryCanNotBeAdded(): void
    {
        $home = $this->addZone('Home', ['AU', 'NF']);
        $this->addZone('Pacific', ['NZ']);
        $editor = new ZoneEditor(Commerce::of($this->context()), $this->context()->clock());
        $zone   = $editor->find($home);
        $failed = null;
        try {
            $editor->save($zone ?? $editor->create(), new ZoneForm('Australia', ['AU', 'NZ']));
        } catch (InvalidQueryException $e) {
            $failed = $e;
        }

        static::assertSame(
            [
                true,
                [['name' => 'Home'], ['name' => 'Pacific']],
                [['country_code' => 'AU'], ['country_code' => 'NF'], ['country_code' => 'NZ']],
            ],
            [
                $failed instanceof InvalidQueryException,
                $this->rows('shipping_zone', ['name'], 'shipping_zone_id'),
                $this->rows('shipping_zone_country', ['country_code'], 'country_code'),
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
