<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Form;

use Contenir\Extension\Commerce\Form\Name;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

#[Group('unit')]
final class NameTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string}>
     */
    public static function nameProvider(): array
    {
        return [
            'a name'               => ['Large print', null],
            'as long as it can be' => [str_repeat('é', times: 255), null],
            'missing'              => ['', 'Name it.'],
            'too long'             => [str_repeat('a', times: 256), 'Keep the name to 255 characters.'],
        ];
    }

    #[Test]
    #[DataProvider('nameProvider')]
    public function saysWhatIsWrongWithAName(string $name, ?string $problem): void
    {
        static::assertSame($problem, Name::problem($name, 'Name it.'));
    }
}
