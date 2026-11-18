<?php

namespace Dinkycal\Tests;

use Dinkycal\Component\Dinkycal\Administrator\Helper\VenueHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What counts as "the same venue": the warning on saving, "Save as venue" and the duplicates filter all compare
 * the normalised name and address.
 */
final class VenueHelperTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function titles(): iterable
    {
        yield 'lower case' => ['Bahnhof Langendreer', 'bahnhof langendreer'];
        yield 'surrounding space' => ['  Zeche  ', 'zeche'];
        yield 'inner whitespace collapses' => ["Zeche \t  Bochum", 'zeche bochum'];
        yield 'country code is dropped' => ['Paradiso (NL)', 'paradiso'];
        yield 'country code in lower case' => ['Paradiso (nl)', 'paradiso'];
        yield 'country code with space before' => ['Paradiso   (NL)  ', 'paradiso'];
        yield 'a longer bracket stays' => ['Haus (Alte Halle)', 'haus (alte halle)'];
        yield 'bracket in the middle stays' => ['Club (NL) Bar', 'club (nl) bar'];
        yield 'umlauts are lowered too' => ['ÄRZTEHAUS', 'ärztehaus'];
        yield 'empty' => ['', ''];
    }

    #[DataProvider('titles')]
    public function testNormalizesTitles(string $title, string $expected): void
    {
        $this->assertSame($expected, VenueHelper::normalizeTitle($title));
    }

    public function testNormalizesAddresses(): void
    {
        $this->assertSame('hauptstr. 1, 44787 bochum', VenueHelper::normalizeAddress("  Hauptstr. 1,\n   44787   Bochum "));
        $this->assertSame('', VenueHelper::normalizeAddress('   '));
    }

    public function testSpellingVariantsOfOneVenueCompareEqual(): void
    {
        $this->assertSame(VenueHelper::normalizeTitle('Paradiso (NL)'), VenueHelper::normalizeTitle('PARADISO'));
        $this->assertNotSame(VenueHelper::normalizeTitle('Paradiso'), VenueHelper::normalizeTitle('Paradiso Noord'));
    }
}
