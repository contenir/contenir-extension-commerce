<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Listener;

use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Event\EventInterface;
use Contenir\Extension\Api\Event\Record\RecordPreSave;
use Contenir\Extension\Api\Listener\ListenerInterface;
use Contenir\Extension\Commerce\Variant\PostedVariants;
use Contenir\Extension\Commerce\Variant\VariantEditor;
use LogicException;
use Override;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;

/**
 * Before a record with a Variants field is saved: each problem with the
 * table posted, such as a variant removed that an order line refers to, is
 * an error on the field, which holds the save.
 */
final readonly class CheckVariants implements ListenerInterface
{
    public const string NAME = 'check-variants';

    /**
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make it.
     * @throws SqlRuntimeException         When a query can't be run.
     */
    #[Override]
    public function handle(EventInterface $event, ExtensionContextInterface $context): void
    {
        if (! $event instanceof RecordPreSave) {
            return;
        }

        $editor = VariantEditor::for($context, $event->section);
        $field  = $editor?->declaration->field ?? '';
        $posted = PostedVariants::from($event->values()[$field] ?? null);
        if (null === $editor || null === $posted) {
            return;
        }

        foreach ($editor->problems($event->id, $posted) as $problem) {
            $event->addError($field, $problem);
        }
    }
}
