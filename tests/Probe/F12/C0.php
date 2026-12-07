<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Trait;

use function implode;

/**
 * Vouchers put straight into the site database's table, and read back, for
 * a test that also uses CommerceHostTrait.
 */
trait VoucherTableTrait
{
    /**
     * Adds a voucher, $10 off any time by default, returning its id.
     *
     * @param array<string, scalar|null> $columns
     */
    private function addVoucher(array $columns = []): int
    {
        return $this->insert('commerce_voucher', ['code' => 'SAVE10', 'discount_value' => 1_000, ...$columns]);
    }

    /**
     * The vouchers as stored now, with the columns named.
     *
     * @param list<string> $columns
     *
     * @return list<array<string, mixed>>
     */
    private function vouchers(array $columns): array
    {
        $sql = 'SELECT ' . implode(', ', $columns) . ' FROM commerce_voucher ORDER BY voucher_id';

        return $this->database->query($sql, [])->toArray();
    }
}
