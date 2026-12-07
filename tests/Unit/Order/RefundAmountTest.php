<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Extension\Commerce\Order\RefundAmount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RefundAmountTest extends TestCase
{
    /**
     * @return array<string, array{string, ?int}>
     */
    public static function typedProvider(): array
    {
        return [
            'whole dollars'         => ['25', 2_500],
            'dollars and cents'     => ['25.50', 2_550],
            'one decimal place'     => ['25.5', 2_550],
            'cents alone'           => ['0.05', 5],
            'as money is shown'     => ['$1,250.00', 125_000],
            'with spaces around'    => ['  12.00 ', 1_200],
            'nothing'               => ['', null],
            'zero'                  => ['0.00', null],
            'three decimal places'  => ['1.005', null],
            'negative'              => ['-5', null],
            'not a number'          => ['ten', null],
            'a decimal point alone' => ['12.', null],
            'too large'             => ['1000000000', null],
            'a line after it'       => ["12\n", null],
        ];
    }

    #[Test]
    #[DataProvider('typedProvider')]
    public function readsAnAmountAsStaffTypeIt(string $typed, ?int $cents): void
    {
        static::assertSame($cents, RefundAmount::of($typed)?->amount);
    }
}
