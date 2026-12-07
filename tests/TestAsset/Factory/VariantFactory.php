<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\TestAsset\Factory;

use Contenir\Extension\Commerce\Variant\StoredVariant;

/**
 * Variants as the site's database holds them, for tests that need no database.
 */
final class VariantFactory
{
    public static function stored(
        int $id,
        ?string $label = null,
        int $orderLines = 0,
        ?string $sku = null,
    ): StoredVariant {
        return new StoredVariant($id, $label, $sku, null, 4_950, null, [], $orderLines);
    }
}
