<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Api\Event\Record\RecordPreSave;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Api\Section\ImpliedListener;
use Contenir\Extension\Api\Section\SectionBlock;
use Contenir\Extension\Api\Section\SectionBlockInterface;
use Contenir\Extension\Commerce\Listener\CheckVariants;
use Contenir\Extension\Commerce\Listener\SaveVariants;
use Override;

/**
 * What a section's `<commerce>` block asks of the host: no columns of the
 * record, and, when it declares `<variants>` for a field the section has,
 * the check before the record is saved and the save inside it, both bound
 * to that field.
 */
final readonly class VariantsBlock implements SectionBlockInterface
{
    /**
     * @return list<string>
     */
    #[Override]
    public function columns(SectionBlock $block): array
    {
        return [];
    }

    /**
     * @return list<ImpliedListener>
     */
    #[Override]
    public function listeners(SectionBlock $block): array
    {
        $declaration = VariantsDeclaration::of($block);
        if (null === $declaration || ! $block->hasField($declaration->field)) {
            return [];
        }

        return [
            new ImpliedListener(CheckVariants::NAME, RecordPreSave::class, [$declaration->field]),
            new ImpliedListener(SaveVariants::NAME, RecordSave::class, [$declaration->field]),
        ];
    }
}
