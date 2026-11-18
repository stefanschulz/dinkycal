<?php

namespace Dinkycal\Tests;

use Dinkycal\Component\Dinkycal\Administrator\Transfer\IcalExporter;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The iCalendar file has to be readable by every calendar app: RFC 5545 escaping, lines folded at 75 octets without
 * cutting a UTF-8 character, floating times without a zone. The writing methods are private, so they are reached
 * through reflection; the database part of the export is checked against a real Joomla instance.
 */
final class IcalExporterTest extends TestCase
{
    private IcalExporter $exporter;

    protected function setUp(): void
    {
        $this->exporter = new IcalExporter(
            $this->createStub(DatabaseInterface::class),
            'Termine',
            'example.org',
            '1.0.0',
            static fn (int $id, string $alias): string => 'https://example.org/termine/' . $id . '-' . $alias
        );
    }

    private function call(string $method, mixed ...$args): mixed
    {
        $reflection = new \ReflectionMethod($this->exporter, $method);

        return $reflection->invoke($this->exporter, ...$args);
    }

    /** @return iterable<string, array{string, string}> */
    public static function textValues(): iterable
    {
        yield 'plain' => ['Konzert', 'Konzert'];
        yield 'comma' => ['Rock, Pop', 'Rock\\, Pop'];
        yield 'semicolon' => ['a;b', 'a\\;b'];
        yield 'backslash first' => ['a\\b', 'a\\\\b'];
        yield 'line break' => ["eins\nzwei", 'eins\\nzwei'];
        yield 'windows line break' => ["eins\r\nzwei", 'eins\\nzwei'];
        yield 'old mac line break' => ["eins\rzwei", 'eins\\nzwei'];
        yield 'umlauts stay' => ['Bühne, Ärger', 'Bühne\\, Ärger'];
        yield 'empty' => ['', ''];
    }

    #[DataProvider('textValues')]
    public function testEscapesTextValues(string $value, string $expected): void
    {
        $this->assertSame($expected, $this->call('text', $value));
    }

    public function testInvalidUtf8IsReplacedNotWritten(): void
    {
        $escaped = $this->call('text', "ab\xFFcd");

        $this->assertTrue(mb_check_encoding($escaped, 'UTF-8'));
    }

    public function testShortLinesAreNotFolded(): void
    {
        $line = 'SUMMARY:' . str_repeat('a', 67);

        $this->assertSame(75, strlen($line));
        $this->assertSame($line, $this->call('fold', $line));
    }

    public function testLongLinesFoldAt75OctetsAndContinueWithASpace(): void
    {
        $folded = $this->call('fold', 'DESCRIPTION:' . str_repeat('x', 200));
        $lines  = explode("\r\n", $folded);

        $this->assertGreaterThan(2, count($lines));
        $this->assertSame(75, strlen($lines[0]));

        foreach (array_slice($lines, 1) as $continuation) {
            $this->assertStringStartsWith(' ', $continuation);
            $this->assertLessThanOrEqual(75, strlen($continuation));
        }
    }

    public function testFoldingNeverCutsAMultibyteCharacterAndLosesNothing(): void
    {
        $text   = 'SUMMARY:' . str_repeat('Größe ÄÖÜ 音楽 🎵 ', 20);
        $folded = $this->call('fold', $text);

        foreach (explode("\r\n", $folded) as $line) {
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'), 'a line was cut inside a character');
            $this->assertLessThanOrEqual(75, strlen($line));
        }

        $this->assertSame($text, str_replace("\r\n ", '', $folded));
    }

    /** @return iterable<string, array{mixed, ?string}> */
    public static function times(): iterable
    {
        yield 'hours and minutes' => ['19:30', '193000'];
        yield 'with seconds' => ['19:30:15', '193015'];
        yield 'midnight' => ['00:00:00', '000000'];
        yield 'null' => [null, null];
        yield 'empty' => ['', null];
        yield 'no colon' => ['1930', null];
        yield 'text' => ['abend', null];
        yield 'one digit hour' => ['9:30', null];
    }

    #[DataProvider('times')]
    public function testTimesAreFloatingHhmmss(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->call('time', $value));
    }

    /** @return iterable<string, array{mixed, ?string}> */
    public static function utcValues(): iterable
    {
        yield 'a datetime' => ['2026-10-13 17:00:05', '20261013T170005Z'];
        yield 'the placeholder' => ['1000-01-01 00:00:00', null];
        yield 'empty' => ['', null];
        yield 'null' => [null, null];
        yield 'not a datetime' => ['gestern', null];
        yield 'a date only' => ['2026-10-13', null];
    }

    #[DataProvider('utcValues')]
    public function testUtcStampsAreTheDatabaseValuesWithAZ(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->call('utc', $value));
    }

    public function testHtmlBecomesReadablePlainText(): void
    {
        $html = '<p>Erste <b>Zeile</b></p><p>Zweite&nbsp;Zeile<br>mit Umbruch &amp; Zeichen</p><ul><li>eins</li><li>zwei</li></ul>';

        $text = $this->call('htmlToText', $html);

        $this->assertStringNotContainsString('<', $text);
        $this->assertStringContainsString("Erste Zeile\n\nZweite Zeile\nmit Umbruch & Zeichen", $text);
        $this->assertStringContainsString("- eins\n\n- zwei", $text);
        $this->assertDoesNotMatchRegularExpression("/\n{3,}/", $text);
    }

    public function testEmptyHtmlStaysEmpty(): void
    {
        $this->assertSame('', $this->call('htmlToText', '  '));
        $this->assertSame('', $this->call('htmlToText', ''));
    }

    public function testScriptTagsLoseTheirTagsButNothingIsExecutable(): void
    {
        $text = $this->call('htmlToText', '<p>Hallo</p><script>alert(1)</script>');

        $this->assertStringNotContainsString('<script', $text);
    }
}
