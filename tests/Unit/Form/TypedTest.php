<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Form;

use Contenir\Extension\Commerce\Form\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class TypedTest extends TestCase
{
    /**
     * @return array<string, array{mixed, string, bool}>
     */
    public static function changedProvider(): array
    {
        return [
            'nothing to say what it was' => [null, '3', true],
            'the same'                   => [' 3', '3', false],
            'different'                  => ['3', '2', true],
            'emptied'                    => ['3', '', true],
        ];
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function idProvider(): array
    {
        return [
            'a number'         => [12, 12],
            'a number as text' => ['12', 12],
            'nothing'          => [null, 0],
            'not a number'     => ['twelve', 0],
        ];
    }

    /**
     * @return array<string, array{mixed, ?int}>
     */
    public static function numberProvider(): array
    {
        return [
            'a number' => ['3', 3],
            'zero'     => [0, 0],
            'nothing'  => [null, null],
        ];
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function textProvider(): array
    {
        return [
            'text, trimmed' => ['  A3 ', 'A3'],
            'a number'      => [12, '12'],
            'nothing'       => [null, ''],
            'a list'        => [['A3'], ''],
        ];
    }

    /**
     * @return array<string, array{mixed, ?int}>
     */
    public static function wholeProvider(): array
    {
        return [
            'a number'              => [3, 3],
            'zero'                  => [0, 0],
            'a negative number'     => [-1, null],
            'typed'                 => [' 12 ', 12],
            'typed with a fraction' => ['1.5', null],
            'typed negative'        => ['-1', null],
            'typed too large'       => ['1000000000', null],
            'nothing typed'         => ['', null],
            'not a number or text'  => [1.5, null],
        ];
    }

    #[Test]
    public function readsAMapsValuesAsText(): void
    {
        static::assertSame(
            [['finish_id' => 'matte', '3' => '12'], []],
            [Typed::texts(['finish_id' => ' matte ', 3 => 12]), Typed::texts('not a map')],
        );
    }

    #[Test]
    #[DataProvider('idProvider')]
    public function readsAnIdAsTheDatabaseGivesIt(mixed $value, int $expected): void
    {
        static::assertSame($expected, Typed::id($value));
    }

    #[Test]
    #[DataProvider('numberProvider')]
    public function readsANumberTheDatabaseMayNotGive(mixed $value, ?int $expected): void
    {
        static::assertSame($expected, Typed::number($value));
    }

    #[Test]
    #[DataProvider('textProvider')]
    public function readsAScalarAsTrimmedText(mixed $value, string $expected): void
    {
        static::assertSame($expected, Typed::text($value));
    }

    #[Test]
    #[DataProvider('wholeProvider')]
    public function readsAWholeNumberOfAtLeastZero(mixed $value, ?int $expected): void
    {
        static::assertSame($expected, Typed::whole($value));
    }

    #[Test]
    public function readsEmptyTextAsNone(): void
    {
        static::assertSame([null, 'A3'], [Typed::optional(''), Typed::optional('A3')]);
    }

    #[Test]
    #[DataProvider('changedProvider')]
    public function saysWhetherTextChangedFromWhatItWasLoadedAs(mixed $was, string $now, bool $changed): void
    {
        static::assertSame($changed, Typed::changed($was, $now));
    }
}
