<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Shipping;

use Collator;
use ResourceBundle;

use function ctype_upper;
use function in_array;
use function is_string;

/**
 * The countries a zone can hold, by their two-letter codes, with their names
 * in English from the ICU data intl carries, in alphabetical order. The
 * regions ICU numbers (World, Europe and the like) are left out, as are the
 * codes that name no country (the European Union, the United Nations,
 * Unknown Region and the like); user-assigned ones that do, such as XK for
 * Kosovo, stay.
 */
final class Countries
{
    /**
     * Two-letter codes ICU names that are not countries.
     */
    private const array NOT_COUNTRIES = ['EU', 'EZ', 'QO', 'UN', 'XA', 'XB', 'ZZ'];

    /**
     * @return array<string, string> Each country's name, by its code
     *
     * @mago-expect analysis:mixed-assignment ICU's tables are untyped; each code and name is checked before use.
     */
    public static function all(): array
    {
        $table = ResourceBundle::create('en', 'ICUDATA-region')?->get('Countries');
        $names = [];
        foreach ($table instanceof ResourceBundle ? $table : [] as $code => $name) {
            if (! is_string($code) || ! is_string($name) || ! self::isCountry($code)) {
                continue;
            }

            $names[$code] = $name;
        }

        (new Collator('en'))->asort($names);

        /** @var array<string, string> */
        return $names;
    }

    private static function isCountry(string $code): bool
    {
        return ctype_upper($code) && ! in_array($code, self::NOT_COUNTRIES, strict: true);
    }
}
