<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Extension\Commerce\Order\OrderFilter;
use Contenir\Extension\Commerce\Order\OrderGroup;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class OrderFilterTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, OrderFilter}>
     */
    public static function addressProvider(): array
    {
        return [
            'nothing'             => [[], new OrderFilter()],
            'a group'             => [['group' => 'closed'], new OrderFilter(OrderGroup::Closed)],
            'a search'            => [['q' => '  buyer@example.com '], new OrderFilter(search: 'buyer@example.com')],
            'a search not text'   => [['q' => ['x']], new OrderFilter()],
            'a page'              => [['pg' => '3'], new OrderFilter(page: 3)],
            'a page before one'   => [['pg' => '-2'], new OrderFilter(page: 1)],
            'a page not a number' => [['pg' => 'two'], new OrderFilter(page: 1)],
        ];
    }

    #[Test]
    public function keepsTheGroupAndSearchInLinks(): void
    {
        $filter = new OrderFilter(OrderGroup::Completed, 'Alex', 4);

        static::assertSame(
            [['group' => 'completed', 'q' => 'Alex'], ['group' => 'all', 'q' => 'Alex']],
            [$filter->query(), $filter->query(OrderGroup::All)],
        );
    }

    #[Test]
    public function leavesAnEmptySearchOutOfLinks(): void
    {
        static::assertSame(['group' => 'active'], (new OrderFilter())->query());
    }

    #[Test]
    #[DataProvider('addressProvider')]
    public function readsWhatTheAddressAsks(array $query, OrderFilter $filter): void
    {
        static::assertEquals($filter, OrderFilter::of((new ServerRequest('GET', '/orders'))->withQueryParams($query)));
    }
}
