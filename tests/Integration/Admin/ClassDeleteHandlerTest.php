<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\ClassDeleteHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\ShippingTableTrait;
use Override;
use PhpDb\Adapter\Exception\InvalidQueryException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Deleting a shipping class: refused while a variant ships as it, otherwise
 * the class and its rates go, all or nothing.
 */
#[Group('integration')]
#[Group('handler')]
final class ClassDeleteHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use ShippingTableTrait;

    /**
     * @return array<string, array{list<array<string, string|null>>, string}>
     */
    public static function variantsProvider(): array
    {
        return [
            'one, by its label' => [
                [['label' => 'A3', 'sku' => 'P-A3']],
                'Book wasn’t deleted: 1 variant ships as it (A3). Give it another class first.',
            ],
            'by SKU or id'      => [
                [['label' => null, 'sku' => 'P-1'], ['label' => '', 'sku' => null]],
                'Book wasn’t deleted: 2 variants ship as it (P-1, variant 2). Give them another class first.',
            ],
            'more than three'   => [
                [['label' => 'A'], ['label' => 'B'], ['label' => 'C'], ['label' => 'D'], ['label' => 'E']],
                'Book wasn’t deleted: 5 variants ship as it (A, B, C and 2 more). Give them another class first.',
            ],
        ];
    }

    #[Test]
    public function deletesNothingWhenAnyPartFails(): void
    {
        $zone  = $this->addZone('Home', ['AU']);
        $class = $this->addClass('Book');
        $this->addRate($class, $zone, 1_000, 500);
        $this->database->query(
            'CREATE TRIGGER keep_classes BEFORE DELETE ON shipping_class BEGIN SELECT RAISE(ABORT, \'kept\'); END',
            [],
        );
        $failed = null;
        try {
            $this->page(ClassDeleteHandler::class, 'POST', ['class' => $class]);
        } catch (InvalidQueryException $e) {
            $failed = $e;
        }

        static::assertSame(
            [true, [['name' => 'Book']], [['first_item' => 1_000]]],
            [
                $failed instanceof InvalidQueryException,
                $this->rows('shipping_class', ['name'], 'shipping_class_id'),
                $this->rows('shipping_rate', ['first_item'], 'shipping_rate_id'),
            ],
        );
    }

    #[Test]
    public function deletesTheClassWithItsRates(): void
    {
        $zone   = $this->addZone('Home', ['AU']);
        $book   = $this->addClass('Book');
        $poster = $this->addClass('Poster');
        $this->addRate($book, $zone, 1_000, 500);
        $this->addRate($poster, $zone, 2_000, 1_000);
        $result = $this->page(ClassDeleteHandler::class, 'POST', ['class' => $book]);

        static::assertSame(
            [
                '/admin/extension/commerce/rates',
                [['level' => 'success', 'text' => 'Book deleted, with its 1 rate.']],
                [['name' => 'Poster']],
                [['shipping_class_id' => $poster]],
            ],
            [
                $result->url,
                $result->messages,
                $this->rows('shipping_class', ['name'], 'shipping_class_id'),
                $this->rows('shipping_rate', ['shipping_class_id'], 'shipping_rate_id'),
            ],
        );
    }

    #[Test]
    public function goesBackToTheGridWithoutAPost(): void
    {
        $class  = $this->addClass('Book');
        $result = $this->page(ClassDeleteHandler::class, query: ['class' => $class]);

        static::assertSame(
            ['/admin/extension/commerce/rates', [], [['name' => 'Book']]],
            [$result->url, $result->messages, $this->rows('shipping_class', ['name'], 'shipping_class_id')],
        );
    }

    /**
     * @param list<array<string, string|null>> $variants
     */
    #[Test]
    #[DataProvider('variantsProvider')]
    public function refusesAClassAVariantShipsAs(array $variants, string $said): void
    {
        $class = $this->addClass('Book');
        $this->addClass('Poster');
        foreach ($variants as $variant) {
            $this->insert('item_variant', ['item_id' => 1, 'shipping_class_id' => $class, ...$variant]);
        }

        $this->insert('item_variant', ['item_id' => 2, 'label' => 'Elsewhere', 'shipping_class_id' => $class + 1]);
        $result = $this->page(ClassDeleteHandler::class, 'POST', ['class' => $class]);

        static::assertSame(
            [
                '/admin/extension/commerce/rates',
                [['level' => 'danger', 'text' => $said]],
                [['name' => 'Book'], ['name' => 'Poster']],
            ],
            [$result->url, $result->messages, $this->rows('shipping_class', ['name'], 'shipping_class_id')],
        );
    }

    #[Test]
    public function saysWhenTheClassIsNotThere(): void
    {
        $result = $this->page(ClassDeleteHandler::class, 'POST', ['class' => 99]);

        static::assertSame(
            ['/admin/extension/commerce/rates', [['level' => 'warning', 'text' => 'That class isn’t there.']]],
            [$result->url, $result->messages],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
