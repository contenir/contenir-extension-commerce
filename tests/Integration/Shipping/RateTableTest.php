<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Shipping;

use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\RateGrid;
use Contenir\Extension\Commerce\Shipping\RateTable;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Override;
use PhpDb\Adapter\Exception\InvalidQueryException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Saving the rates grid is all or nothing: a grid that fails part-way, here
 * by giving a class two rates in one zone, leaves the table as it was.
 */
#[Group('integration')]
final class RateTableTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    #[Test]
    public function savesNothingWhenAnyPartFails(): void
    {
        $zone  = $this->addZone('Home', ['AU']);
        $book  = $this->addClass('Book');
        $table = new RateTable(Commerce::of($this->context()), $this->context()->clock());
        $grid  = $table->posted([
            'class' => [$book => ['name' => 'Large book', 'first' => [$zone => '1'], 'extra' => [$zone => '1']]],
            'new'   => ['name' => ['Poster']],
        ]);
        $failed = null;
        try {
            $table->save(new RateGrid([...$grid->zones, ...$grid->zones], $grid->rows));
        } catch (InvalidQueryException $e) {
            $failed = $e;
        }

        static::assertSame(
            [true, [['name' => 'Book']], []],
            [
                $failed instanceof InvalidQueryException,
                $this->rows('shipping_class', ['name'], 'shipping_class_id'),
                $this->rows('shipping_rate', ['first_item'], 'shipping_rate_id'),
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
