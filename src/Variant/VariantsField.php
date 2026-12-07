<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Field\ControlDataInterface;
use Contenir\Extension\Api\Form\FieldType;
use Contenir\Extension\Commerce\CommerceExtension;
use LogicException;
use Override;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;

use function is_string;
use function trim;

/**
 * The Variants field type, commerce:variants, which a site places on the
 * records that sell something, such as its products, beside a `<variants>`
 * element in the section's `<commerce>` block. Its control holds the table
 * as JSON, which the add-on's component draws as an editable table and
 * writes back; the table starts from what controlData() gives. Its value is
 * not one of the record's columns: the block's listeners check it before
 * the record is saved and save the variants inside the record's save. An
 * empty value, as a form without the component posts, leaves the variants
 * as they are.
 */
final readonly class VariantsField implements ControlDataInterface
{
    public const string NAME = 'variants';

    #[Override]
    public function component(): string
    {
        return CommerceExtension::VARIANTS;
    }

    #[Override]
    public function control(): FieldType
    {
        return FieldType::Textarea;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make it.
     * @throws SqlRuntimeException         When a query can't be run.
     */
    #[Override]
    public function controlData(string $section, mixed $value, array $record, ExtensionContextInterface $context): array
    {
        $editor = VariantEditor::for($context, $section);

        return (
            null === $editor
                ? [
                    'problem' => 'This section has no <variants> in its <commerce> block, so its variants can’t be edited here.',
                ]
                : $editor->controlData($record)
        );
    }

    #[Override]
    public function normalise(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    #[Override]
    public function options(ExtensionContextInterface $context): array
    {
        return [];
    }

    #[Override]
    public function validate(mixed $value): array
    {
        return PostedVariants::from($value)->problems ?? [];
    }
}
