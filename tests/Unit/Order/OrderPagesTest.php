<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Extension\Commerce\Order\OrderPages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class OrderPagesTest extends TestCase
{
    /**
     * @return array<string, array{int, int, array{int, int, int, int, list<int>, ?int, ?int, int}}>
     */
    public static function pagesProvider(): array
    {
        return [
            'no orders'           => [1, 0, [1, 1, 0, 0, [1], null, null, 0]],
            'one page'            => [1, 12, [1, 1, 1, 12, [1], null, null, 0]],
            'the second of two'   => [2, 51, [2, 2, 51, 51, [1, 2], null, null, 50]],
            'past the last'       => [9, 51, [2, 2, 51, 51, [1, 2], null, null, 50]],
            'before the first'    => [0, 51, [1, 2, 1, 50, [1, 2], null, null, 0]],
            'the middle of many'  => [10, 1000, [10, 20, 451, 500, [7, 8, 9, 10, 11, 12, 13], 1, 20, 450]],
            'the start of many'   => [1, 1000, [1, 20, 1, 50, [1, 2, 3, 4, 5, 6, 7], null, 20, 0]],
            'the end of many'     => [20, 1000, [20, 20, 951, 1000, [14, 15, 16, 17, 18, 19, 20], 1, null, 950]],
            'exactly seven pages' => [4, 350, [4, 7, 151, 200, [1, 2, 3, 4, 5, 6, 7], null, null, 150]],
        ];
    }

    /**
     * @param array{int, int, int, int, list<int>, ?int, ?int, int} $expected
     */
    #[Test]
    #[DataProvider('pagesProvider')]
    public function keepsThePageWithinThoseThereAre(int $asked, int $count, array $expected): void
    {
        $pages = new OrderPages($asked, $count);

        static::assertSame(
            $expected,
            [
                $pages->page,
                $pages->pages,
                $pages->from,
                $pages->to,
                $pages->range,
                $pages->first,
                $pages->last,
                $pages->offset(),
            ],
        );
    }
}
