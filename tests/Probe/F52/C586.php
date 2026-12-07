<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Shipping;

use Contenir\Extension\Commerce\Shipping\RateCell;
use Contenir\Extension\Commerce\Shipping\RateRow;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\ShippingFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RateRowTest extends TestCase
{
    /**
     * @return array<string, array{RateRow, bool}>
     */
    public static function blankProvider(): array
    {
        return [
            'a new row left empty'    => [new RateRow(null, '', '', [3 => new RateCell()]), true],
            'a new row with a name'   => [new RateRow(null, 'Book'), false],
            'a new row with a weight' => [new RateRow(null, '', '1'), false],
            'a new row with a price'  => [new RateRow(null, '', '', [3 => new RateCell('', '1')]), false],
            'a saved class'           => [new RateRow(ShippingFactory::class(7, ''), ''), false],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function fieldsProvider(): array
    {
        return [
            'all there'              => [
                ['name' => 'Book', 'weight' => '1.5', 'first' => [3 => '10', 4 => ''], 'extra' => [3 => '5', 4 => '']],
                [],
            ],
            'no name'                => [['name' => '  '], ['name' => 'Name the class.']],
            'a weight, not a number' => [
                ['name' => 'Book', 'weight' => 'heavy'],
                [
                    'weight' => 'Enter the weight in kilograms, such as 2.25.',
                ],
            ],
            'half a rate'            => [
                ['name' => 'Book', 'first' => [4 => '10']],
                [
                    'zone-4' => 'Enter both prices, or neither for no rate.',
                ],
            ],
            'fields not text'        => [
                ['name' => ['Book'], 'first' => 'ten', 'extra' => [3 => 5]],
                [
                    'name' => 'Name the class.',
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed>  $fields
     * @param array<string, string> $errors
     */
    #[Test]
    #[DataProvider('fieldsProvider')]
    public function checksWhatStaffPosted(array $fields, array $errors): void
    {
        static::assertSame($errors, RateRow::posted(null, $fields, [3, 4])->errors);
    }

    #[Test]
    #[DataProvider('blankProvider')]
    public function isBlankOnlyWhenANewRowIsLeftEmpty(RateRow $row, bool $blank): void
    {
        static::assertSame($blank, $row->isBlank());
    }

    #[Test]
    public function keysAZonesErrorByItsId(): void
    {
        static::assertSame('zone-12', RateRow::zone(12));
    }

    #[Test]
    public function readsAPostedRowsNameWeightAndRates(): void
    {
        $class = ShippingFactory::class(7, 'Book');
        $row   = RateRow::posted(
            $class,
            ['name' => ' Large book ', 'weight' => '2.25', 'first' => [3 => '10.00'], 'extra' => [3 => '5']],
            [3, 4],
        );

        static::assertEquals(
            [$class, 'Large book', 2_250, new RateCell('10.00', '5'), [1_000, 500], new RateCell(), null],
            [
                $row->class,
                $row->name,
                $row->grams(),
                $row->cell(3),
                $row->cell(3)->rate(),
                $row->cell(4),
                $row->cell(4)->rate(),
            ],
        );
    }

    #[Test]
    public function showsAStoredClassWithItsRates(): void
    {
        $row = RateRow::stored(ShippingFactory::class(7, 'Book', 2_000), [3 => ShippingFactory::rate(7, 3, 1_000, 0)]);

        static::assertEquals(
            ['Book', '2', new RateCell('10.00', '0.00'), new RateCell(), []],
            [$row->name, $row->weight, $row->cell(3), $row->cell(9), $row->errors],
        );
    }

    #[Test]
    public function showsAStoredClassWithNoWeightBlank(): void
    {
        $row = RateRow::stored(ShippingFactory::class(7, 'Book'), []);

        static::assertSame(['', null], [$row->weight, $row->grams()]);
    }
}
