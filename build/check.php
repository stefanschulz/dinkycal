<?php

/**
 * DinkyCal J! repository checks, run by CI (.github/workflows/ci.yml) and usable locally.
 *
 *  - the <version> of the five manifests is the same, and CHANGELOG.md has a section for it
 *  - every XML file (manifests, forms, menu item definitions) is well-formed
 *  - every English language file has the same keys as its German counterpart, and the other way round
 *  - the schema update scripts run in order up to the current version, and the install SQL names every table they create
 *
 * Usage: php build/check.php        (exit code 0 = fine, 1 = findings printed to stderr)
 */

declare(strict_types=1);

$root     = dirname(__DIR__);
$findings = [];

$fail = static function (string $message) use (&$findings): void {
    $findings[] = $message;
};

// --- versions ---------------------------------------------------------------------------------
$manifests = [
    'pkg_dinkycal.xml',
    'extension/com_dinkycal/dinkycal.xml',
    'extension/mod_dinkycal/mod_dinkycal.xml',
    'extension/plg_content_dinkycal/dinkycal.xml',
    'extension/plg_finder_dinkycal/dinkycal.xml',
];

$versions = [];

foreach ($manifests as $file) {
    $xml = @simplexml_load_file($root . '/' . $file);

    if ($xml === false) {
        $fail("{$file}: not readable as XML");

        continue;
    }

    $versions[$file] = (string) $xml->version;
}

$unique = array_unique($versions);

if (\count($unique) !== 1) {
    $fail('The manifests disagree on the version: ' . json_encode($versions, JSON_UNESCAPED_SLASHES));
}

$version = (string) reset($unique);

if ($version === '') {
    $fail('No <version> found in the manifests');
} else {
    $changelog = (string) file_get_contents($root . '/CHANGELOG.md');

    if (!preg_match('/^## ' . preg_quote($version, '/') . ' - \d{4}-\d{2}-\d{2}\s*$/m', $changelog)) {
        $fail("CHANGELOG.md has no section '## {$version} - YYYY-MM-DD'");
    }
}

// --- XML --------------------------------------------------------------------------------------
$xmlFiles = new RegexIterator(
    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/extension', FilesystemIterator::SKIP_DOTS)),
    '/\.xml$/i'
);

libxml_use_internal_errors(true);

foreach ($xmlFiles as $file) {
    libxml_clear_errors();

    if (simplexml_load_file($file->getPathname()) === false) {
        $error = libxml_get_last_error();

        $fail(substr($file->getPathname(), \strlen($root) + 1) . ': ' . ($error ? trim($error->message) : 'not well-formed'));
    }
}

// --- language files ---------------------------------------------------------------------------
$keys = static function (string $path): array {
    $found = [];

    foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^([A-Z0-9_]+)\s*=/', $line, $m)) {
            $found[$m[1]] = true;
        }
    }

    return $found;
};

foreach (glob($root . '/extension/*/{,*/}language/en-GB/*.ini', GLOB_BRACE) ?: [] as $english) {
    $german = str_replace(['/en-GB/', 'en-GB.'], ['/de-DE/', 'de-DE.'], $english);
    $short  = substr($english, \strlen($root) + 1);

    if (!is_file($german)) {
        $fail("{$short}: no German counterpart");

        continue;
    }

    $en = $keys($english);
    $de = $keys($german);

    foreach (array_keys(array_diff_key($en, $de)) as $key) {
        $fail("{$short}: {$key} is missing in the German file");
    }

    foreach (array_keys(array_diff_key($de, $en)) as $key) {
        $fail("{$short}: {$key} is missing in the English file");
    }
}

// --- schema scripts ---------------------------------------------------------------------------
$sqlDir  = $root . '/extension/com_dinkycal/admin/sql';
$install = (string) file_get_contents($sqlDir . '/install.mysql.sql');
$created = [];

foreach (glob($sqlDir . '/updates/mysql/*.sql') ?: [] as $script) {
    $scriptVersion = basename($script, '.sql');

    if ($version !== '' && version_compare($scriptVersion, $version, '>')) {
        $fail('An update script is newer than the manifest version: ' . basename($script));
    }

    if (preg_match_all('/CREATE TABLE(?: IF NOT EXISTS)? `(#__[a-z_]+)`/i', (string) file_get_contents($script), $m)) {
        foreach ($m[1] as $table) {
            $created[$table] = basename($script);
        }
    }
}

foreach ($created as $table => $script) {
    if (!str_contains($install, '`' . $table . '`')) {
        $fail("install.mysql.sql does not create {$table} (made by {$script})");
    }
}

// --- result -----------------------------------------------------------------------------------
if ($findings !== []) {
    fwrite(STDERR, \count($findings) . " finding(s):\n - " . implode("\n - ", $findings) . "\n");
    exit(1);
}

echo "DinkyCal {$version}: manifests, XML, language files and schema scripts are consistent.\n";
