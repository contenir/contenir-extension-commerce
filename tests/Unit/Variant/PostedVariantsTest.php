<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Commerce\Variant\PostedVariant;
use Contenir\Extension\Commerce\Variant\PostedVariants;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

#[Group('unit')]
final class PostedVariantsTest extends TestCase
{
    /**
     * @return array<string, array{mixed}>
     */
    public static function emptyProvider(): array
    {
        return [
            'nothing posted' => [null],
            'an empty value' => [''],
            'spaces'         => ['  '],
            'not text'       => [['[]']],
        ];
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function problemProvider(): array
    {
        $again = 'could not be read. Reload the page and make the changes again.';

        return [
            'not JSON'                      => [
                '{',
                ['The variants could not be read. Reload the page and make the changes again.'],
            ],
            'not a list'                    => [
                '{"a": 1}',
                ['The variants could not be read. Reload the page and make the changes again.'],
            ],
            'a row that is not an object'   => ['["row"]', ['Variant 1: give its price including GST, such as 49.50.']],
            'an id that is not a number'    => ['[{"id": "x", "price": "1"}]', ["Variant 1 {$again}"]],
            'an id of zero'                 => ['[{"id": 0, "price": "1"}]', ["Variant 1 {$again}"]],
            'columns that are not a map'    => ['[{"price": "1", "columns": "x"}]', ["Variant 1 {$again}"]],
            'a shipping class not a number' => [
                '[{"price": "1", "shippingClass": "post"}]',
                ['Variant 1: choose a shipping class from the list.'],
            ],
            'no price'                      => [
                '[{"label": "A3"}]',
                ['Variant 1: give its price including GST, such as 49.50.'],
            ],
            'a price with too many places'  => [
                '[{"price": "1.005"}]',
                ['Variant 1: give its price including GST, such as 49.50.'],
            ],
            'a stock that is not whole'     => [
                '[{"price": "1", "stock": "1.5"}]',
                ['Variant 1: give its stock as a whole number, or leave it blank when it isn’t counted.'],
            ],
            'a label too long'              => [
                '[{"price": "1", "label": "' . str_repeat('l', times: 256) . '"}]',
                ['Variant 1: keep the label to 255 characters.'],
            ],
            'the same variant twice'        => [
                '[{"id": 4, "price": "1"}, {"id": 4, "price": "1"}]',
                ['Variant 2 is in the table twice. Reload the page and make the changes again.'],
            ],
            'each row with a problem'       => [
                '[{"price": "x"}, {"price": "1"}, {"stock": "-1", "price": "1"}]',
                [
                    'Variant 1: give its price including GST, such as 49.50.',
                    'Variant 3: give its stock as a whole number, or leave it blank when it isn’t counted.',
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('emptyProvider')]
    public function holdsNoTableForAnEmptyValue(mixed $value): void
    {
        static::assertNull(PostedVariants::from($value));
    }

    #[Test]
    public function holdsTheTableAValueGives(): void
    {
        static::assertSame([], PostedVariants::from('[]')?->rows);
    }

    #[Test]
    public function readsEachRowInTheOrderPosted(): void
    {
        $posted = PostedVariants::read(
            '[{"id": 4, "label": " A3 ", "shippingClass": "2", "price": "$1,650", "stock": "0", "columns": {"finish_id": " matte ", "edition": 12}},'
                . ' {"id": null, "label": "", "shippingClass": "", "price": "49.5", "stock": ""}]',
        );

        static::assertEquals(
            [
                [
                    new PostedVariant(4, 'A3', 2, 165_000, 0, ['finish_id' => 'matte', 'edition' => '12']),
                    new PostedVariant(null, null, null, 4_950, null),
                ],
                [],
                [4],
            ],
            [$posted->rows, $posted->problems, $posted->ids()],
        );
    }

    #[Test]
    public function readsTheRowsAfterOneInTheTableTwice(): void
    {
        $posted = PostedVariants::read('[{"id": 4, "price": "1"}, {"id": 4, "price": "1"}, {"id": 5, "price": "2"}]');

        static::assertSame([4, 5], $posted->ids());
    }

    #[Test]
    #[DataProvider('problemProvider')]
    public function saysWhatIsWrongWithEachRow(string $json, array $problems): void
    {
        static::assertSame($problems, PostedVariants::read($json)->problems);
    }

    #[Test]
    public function takesALabelOfTheMostCharactersItsColumnHolds(): void
    {
        $label = str_repeat('é', times: 255);

        static::assertSame([$label], [
            PostedVariants::read("[{\"price\": \"1\", \"label\": \"{$label}\"}]")->rows[0]->label ?? null,
        ]);
    }
}
