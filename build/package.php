<?php

/**
 * Development build: zips each extension/<name> directory into dist/<name>.zip, ready for
 * `php cli/joomla.php extension:install --path=...` or upload via the Joomla Extension Manager.
 * The release (one package with all four extensions) is built by release.php.
 */

require __DIR__ . '/zip.php';

$root    = dirname(__DIR__);
$extRoot = $root . '/extension';
$distDir = $root . '/dist';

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
    $name      = basename($source);
    $zipPath   = $distDir . '/' . $name . '.zip';
    $fileCount = dinkycalZipDirectory($source, $zipPath);

    echo "Packaged {$fileCount} files into {$zipPath}\n";
}
