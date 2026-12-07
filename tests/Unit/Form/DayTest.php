<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Form;

use Contenir\Extension\Commerce\Form\Day;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use const DATE_ATOM;

#[Group('unit')]
final class DayTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string, bool}>
     */
    public static function typedProvider(): array
    {
        return [
            'a day'          => ['2027-02-01', '2027-02-01T00:00:00+11:00', true],
            'a leap day'     => ['2028-02-29', '2028-02-29T00:00:00+11:00', true],
            'blank'          => ['', null, true],
            'not a real day' => ['2027-02-30', null, false],
            'not a date'     => ['soon', null, false],
            'another format' => ['1/2/2027', null, false],
            'with a time'    => ['2027-02-01 10:00', null, false],
        ];
    }

    #[Test]
    #[DataProvider('typedProvider')]
    public function readsADayAsTheMidnightThatStartsItInTheSitesZone(string $typed, ?string $start, bool $fine): void
    {
        $zone = new DateTimeZone('Australia/Sydney');

        static::assertSame(
            [$start, $fine],
            [Day::start($typed, $zone)?->format(DATE_ATOM), Day::isBlankOrDay($typed, $zone)],
        );
    }
}
