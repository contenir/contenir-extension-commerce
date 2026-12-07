<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use RuntimeException;

/**
 * A Variants table that can't be saved, thrown inside a record's save so the
 * whole save rolls back and the form says why.
 */
final class VariantsRefusedException extends RuntimeException
{
    public static function because(string $problems): self
    {
        return new self("The variants were not saved: {$problems}");
    }
}
