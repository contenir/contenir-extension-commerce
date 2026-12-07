<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

use Psr\Http\Message\ServerRequestInterface;

use function array_filter;
use function is_numeric;
use function is_string;
use function max;
use function trim;

/**
 * What the Orders list is asked to show, from its address: a group of
 * statuses (Active when none), a search by reference, name or email, and a
 * page.
 */
final readonly class OrderFilter
{
    public function __construct(
        public OrderGroup $group = OrderGroup::Active,
        public string $search = '',
        public int $page = 1,
    ) {}

    public static function of(ServerRequestInterface $request): self
    {
        $query = $request->getQueryParams();

        return new self(
            OrderGroup::asked($query['group'] ?? null),
            is_string($query['q'] ?? null) ? trim($query['q']) : '',
            is_numeric($query['pg'] ?? null) ? max(1, (int) $query['pg']) : 1,
        );
    }

    /**
     * The filter as an address's query, leaving out the search when there is
     * none, for links that keep it.
     *
     * @return array<string, string>
     */
    public function query(?OrderGroup $group = null): array
    {
        return array_filter(
            ['group' => ($group ?? $this->group)->value, 'q' => $this->search],
            static fn(string $value): bool => '' !== $value,
        );
    }
}
