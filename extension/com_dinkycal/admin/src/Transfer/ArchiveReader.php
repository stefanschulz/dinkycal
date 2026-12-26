<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Transfer;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Opens an export file (plain JSON or ZIP archive) for import and validates it. Archives are
 * untrusted input: sizes are capped, the JSON is decoded defensively and nothing in the archive
 * ever decides where a file is written - image entries are looked up by names the importer
 * computes itself from the media manifest (see Importer::restoreMedia()).
 */
final class ArchiveReader
{
    /** Largest dinkycal.json accepted (uncompressed). */
    public const MAX_JSON_BYTES = 64 * 1024 * 1024;

    /** Largest single image accepted. */
    public const MAX_IMAGE_BYTES = 64 * 1024 * 1024;

    /** Most entries a ZIP may hold. */
    public const MAX_ENTRIES = 50000;

    /** @var array<string, mixed> */
    private array $data = [];

    private ?\ZipArchive $zip = null;

    /** @var array<string, array{size: int, sha256: string}> portable image path => manifest data */
    private array $media = [];

    public function __construct(private readonly string $path)
    {
    }

    /**
     * @throws \RuntimeException with a translated message when the file is not a usable export
     */
    public function open(): void
    {
        $head = (string) @file_get_contents($this->path, false, null, 0, 4);

        if (str_starts_with($head, "PK\x03\x04")) {
            $json = $this->readZip();
        } else {
            $size = (int) @filesize($this->path);

            if ($size > self::MAX_JSON_BYTES) {
                throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_TOO_LARGE'));
            }

            $json = (string) @file_get_contents($this->path);
        }

        $this->data = $this->decode($json);
    }

    public function close(): void
    {
        $this->zip?->close();
        $this->zip = null;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    public function hasImages(): bool
    {
        return $this->zip !== null;
    }

    /**
     * Manifest entries whose file really is in the archive.
     *
     * @return array<string, array{size: int, sha256: string}>
     */
    public function media(): array
    {
        return $this->media;
    }

    /**
     * Streams one image of the archive into $targetPath, hashing on the way, and refuses anything
     * larger than the cap no matter what the archive's headers claim.
     *
     * @return string|null The SHA-256 of what was written, or null when the entry is missing/too large.
     */
    public function extractImage(string $portablePath, string $targetPath): ?string
    {
        if ($this->zip === null || !isset($this->media[$portablePath])) {
            return null;
        }

        $stream = $this->zip->getStream(Exporter::MEDIA_FOLDER . $portablePath);
        $out    = $stream === false ? false : @fopen($targetPath, 'wb');

        if ($stream === false || $out === false) {
            if (\is_resource($stream)) {
                fclose($stream);
            }

            return null;
        }

        $hash    = hash_init('sha256');
        $written = 0;

        while (!feof($stream)) {
            $chunk = fread($stream, 1048576);

            if ($chunk === false || $chunk === '') {
                break;
            }

            $written += \strlen($chunk);

            if ($written > self::MAX_IMAGE_BYTES) {
                fclose($stream);
                fclose($out);
                @unlink($targetPath);

                return null;
            }

            hash_update($hash, $chunk);
            fwrite($out, $chunk);
        }

        fclose($stream);
        fclose($out);

        return hash_final($hash);
    }

    /** The bytes of a venue's map picture in the archive, or null when there is none that may be read. */
    public function mapPicture(string $entry): ?string
    {
        if ($this->zip === null || preg_match('#^' . Exporter::MAP_FOLDER . 'venue-\d+-[0-9a-f]{8}\.jpg$#D', $entry) !== 1) {
            return null;
        }

        // One byte more than allowed, so that a larger file is refused by the check of the picture.
        $bytes = $this->zip->getFromName($entry, 1048577);

        return $bytes === false ? null : $bytes;
    }

    private function readZip(): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ZIP_MISSING'));
        }

        $zip = new \ZipArchive();

        if ($zip->open($this->path, \ZipArchive::RDONLY) !== true) {
            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_ZIP'));
        }

        if ($zip->numFiles > self::MAX_ENTRIES) {
            $zip->close();

            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_TOO_LARGE'));
        }

        $stat = $zip->statName(Exporter::JSON_NAME);

        if ($stat === false) {
            $zip->close();

            throw new \RuntimeException(Text::sprintf('COM_DINKYCAL_TRANSFER_ERR_NO_JSON', Exporter::JSON_NAME));
        }

        if ($stat['size'] > self::MAX_JSON_BYTES) {
            $zip->close();

            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_TOO_LARGE'));
        }

        // One byte more than allowed: a header that lies about the size still trips the check.
        $json = $zip->getFromName(Exporter::JSON_NAME, self::MAX_JSON_BYTES + 1);

        if ($json === false || \strlen($json) > self::MAX_JSON_BYTES) {
            $zip->close();

            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_TOO_LARGE'));
        }

        $this->zip = $zip;

        return $json;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $json): array
    {
        // A UTF-8 byte order mark (some editors add one) is not part of the JSON.
        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = substr($json, 3);
        }

        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->close();

            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_JSON'));
        }

        if (!\is_array($data) || ($data['format'] ?? null) !== Exporter::FORMAT) {
            $this->close();

            throw new \RuntimeException(Text::_('COM_DINKYCAL_TRANSFER_ERR_FORMAT'));
        }

        if ((int) ($data['format_version'] ?? 0) < 1 || (int) $data['format_version'] > Exporter::FORMAT_VERSION) {
            $this->close();

            throw new \RuntimeException(Text::sprintf('COM_DINKYCAL_TRANSFER_ERR_VERSION', (int) ($data['format_version'] ?? 0)));
        }

        foreach (['categories', 'venues', 'events'] as $section) {
            if (!isset($data[$section]) || !\is_array($data[$section])) {
                $this->close();

                throw new \RuntimeException(Text::sprintf('COM_DINKYCAL_TRANSFER_ERR_SECTION', $section));
            }
        }

        if ($this->zip !== null) {
            foreach ((array) ($data['media'] ?? []) as $entry) {
                if (!\is_array($entry)) {
                    continue;
                }

                $path = MediaPath::normalize((string) ($entry['path'] ?? ''));
                $sha  = strtolower((string) ($entry['sha256'] ?? ''));

                if ($path === null || !preg_match('/^[0-9a-f]{64}$/', $sha)) {
                    continue;
                }

                if ($this->zip->locateName(Exporter::MEDIA_FOLDER . $path) !== false) {
                    $this->media[$path] = ['size' => (int) ($entry['size'] ?? 0), 'sha256' => $sha];
                }
            }
        }

        return $data;
    }
}
