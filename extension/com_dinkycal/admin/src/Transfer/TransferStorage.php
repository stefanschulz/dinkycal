<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Transfer;

defined('_JEXEC') or die;

/**
 * The server folder for export/import archives: exports saved there instead of downloaded, and
 * (later) archives to import without going through a size-limited browser upload.
 *
 * The folder holds the complete event data, so it is closed to direct web access (.htaccess;
 * Apache only) and every file name carries a random suffix. A folder outside the web root, set
 * in the component options, is the robust choice on servers that ignore .htaccess.
 */
final class TransferStorage
{
    /** Files the folder holds: importable archives and calendar files made by the export. */
    public const EXTENSIONS = ['json', 'zip', 'ics'];

    /** The ones the import can read (an .ics is export-only). */
    public const ARCHIVE_EXTENSIONS = ['json', 'zip'];

    private const HTACCESS = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n";

    public function __construct(private readonly string $directory)
    {
    }

    /**
     * @param string $tmpPath    Joomla's tmp folder; the default location is a subfolder of it.
     * @param string $configured The "transfer_path" component option; used only when absolute.
     */
    public static function fromConfig(string $tmpPath, string $configured): self
    {
        $configured = rtrim(trim($configured), '/\\');

        if ($configured !== '' && (str_starts_with($configured, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $configured))) {
            return new self($configured);
        }

        return new self(rtrim($tmpPath, '/\\') . '/dinkycal-transfer');
    }

    public static function formatSize(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
    }

    public function directory(): string
    {
        return $this->directory;
    }

    /** Creates the folder and its protection files if needed. */
    public function ensure(): void
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('The folder ' . $this->directory . ' could not be created.');
        }

        if (!is_writable($this->directory)) {
            throw new \RuntimeException('The folder ' . $this->directory . ' is not writable.');
        }

        foreach (['.htaccess' => self::HTACCESS, 'index.html' => "<!DOCTYPE html><title></title>\n"] as $name => $content) {
            if (!is_file($this->directory . '/' . $name)) {
                @file_put_contents($this->directory . '/' . $name, $content);
            }
        }
    }

    public function isWritable(): bool
    {
        return is_dir($this->directory) ? is_writable($this->directory) : is_writable(\dirname($this->directory));
    }

    /**
     * @return list<array{name: string, size: int, mtime: int}> Newest first.
     */
    public function files(): array
    {
        $files = [];

        foreach (@scandir($this->directory) ?: [] as $name) {
            if ($this->resolve($name) === null) {
                continue;
            }

            $path    = $this->directory . '/' . $name;
            $files[] = ['name' => $name, 'size' => (int) filesize($path), 'mtime' => (int) filemtime($path)];
        }

        usort($files, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

        return $files;
    }

    /** A fresh, unguessable file path for an export of the given type ("json" or "zip"). */
    public function newFilePath(string $extension): string
    {
        return $this->directory . '/dinkycal-export-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    }

    /**
     * A fresh path for an uploaded archive: the visitor-chosen name only contributes a sanitised
     * stem (so the file stays recognisable), the extension is checked by the caller.
     */
    public function newUploadPath(string $originalName, string $extension): string
    {
        $stem = preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($originalName, PATHINFO_FILENAME));
        $stem = trim(substr((string) $stem, 0, 60), '.-_');

        return $this->directory . '/' . ($stem !== '' ? $stem : 'upload') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    }

    /**
     * The full path of a file in the folder, or null when the name is not a plain archive name
     * (no path parts, only json/zip) or the file does not exist - never trusts the caller's string.
     */
    public function resolve(string $name): ?string
    {
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
            return null;
        }

        if (!\in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
            return null;
        }

        $path = $this->directory . '/' . $name;

        return is_file($path) ? $path : null;
    }

    public function delete(string $name): bool
    {
        $path = $this->resolve($name);

        return $path !== null && @unlink($path);
    }
}
