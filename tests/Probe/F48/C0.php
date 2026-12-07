<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Shipping;

use Contenir\Extension\Commerce\Shipping\Countries;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_intersect_key;
use function array_keys;
use function array_search;

#[Group('unit')]
final class CountriesTest extends TestCase
{
    #[Test]
    public function leavesOutCodesThatNameNoCountry(): void
    {
        static::assertSame(
            [],
            array_intersect_key(Countries::all(), [
                'EU'  => true,
                'EZ'  => true,
                'QO'  => true,
                'UN'  => true,
                'XA'  => true,
                'XB'  => true,
                'ZZ'  => true,
                '001' => true,
            ]),
        );
    }

    #[Test]
    public function listsTheCountriesInAlphabeticalOrder(): void
    {
        $codes = array_keys(Countries::all());

        static::assertTrue(
            array_search('AF', $codes, strict: true) < array_search('AX', $codes, strict: true)
                && array_search('AX', $codes, strict: true) < array_search('AL', $codes, strict: true)
                && array_search('NZ', $codes, strict: true) < array_search('NI', $codes, strict: true),
        );
    }

    #[Test]
    public function namesTheCountriesInEnglish(): void
    {
        static::assertEquals(
            ['AU' => 'Australia', 'NZ' => 'New Zealand', 'XK' => 'Kosovo'],
            array_intersect_key(Countries::all(), ['AU' => true, 'NZ' => true, 'XK' => true]),
        );
    }
}
