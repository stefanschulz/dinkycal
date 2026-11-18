<?php

namespace Dinkycal\Tests;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TourHelper;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\Importer;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Everything an import file says is checked again as if it came from a form. The checks are private methods of the
 * importer, reached through reflection; the database part of the import is checked against a real Joomla instance.
 */
final class ImporterValidationTest extends TestCase
{
    private Importer $importer;

    protected function setUp(): void
    {
        $this->importer = new Importer(
            $this->createStub(DatabaseInterface::class),
            $this->createStub(MVCFactoryInterface::class),
            sys_get_temp_dir(),
            sys_get_temp_dir()
        );
    }

    private function call(string $method, mixed ...$args): mixed
    {
        return (new \ReflectionMethod($this->importer, $method))->invoke($this->importer, ...$args);
    }

    /** @return iterable<string, array{mixed, int}> */
    public static function states(): iterable
    {
        yield 'published' => [1, 1];
        yield 'unpublished' => [0, 0];
        yield 'trash' => [-2, -2];
        yield 'numeric string' => ['1', 1];
        yield 'archived is unknown' => [2, 0];
        yield 'unknown number' => [7, 0];
        yield 'text' => ['published', 0];
        yield 'null' => [null, 0];
    }

    #[DataProvider('states')]
    public function testStatesOutsideTheKnownThreeBecomeUnpublished(mixed $value, int $expected): void
    {
        $this->assertSame($expected, $this->call('state', $value));
    }

    /** @return iterable<string, array{mixed, ?string}> */
    public static function dates(): iterable
    {
        yield 'a date' => ['2026-10-13', '2026-10-13'];
        yield 'a leap day' => ['2028-02-29', '2028-02-29'];
        yield 'not a leap year' => ['2027-02-29', null];
        yield 'month 13' => ['2026-13-01', null];
        yield 'day 32' => ['2026-01-32', null];
        yield 'with a time' => ['2026-10-13 19:30:00', null];
        yield 'german format' => ['13.10.2026', null];
        yield 'one digit month' => ['2026-1-5', null];
        yield 'null' => [null, null];
        yield 'a number' => [20261013, null];
        yield 'empty' => ['', null];
    }

    #[DataProvider('dates')]
    public function testDatesAreRealCalendarDays(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->call('date', $value));
    }

    /** @return iterable<string, array{mixed, ?string}> */
    public static function dateTimes(): iterable
    {
        yield 'a datetime' => ['2026-10-13 17:00:05', '2026-10-13 17:00:05'];
        yield 'hour 24' => ['2026-10-13 24:00:00', null];
        yield 'minute 60' => ['2026-10-13 12:60:00', null];
        yield 'impossible day' => ['2026-02-30 12:00:00', null];
        yield 'ISO with T' => ['2026-10-13T17:00:05Z', null];
        yield 'a date only' => ['2026-10-13', null];
        yield 'null' => [null, null];
    }

    #[DataProvider('dateTimes')]
    public function testCreatedAndModifiedAreRealTimestamps(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->call('dateTime', $value));
    }

    /** @return iterable<string, array{mixed, ?string, bool}> value, expected, whether a warning is expected */
    public static function times(): iterable
    {
        yield 'hours and minutes' => ['19:30', '19:30:00', false];
        yield 'with seconds' => ['19:30:45', '19:30:45', false];
        yield 'midnight' => ['00:00', '00:00:00', false];
        yield 'last minute' => ['23:59:59', '23:59:59', false];
        yield 'no time' => [null, null, false];
        yield 'empty' => ['', null, false];
        yield 'hour 24' => ['24:00', null, true];
        yield 'minute 60' => ['19:60', null, true];
        yield 'text' => ['abends', null, true];
        yield 'one digit hour' => ['9:30', null, true];
        yield 'a number' => [1930, null, true];
    }

    #[DataProvider('times')]
    public function testTimesAreAcceptedOrDroppedWithAWarning(mixed $value, ?string $expected, bool $warns): void
    {
        $result = ['warnings' => []];

        $parsed = (new \ReflectionMethod($this->importer, 'time'))->invokeArgs($this->importer, [$value, 12, 'Titel', &$result]);

        $this->assertSame($expected, $parsed);

        if ($warns) {
            $this->assertSame([['id' => 12, 'title' => 'Titel', 'detail' => is_scalar($value) ? (string) $value : '']], $result['warnings']['time_dropped']);
        } else {
            $this->assertSame([], $result['warnings']);
        }
    }

    public function testTwoEventsAreTheSameOnlyWhenTitleDatesStartVenueAndPlaceAgree(): void
    {
        $base = $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-13', '19:30:00', 5, 'Halle');

        $this->assertSame($base, $this->call('eventKey', ' KONZERT ', '2026-10-13', '2026-10-13', '19:30:45', 5, ' halle '), 'case, surrounding space and seconds do not matter');
        $this->assertNotSame($base, $this->call('eventKey', 'Konzert', '2026-10-14', '2026-10-14', '19:30:00', 5, 'Halle'));
        $this->assertNotSame($base, $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-14', '19:30:00', 5, 'Halle'));
        $this->assertNotSame($base, $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-13', '20:00:00', 5, 'Halle'));
        $this->assertNotSame($base, $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-13', '19:30:00', 6, 'Halle'));
        $this->assertNotSame($base, $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-13', '19:30:00', 5, 'Keller'));
    }

    public function testAnEventWithoutStartTimeHasItsOwnKey(): void
    {
        $this->assertNotSame(
            $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-13', null, 0, ''),
            $this->call('eventKey', 'Konzert', '2026-10-13', '2026-10-13', '19:30:00', 0, '')
        );
    }

    public function testVenuesAreTheSameWhenNameAndAddressAgree(): void
    {
        $this->assertSame($this->call('venueKey', 'Zeche', 'Prinz-Regent-Str. 50'), $this->call('venueKey', ' ZECHE ', ' prinz-regent-str. 50 '));
        $this->assertNotSame($this->call('venueKey', 'Zeche', 'Straße A'), $this->call('venueKey', 'Zeche', 'Straße B'));
    }

    public function testAnImageMustLieInsideTheImagesFolder(): void
    {
        $base   = sys_get_temp_dir() . '/dinkycal-inside-' . bin2hex(random_bytes(4));
        $images = $base . '/images';
        mkdir($images . '/events', 0755, true);
        mkdir($base . '/other', 0755, true);

        try {
            $realImages = (string) realpath($images);

            $this->assertTrue($this->call('isInside', $images . '/events/a.jpg', $realImages));
            $this->assertTrue($this->call('isInside', $images . '/a.jpg', $realImages));
            $this->assertFalse($this->call('isInside', $base . '/other/a.jpg', $realImages));
            $this->assertFalse($this->call('isInside', $images . '/../other/a.jpg', $realImages));
            $this->assertFalse($this->call('isInside', $base . '/images-evil/a.jpg', $realImages), 'a folder that only starts with the same letters');
        } finally {
            @rmdir($images . '/events');
            @rmdir($images);
            @rmdir($base . '/other');
            @rmdir($base);
        }
    }

    public function testTourKeysAreTheOnesTheEditorMakesAndTheFormatAllows(): void
    {
        $this->assertSame(1, preg_match(TourHelper::KEY_PATTERN, bin2hex(random_bytes(8))));
        $this->assertSame(0, preg_match(TourHelper::KEY_PATTERN, 'ABCDEF0123456789'), 'the editor only makes lower case hex keys');
        $this->assertSame(0, preg_match(TourHelper::KEY_PATTERN, '0123456789abcde'));
        $this->assertSame(0, preg_match(TourHelper::KEY_PATTERN, "0123456789abcdef\n"));
    }
}
