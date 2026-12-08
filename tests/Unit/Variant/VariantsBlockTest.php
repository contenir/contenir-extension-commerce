<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Api\Event\Record\RecordPreSave;
use Contenir\Extension\Api\Event\Record\RecordSave;
use Contenir\Extension\Api\Section\Element;
use Contenir\Extension\Api\Section\ImpliedListener;
use Contenir\Extension\Api\Section\SectionBlock;
use Contenir\Extension\Commerce\Variant\VariantsBlock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class VariantsBlockTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>, list<ImpliedListener>}>
     */
    public static function listenerProvider(): array
    {
        return [
            'the variants field'             => [
                '<commerce><variants field="options"/></commerce>',
                ['title', 'options'],
                [
                    new ImpliedListener('check-variants', RecordPreSave::class, ['options']),
                    new ImpliedListener('save-variants', RecordSave::class, ['options']),
                ],
            ],
            'a field the section lacks'      => ['<commerce><variants/></commerce>', ['title'], []],
            'a block that declares no field' => ['<commerce/>', ['variants'], []],
        ];
    }

    /**
     * @param list<string>          $fields
     * @param list<ImpliedListener> $expected
     */
    #[Test]
    #[DataProvider('listenerProvider')]
    public function bindsTheCheckAndTheSaveToTheField(string $xml, array $fields, array $expected): void
    {
        static::assertEquals(
            $expected,
            (new VariantsBlock())->listeners(new SectionBlock('library.shop.products', Element::parse($xml), $fields)),
        );
    }

    #[Test]
    public function readsNoColumnsOfTheRecord(): void
    {
        static::assertSame(
            [],
            (new VariantsBlock())->columns(
                new SectionBlock(
                    'library.shop.products',
                    Element::parse('<commerce><variants/></commerce>'),
                    ['variants'],
                ),
            ),
        );
    }
}
