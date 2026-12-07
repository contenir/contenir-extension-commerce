<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Form;

use Contenir\Extension\Commerce\Form\Count;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CountTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function countProvider(): array
    {
        return [
            'none' => [0, '0 countries'],
            'one'  => [1, '1 country'],
            'many' => [3, '3 countries'],
        ];
    }

    #[Test]
    #[DataProvider('countProvider')]
    public function saysHowManyInWords(int $count, string $said): void
    {
        static::assertSame($said, Count::of($count, 'country', 'countries'));
    }
}
