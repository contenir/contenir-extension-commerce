<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Extension\Commerce\Order\Destination;
use Contenir\Extension\Commerce\Tests\TestAsset\Factory\OrderFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class DestinationTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function countryProvider(): array
    {
        return [
            'a country'           => ['NZ', 'New Zealand'],
            'a user-assigned one' => ['XK', 'Kosovo'],
            'no such country'     => ['QZ', 'QZ'],
        ];
    }

    #[Test]
    public function hasNoBillingAddressUnlessTheBuyerGaveOne(): void
    {
        static::assertSame(
            [],
            (new Destination())->billing(OrderFactory::shipped('AU', ['billingName' => 'Accounts'])),
        );
    }

    #[Test]
    public function listsTheAddressALineEachWithTheCountryOverseas(): void
    {
        $home     = OrderFactory::shipped('AU', ['deliveryAddress2' => 'Unit 4']);
        $overseas = OrderFactory::shipped('GB', ['deliveryState' => null, 'deliveryPostcode' => 'EX1 1AA']);

        static::assertSame(
            [
                ['Alex Buyer', '1 Sample Street', 'Unit 4',             'Exampleton VIC 3000'],
                ['Alex Buyer', '1 Sample Street', 'Exampleton EX1 1AA', 'United Kingdom'],
            ],
            [(new Destination())->address($home), (new Destination())->address($overseas)],
        );
    }

    #[Test]
    public function listsTheBillingAddressALineEachWithTheCountryAbroad(): void
    {
        $billing = [
            'billingName'     => 'Accounts',
            'billingAddress1' => '2 Example Road',
            'billingSuburb'   => 'Carlton',
            'billingState'    => 'VIC',
            'billingPostcode' => '3053',
        ];

        static::assertSame(
            [
                ['Accounts', '2 Example Road', 'Carlton VIC 3053'],
                ['Accounts', '2 Example Road', 'Carlton VIC 3053', 'New Zealand'],
            ],
            [
                (new Destination())->billing(OrderFactory::order($billing + ['billingCountry' => 'AU'])),
                (new Destination())->billing(OrderFactory::order($billing + ['billingCountry' => 'NZ'])),
            ],
        );
    }

    #[Test]
    #[DataProvider('countryProvider')]
    public function namesACountryInEnglish(string $code, string $name): void
    {
        static::assertSame($name, Destination::country($code));
    }

    #[Test]
    public function placesAHomeOrderByItsLocalityAlone(): void
    {
        static::assertSame('Exampleton VIC 3000', (new Destination())->place(OrderFactory::shipped('AU')));
    }

    #[Test]
    public function placesALocalityWithoutAStateOrPostcode(): void
    {
        $order = OrderFactory::shipped('SG', [
            'deliverySuburb'   => 'Singapore',
            'deliveryState'    => null,
            'deliveryPostcode' => '',
        ]);

        static::assertSame('Singapore, Singapore', (new Destination())->place($order));
    }

    #[Test]
    public function placesAnOrderNotShippedNowhere(): void
    {
        $order = OrderFactory::order();

        static::assertSame(['', [], false], [
            (new Destination())->place($order),
            (new Destination())->address($order),
            (new Destination())->isOverseas($order),
        ]);
    }

    #[Test]
    public function placesAnOverseasOrderWithItsCountry(): void
    {
        $order = OrderFactory::shipped('US', [
            'deliverySuburb'   => 'Brooklyn',
            'deliveryState'    => 'NY',
            'deliveryPostcode' => '11201',
        ]);

        static::assertSame('Brooklyn NY 11201, United States', (new Destination())->place($order));
    }

    #[Test]
    public function takesAnotherHomeCountry(): void
    {
        static::assertSame(
            ['Exampleton VIC 3000, Australia', 'Exampleton VIC 3000'],
            [
                (new Destination('NZ'))->place(OrderFactory::shipped('AU')),
                (new Destination('NZ'))->place(OrderFactory::shipped('NZ')),
            ],
        );
    }

    #[Test]
    public function tellsAnOverseasOrderFromAHomeOne(): void
    {
        static::assertSame(
            [false, true],
            [
                (new Destination())->isOverseas(OrderFactory::shipped('AU')),
                (new Destination())->isOverseas(OrderFactory::shipped('NZ')),
            ],
        );
    }
}
