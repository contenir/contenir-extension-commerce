<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Listener;

use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Event\EventInterface;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Api\Listener\ListenerInterface;
use Contenir\Extension\Commerce\Variant\PostedVariants;
use Contenir\Extension\Commerce\Variant\VariantEditor;
use Contenir\Extension\Commerce\Variant\VariantsRefusedException;
use LogicException;
use Override;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;

/**
 * Inside a record's save: the record's variants become the table posted,
 * on the save's own transaction, so the record and its variants are saved
 * together or not at all. A table that can't be saved throws, which rolls
 * the whole save back.
 */
final readonly class SaveVariants implements ListenerInterface
{
    public const string NAME = 'save-variants';

    /**
     * @throws VariantsRefusedException    When the table has a problem.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make it.
     * @throws SqlRuntimeException         When a query can't be run.
     */
    #[Override]
    public function handle(EventInterface $event, ExtensionContextInterface $context): void
    {
        if (! $event instanceof RecordSave) {
            return;
        }

        $editor = VariantEditor::for($context, $event->section);
        $posted = PostedVariants::from($event->change()->after[$editor?->declaration->field ?? ''] ?? null);
        if (null === $editor || null === $posted) {
            return;
        }

        $editor->save($event->id, $posted);
    }
}
