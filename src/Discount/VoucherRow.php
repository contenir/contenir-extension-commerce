<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Model\Entity\VoucherEntity;

/**
 * A voucher as the Vouchers list shows it, with its status now; its terms
 * read through VoucherTerms.
 */
final readonly class VoucherRow
{
    public function __construct(
        public VoucherEntity $voucher,
        public VoucherStatus $status,
    ) {}
}
