<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Admin;

use Contenir\Extension\Commerce\Admin\Urls;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class UrlsTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, int}>
     */
    public static function orderProvider(): array
    {
        return [
            'an id'        => [['order' => '12'], 12],
            'no id'        => [[], 0],
            'not a number' => [['order' => 'twelve'], 0],
            'not text'     => [['order' => ['12']], 0],
        ];
    }

    #[Test]
    public function mountsTheHandlersUnderTheAddOn(): void
    {
        static::assertSame(
            ['/admin/extension/commerce/orders', '/admin/extension/commerce/order?order=3&group=all'],
            [Urls::handler('orders'), Urls::handler('order', ['order' => 3, 'group' => 'all'])],
        );
    }

    #[Test]
    #[DataProvider('orderProvider')]
    public function readsTheOrderTheAddressNames(array $query, int $id): void
    {
        static::assertSame($id, Urls::orderId((new ServerRequest('GET', '/order'))->withQueryParams($query)));
    }
}
