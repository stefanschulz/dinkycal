<?php

/**
 * Zips a directory with its contents at the zip root (what Joomla expects of an extension zip).
 * Shared by package.php (one zip per extension, for development) and release.php (the package).
 *
 * @return int number of files added
 */
function dinkycalZipDirectory(string $source, string $zipPath): int
{
    if (file_exists($zipPath)) {
        unlink($zipPath);
    }

    $zip = new ZipArchive();

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "Could not create zip: {$zipPath}\n");
        exit(1);
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    $fileCount = 0;

    foreach ($iterator as $item) {
        $localPath = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));

        if ($item->isDir()) {
            $zip->addEmptyDir($localPath);
            continue;
        }

        if (basename($localPath) === '.gitkeep') {
            continue;
        }

        $zip->addFile($item->getPathname(), $localPath);
        $fileCount++;
    }

    $zip->close();

    return $fileCount;
}
