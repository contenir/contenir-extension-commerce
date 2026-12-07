<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Variant;

use Contenir\Extension\Api\Section\SectionBlock;

/**
 * What a section's `<variants>` element, inside its `<commerce>` block,
 * says about the Variants field on its records:
 *
 * ```xml
 * <commerce>
 *     <variants field="variants" key="page_id">
 *         <column name="finish_id" label="Finish" table="finish" value="finish_id" text="title"/>
 *     </variants>
 * </commerce>
 * ```
 *
 * `field` names the field the site placed (variants by default). `key` is
 * the column of contenir-commerce's item table that holds the record's id
 * (item_id by default, for records that are the items themselves), and
 * `record-key` the record's own column holding it, when that is named
 * differently. Each `<column>` is a column of the site's own on its
 * variants (see VariantColumn::read()); one named wrongly is left out.
 */
final readonly class VariantsDeclaration
{
    public const string ELEMENT = 'variants';

    public const string FIELD = 'variants';

    public const string KEY = 'item_id';

    /**
     * The columns of contenir-commerce's item_variant table, which the table
     * edits itself, or leaves alone.
     *
     * @var list<string>
     */
    public const array CORE = [
        'item_variant_id',
        'item_id',
        'label',
        'sku',
        'price',
        'stock',
        'shipping_class_id',
        'sequence',
        'created',
        'updated',
    ];

    /**
     * @param list<VariantColumn> $columns
     */
    public function __construct(
        public string $field = self::FIELD,
        public string $key = self::KEY,
        public string $recordKey = self::KEY,
        public array $columns = [],
    ) {}

    /**
     * What the section's block says, or null when it says nothing about
     * variants or names its field or keys wrongly.
     */
    public static function of(?SectionBlock $block): ?self
    {
        $variants = $block?->element->child(self::ELEMENT);
        if (null === $variants) {
            return null;
        }

        $field     = $variants->attribute('field') ?? self::FIELD;
        $key       = $variants->attribute('key') ?? self::KEY;
        $recordKey = $variants->attribute('record-key') ?? $key;
        if (! VariantColumn::named($field) || ! VariantColumn::named($key) || ! VariantColumn::named($recordKey)) {
            return null;
        }

        $columns = [];
        foreach ($variants->named('column') as $element) {
            $column = VariantColumn::read($element);
            if (null === $column) {
                continue;
            }

            $columns[] = $column;
        }

        return new self($field, $key, $recordKey, $columns);
    }
}
