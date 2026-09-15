<?php

/**
 * Zips each extension/<name> directory into dist/<name>.zip, ready for
 * `php cli/joomla.php extension:install --path=...` or upload via the
 * Joomla Extension Manager.
 */

$root       = dirname(__DIR__);
$extRoot    = $root . '/extension';
$distDir    = $root . '/dist';

if (!is_dir($extRoot)) {
    fwrite(STDERR, "Extension source directory not found: {$extRoot}\n");
    exit(1);
}

if (!is_dir($distDir) && !mkdir($distDir, 0777, true) && !is_dir($distDir)) {
    fwrite(STDERR, "Could not create dist directory: {$distDir}\n");
    exit(1);
}

$extensions = array_filter(glob($extRoot . '/*'), 'is_dir');

if (!$extensions) {
    fwrite(STDERR, "No extension directories found under: {$extRoot}\n");
    exit(1);
}

foreach ($extensions as $source) {
    $name    = basename($source);
    $zipPath = $distDir . '/' . $name . '.zip';

    if (file_exists($zipPath)) {
        unlink($zipPath);
    }

    $zip = new ZipArchive();

    if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
        fwrite(STDERR, "Could not create zip: {$zipPath}\n");
        exit(1);
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    $fileCount = 0;

    foreach ($iterator as $item) {
        $localPath = substr($item->getPathname(), strlen($source) + 1);
        $localPath = str_replace('\\', '/', $localPath);

        if ($item->isDir()) {
            $zip->addEmptyDir($localPath);
            continue;
        }

        $zip->addFile($item->getPathname(), $localPath);
        $fileCount++;
    }

    $zip->close();

    echo "Packaged {$fileCount} files into {$zipPath}\n";
}
