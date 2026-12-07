<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use function in_array;
use function sprintf;

/**
 * The variants a posted table leaves out that can't be removed: those an
 * order line refers to. contenir-commerce has no way to hide a variant, so
 * each stays, and staff are told to set its stock to 0 to stop selling it
 * instead.
 */
final class RemovedVariants
{
    /**
     * @param list<StoredVariant> $stored The record's variants as saved
     *
     * @return list<string>
     */
    public static function problems(PostedVariants $posted, array $stored): array
    {
        $kept     = $posted->ids();
        $problems = [];
        foreach ($stored as $variant) {
            if (0 === $variant->orderLines || in_array($variant->id, $kept, strict: true)) {
                continue;
            }

            $problems[] = sprintf(
                '%s is on %s, so it can’t be removed. Set its stock to 0 to stop selling it instead.',
                $variant->name(),
                1 === $variant->orderLines ? 'an order' : "{$variant->orderLines} orders",
            );
        }

        return $problems;
    }
}
