<?php

namespace Dinkycal\Tests;

use Dinkycal\Component\Dinkycal\Administrator\Transfer\MediaPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The image paths of an export/import archive come from a file nobody has to trust: only plain relative paths
 * below images/ with a harmless name and an image extension may pass.
 */
final class MediaPathTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function acceptedPaths(): iterable
    {
        yield 'plain' => ['images/a.jpg'];
        yield 'nested' => ['images/events/2026/a.jpg'];
        yield 'WordPress style' => ['images/uploads/2026/10/foto.jpg'];
        yield 'spaces and umlauts' => ['images/events/Bühne am See (1).png'];
        yield 'upper case extension' => ['images/a.JPG'];
        yield 'webp' => ['images/a.webp'];
        yield 'avif' => ['images/a.avif'];
    }

    /** @return iterable<string, array{string}> */
    public static function rejectedPaths(): iterable
    {
        yield 'empty' => [''];
        yield 'absolute' => ['/images/a.jpg'];
        yield 'outside images' => ['media/a.jpg'];
        yield 'only the folder name' => ['images'];
        yield 'parent segment' => ['images/../configuration.php'];
        yield 'parent segment in the middle' => ['images/a/../../b.jpg'];
        yield 'backslash' => ['images\\a.jpg'];
        yield 'NUL byte' => ["images/a.jpg\0.png"];
        yield 'svg can carry script' => ['images/a.svg'];
        yield 'php' => ['images/a.php'];
        yield 'no extension' => ['images/a'];
        yield 'double extension php' => ['images/a.php.txt'];
        yield 'hidden file' => ['images/.htaccess'];
        yield 'hidden folder' => ['images/.git/a.jpg'];
        yield 'query character' => ['images/a.jpg?x=1'];
        yield 'quote' => ['images/a".jpg'];
        yield 'angle bracket' => ['images/<a>.jpg'];
        yield 'percent' => ['images/a%20b.jpg'];
        yield 'ampersand' => ['images/a&b.jpg'];
        yield 'hash' => ['images/a#b.jpg'];
        yield 'empty segment' => ['images//a.jpg'];
    }

    #[DataProvider('acceptedPaths')]
    public function testAcceptsPortablePaths(string $path): void
    {
        $this->assertSame($path, MediaPath::normalize($path));
    }

    #[DataProvider('rejectedPaths')]
    public function testRejectsUnsafePaths(string $path): void
    {
        $this->assertNull(MediaPath::normalize($path));
    }

    public function testTakesTheFilePartOfAJoomlaMediaValue(): void
    {
        $value = 'images/events/a.jpg#joomlaImage://local-images/events/a.jpg?width=1920&height=600';

        $this->assertSame('images/events/a.jpg', MediaPath::fromImageField($value));
    }

    public function testAPlainValueIsItsOwnPath(): void
    {
        $this->assertSame('images/a.jpg', MediaPath::fromImageField('  images/a.jpg '));
    }

    public function testAMediaValueWithAnUnsafePathIsRejected(): void
    {
        $this->assertNull(MediaPath::fromImageField('../x.jpg#joomlaImage://local-images/x.jpg?width=1&height=1'));
        $this->assertNull(MediaPath::fromImageField(''));
        $this->assertNull(MediaPath::fromImageField('#joomlaImage://local-images/a.jpg?width=1&height=1'));
    }
}
