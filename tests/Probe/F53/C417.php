<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Shipping;

use Contenir\Extension\Commerce\Shipping\ZoneForm;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\ShippingFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

#[Group('unit')]
final class ZoneFormTest extends TestCase
{
    private const array KNOWN = ['AU' => 'Australia', 'NZ' => 'New Zealand', 'XK' => 'Kosovo'];

    private const array TAKEN = ['NZ' => 'Pacific'];

    /**
     * @return array<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function postedProvider(): array
    {
        return [
            'a name and countries'    => [['name' => 'Home', 'countries' => ['AU', 'XK']], []],
            'no countries'            => [['name' => 'Home'], []],
            'no name'                 => [['name' => ' ', 'countries' => ['AU']], ['name' => 'Name the zone.']],
            'a name too long'         => [
                ['name' => str_repeat('a', times: 256)],
                ['name' => 'Keep the name to 255 characters.'],
            ],
            'a country in another'    => [
                ['name' => 'Home', 'countries' => ['AU', 'NZ']],
                [
                    'countries' => 'New Zealand is in Pacific already.',
                ],
            ],
            'a country not on a list' => [
                ['name' => 'Home', 'countries' => ['QQ', 'NZ']],
                [
                    'countries' => 'QQ is not a country on the list. New Zealand is in Pacific already.',
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed>  $posted
     * @param array<string, string> $errors
     */
    #[Test]
    #[DataProvider('postedProvider')]
    public function checksWhatStaffPosted(array $posted, array $errors): void
    {
        $form = ZoneForm::posted($posted, self::KNOWN, self::TAKEN);

        static::assertSame([$errors, [] === $errors], [$form->errors, $form->isValid()]);
    }

    #[Test]
    public function readsAPostWithNothingInIt(): void
    {
        $form = ZoneForm::posted(['name' => ['Home'], 'countries' => 'AU'], self::KNOWN, []);

        static::assertSame(['', []], [$form->name, $form->countries]);
    }

    #[Test]
    public function readsTheNameAndEachCountryTickedOnce(): void
    {
        $form = ZoneForm::posted(['name' => ' Home ', 'countries' => ['AU', 'AU', 4, 'XK']], self::KNOWN, []);

        static::assertSame(['Home', ['AU', 'XK']], [$form->name, $form->countries]);
    }

    #[Test]
    public function showsAStoredZoneWithItsCountries(): void
    {
        $form = ZoneForm::of(ShippingFactory::zone(3, 'Home'), [
            ShippingFactory::country(3, 'AU'),
            ShippingFactory::country(3, 'XK'),
        ]);

        static::assertSame(['Home', ['AU', 'XK'], true], [$form->name, $form->countries, $form->isValid()]);
    }
}
