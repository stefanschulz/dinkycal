<?php

namespace Dinkycal\Tests;

use Dinkycal\Component\Dinkycal\Administrator\Transfer\TransferStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The server folder of the export/import files holds all event data: names from the browser are never trusted,
 * the folder is closed to the web and only json/zip/ics files are ever offered.
 */
final class TransferStorageTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/dinkycal-test-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->dir)) {
            return;
        }

        foreach (scandir($this->dir) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                @unlink($this->dir . '/' . $name);
            }
        }

        @rmdir($this->dir);
    }

    public function testTheDefaultFolderLiesInJoomlasTmpFolder(): void
    {
        $storage = TransferStorage::fromConfig('/var/www/tmp/', '');

        $this->assertSame('/var/www/tmp/dinkycal-transfer', $storage->directory());
    }

    public function testAnAbsoluteConfiguredFolderIsUsed(): void
    {
        $this->assertSame('/srv/backups/dinkycal', TransferStorage::fromConfig('/var/www/tmp', ' /srv/backups/dinkycal/ ')->directory());
        $this->assertSame('D:\\backups', TransferStorage::fromConfig('/var/www/tmp', 'D:\\backups')->directory());
    }

    public function testARelativeConfiguredFolderIsIgnored(): void
    {
        $this->assertSame('/var/www/tmp/dinkycal-transfer', TransferStorage::fromConfig('/var/www/tmp', '../outside')->directory());
    }

    public function testEnsureCreatesTheFolderWithItsProtectionFiles(): void
    {
        $storage = new TransferStorage($this->dir);

        $storage->ensure();

        $this->assertDirectoryExists($this->dir);
        $this->assertStringContainsString('Require all denied', (string) file_get_contents($this->dir . '/.htaccess'));
        $this->assertFileExists($this->dir . '/index.html');
        $this->assertTrue($storage->isWritable());
    }

    /** @return iterable<string, array{string}> */
    public static function refusedNames(): iterable
    {
        yield 'path part' => ['../secret.json'];
        yield 'sub folder' => ['sub/a.json'];
        yield 'backslash' => ['sub\\a.json'];
        yield 'hidden' => ['.htaccess'];
        yield 'php' => ['a.php'];
        yield 'no extension' => ['archive'];
        yield 'leading dash' => ['-a.json'];
        yield 'empty' => [''];
        yield 'NUL byte' => ["a.json\0.php"];
    }

    #[DataProvider('refusedNames')]
    public function testResolveNeverTrustsTheName(string $name): void
    {
        $storage = new TransferStorage($this->dir);
        $storage->ensure();
        file_put_contents($this->dir . '/a.json', '{}');

        $this->assertNull($storage->resolve($name));
        $this->assertFalse($storage->delete($name));
    }

    public function testResolveFindsAnExistingFileOfAKnownType(): void
    {
        $storage = new TransferStorage($this->dir);
        $storage->ensure();
        file_put_contents($this->dir . '/export.ZIP', 'x');

        $this->assertSame($this->dir . '/export.ZIP', $storage->resolve('export.ZIP'));
        $this->assertNull($storage->resolve('missing.json'));
    }

    public function testFilesListsOnlyTheOnesOfKnownTypesNewestFirst(): void
    {
        $storage = new TransferStorage($this->dir);
        $storage->ensure();
        file_put_contents($this->dir . '/old.json', '{}');
        file_put_contents($this->dir . '/new.zip', 'zz');
        file_put_contents($this->dir . '/calendar.ics', 'BEGIN');
        file_put_contents($this->dir . '/notes.txt', 'no');
        touch($this->dir . '/old.json', 1000);
        touch($this->dir . '/new.zip', 3000);
        touch($this->dir . '/calendar.ics', 2000);

        $names = array_column($storage->files(), 'name');

        $this->assertSame(['new.zip', 'calendar.ics', 'old.json'], $names);
    }

    public function testDeleteRemovesAFile(): void
    {
        $storage = new TransferStorage($this->dir);
        $storage->ensure();
        file_put_contents($this->dir . '/a.json', '{}');

        $this->assertTrue($storage->delete('a.json'));
        $this->assertFileDoesNotExist($this->dir . '/a.json');
    }

    public function testNewExportPathsAreUnguessableAndKeepTheirType(): void
    {
        $storage = new TransferStorage($this->dir);

        $first  = $storage->newFilePath('zip');
        $second = $storage->newFilePath('zip');

        $this->assertMatchesRegularExpression('#/dinkycal-export-\d{8}-\d{6}-[0-9a-f]{8}\.zip$#', $first);
        $this->assertNotSame($first, $second);
    }

    public function testAnUploadKeepsOnlyASafeStemOfItsName(): void
    {
        $storage = new TransferStorage($this->dir);

        $path = $storage->newUploadPath('../../Mein Backup (neu)!.JSON', 'json');

        $this->assertSame($this->dir, dirname($path));
        $this->assertMatchesRegularExpression('#/Mein-Backup-neu-[0-9a-f]{8}\.json$#', $path);
        $this->assertMatchesRegularExpression('#/upload-[0-9a-f]{8}\.json$#', $storage->newUploadPath('...', 'json'));
    }

    public function testFormatSize(): void
    {
        $this->assertSame('1 KB', TransferStorage::formatSize(0));
        $this->assertSame('2 KB', TransferStorage::formatSize(2048));
        $this->assertSame('1.5 MB', TransferStorage::formatSize(1572864));
    }
}
