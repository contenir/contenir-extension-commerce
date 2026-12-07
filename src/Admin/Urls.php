<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Extension\Commerce\CommerceExtension;
use Psr\Http\Message\ServerRequestInterface;

use function http_build_query;
use function is_numeric;

/**
 * Where the add-on's handlers are, for redirects: the API mounts a handler
 * at /admin/extension/<handle>/<name>. And which order, or other record, a
 * request names, by its id in the address.
 */
final class Urls
{
    /**
     * @param array<string, scalar> $query
     */
    public static function handler(string $name, array $query = []): string
    {
        $url = '/admin/extension/' . CommerceExtension::HANDLE . "/{$name}";

        return [] === $query ? $url : "{$url}?" . http_build_query($query);
    }

    /**
     * The id the request's address names under $name; zero when it names none.
     */
    public static function id(ServerRequestInterface $request, string $name): int
    {
        $query = $request->getQueryParams();

        return is_numeric($query[$name] ?? null) ? (int) $query[$name] : 0;
    }

    /**
     * The order id the request's address names; zero when it names none.
     */
    public static function orderId(ServerRequestInterface $request): int
    {
        $query = $request->getQueryParams();

        return is_numeric($query['order'] ?? null) ? (int) $query['order'] : 0;
    }
}
