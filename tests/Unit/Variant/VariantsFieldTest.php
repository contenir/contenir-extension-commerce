<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Form\FieldType;
use Contenir\Extension\Commerce\Variant\VariantsField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class VariantsFieldTest extends TestCase
{
    /**
     * @return array<string, array{mixed, list<string>}>
     */
    public static function validateProvider(): array
    {
        return [
            'nothing posted'   => ['', []],
            'a table'          => ['[{"label": "A3", "price": "49.50"}]', []],
            'a row unreadable' => ['[{"label": "A3"}]', ['Variant 1: give its price including GST, such as 49.50.']],
            'not text'         => [null, []],
        ];
    }

    #[Test]
    public function isDrawnAsATextareaTheComponentEnhances(): void
    {
        $field = new VariantsField();

        static::assertSame(
            ['[data-commerce-variants]', FieldType::Textarea, []],
            [
                $field->component(),
                $field->control(),
                $field->options(static::createStub(ExtensionContextInterface::class)),
            ],
        );
    }

    #[Test]
    public function keepsTheTableTrimmed(): void
    {
        static::assertSame(['[]', ''], [
            (new VariantsField())->normalise(" []\n"),
            (new VariantsField())->normalise(null),
        ]);
    }

    /**
     * @param list<string> $problems
     */
    #[Test]
    #[DataProvider('validateProvider')]
    public function saysWhatIsWrongWithTheTablePosted(mixed $value, array $problems): void
    {
        static::assertSame($problems, (new VariantsField())->validate($value));
    }
}
