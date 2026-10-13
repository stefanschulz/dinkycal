<?php

/**
 * DinkyCal J! release build.
 *
 * Zips the component, the module and both plugins, wraps them with pkg_dinkycal.xml (and
 * LICENSE.txt) into .releases/pkg_dinkycal-<version>.zip and writes the sha256/384/512 files and
 * the update.xml for the update server. The version is read from the component manifest; the
 * package manifest has to carry the same one. Upload the files in .releases/ (zip, hashes,
 * update.xml) to https://www.the-loom.de/extensions/dinkycal/ - see README.md.
 *
 * Usage: php build/release.php
 */

declare(strict_types=1);

require __DIR__ . '/zip.php';

const BASE_URL = 'https://www.the-loom.de/extensions/dinkycal';
const INFO_URL = 'https://www.the-loom.de/dinkycal';

$root     = dirname(__DIR__);
$releases = $root . '/.releases';
$work     = $releases . '/_work';

// --- version: component manifest and package manifest must agree -----------------------------
$component = simplexml_load_file($root . '/extension/com_dinkycal/dinkycal.xml');
$package   = simplexml_load_file($root . '/pkg_dinkycal.xml');
$version   = $component === false ? '' : (string) $component->version;

if ($version === '' || $package === false || (string) $package->version !== $version) {
    fwrite(STDERR, "The <version> of extension/com_dinkycal/dinkycal.xml ({$version}) and pkg_dinkycal.xml ("
        . ($package === false ? 'unreadable' : (string) $package->version) . ") must be the same.\n");
    exit(1);
}

echo "DinkyCal {$version}\n";

// --- fresh work directory ---------------------------------------------------------------------
if (is_dir($work)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($work, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);

    foreach ($it as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir($work);
}

if (!is_dir($work) && !mkdir($work, 0755, true) && !is_dir($work)) {
    fwrite(STDERR, "Could not create {$work}\n");
    exit(1);
}

// --- the extensions named by the package manifest -------------------------------------------
$parts = [];

foreach ($package->files->file as $file) {
    $zipName = (string) $file;
    $dir     = $root . '/extension/' . basename($zipName, '.zip');

    if (!is_dir($dir)) {
        fwrite(STDERR, "pkg_dinkycal.xml lists {$zipName}, but {$dir} does not exist.\n");
        exit(1);
    }

    $count   = dinkycalZipDirectory($dir, $work . '/' . $zipName);
    $parts[] = $zipName;
    echo "  + {$zipName} ({$count} files)\n";
}

// --- the package -------------------------------------------------------------------------------
$archive     = "pkg_dinkycal-{$version}.zip";
$releasePath = "{$releases}/{$archive}";

if (file_exists($releasePath)) {
    unlink($releasePath);
}

$zip = new ZipArchive();

if ($zip->open($releasePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Could not create {$releasePath}\n");
    exit(1);
}

$zip->addFile($root . '/pkg_dinkycal.xml', 'pkg_dinkycal.xml');

// The manifests refer to LICENSE.txt: the repository's LICENSE travels under that name.
if (is_file($root . '/LICENSE')) {
    $zip->addFile($root . '/LICENSE', 'LICENSE.txt');
}

foreach ($parts as $part) {
    $zip->addFile($work . '/' . $part, $part);
}

$zip->close();

echo "  => {$releasePath}\n";

// --- hashes and update.xml -----------------------------------------------------------------------
$hashes = [];

foreach (['sha256', 'sha384', 'sha512'] as $algorithm) {
    $hashes[$algorithm] = hash_file($algorithm, $releasePath);
    file_put_contents("{$releasePath}.{$algorithm}", $hashes[$algorithm] . "\n");
}

$infoUrl = INFO_URL;
$baseUrl = BASE_URL;

$updateXml = <<<XML
<?xml version="1.0" ?>
<updates>
    <update>
        <name>DinkyCal J!</name>
        <description>DinkyCal J! {$version}</description>
        <element>pkg_dinkycal</element>
        <type>package</type>
        <client>site</client>
        <version>{$version}</version>
        <infourl title="DinkyCal J!">{$infoUrl}</infourl>
        <downloads>
            <downloadurl type="full" format="zip">{$baseUrl}/{$archive}</downloadurl>
        </downloads>
        <tags>
            <tag>stable</tag>
        </tags>
        <sha256>{$hashes['sha256']}</sha256>
        <sha384>{$hashes['sha384']}</sha384>
        <sha512>{$hashes['sha512']}</sha512>
        <maintainer>Stefan Schulz</maintainer>
        <maintainerurl>https://www.the-loom.de</maintainerurl>
        <targetplatform name="joomla" version="6\.[0-9]+"/>
        <php_minimum>8.3</php_minimum>
    </update>
</updates>

XML;

file_put_contents("{$releases}/update.xml", $updateXml);

echo "  => {$releases}/update.xml\n";
echo "done\n";
