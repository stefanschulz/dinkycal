<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Transfer;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * Writes everything DinkyCal holds (categories, venues, tags, events - always complete) to one file:
 * a plain JSON file, or a ZIP archive with the same "dinkycal.json" plus the images the events
 * use under "media/<original path>". Relations are expressed with the ids of the export itself
 * (an event's category_id/venue_id/tag_ids point at entries of the same file); the importer maps them.
 */
final class Exporter
{
    public const FORMAT = 'dinkycal-export';

    public const FORMAT_VERSION = 1;

    /** Who wrote the file (optional "generator" of the header, information only - readers ignore it). */
    public const GENERATOR = 'dinkycal-joomla';

    public const JSON_NAME = 'dinkycal.json';

    public const MEDIA_FOLDER = 'media/';
    public const MAP_FOLDER = 'maps/';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $componentVersion,
        private readonly string $rootPath = JPATH_ROOT
    ) {
    }

    /**
     * The images the events reference and what is known about them on disk.
     *
     * @return array{
     *     files: array<string, array{abs: string, size: int}>,
     *     missing: list<string>,
     *     skipped: list<string>,
     *     size: int
     * } files = portable image paths that exist, missing = portable paths without a file,
     *   skipped = values that cannot travel (outside images/, SVG, odd paths), size = bytes of files
     */
    public function inventory(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select('DISTINCT ' . $this->db->quoteName('image'))
                ->from($this->db->quoteName('#__dinkycal_events'))
                ->where($this->db->quoteName('image') . ' <> ' . $this->db->quote(''))
        );

        $imagesDir = realpath($this->rootPath . '/images');
        $result    = ['files' => [], 'missing' => [], 'skipped' => [], 'size' => 0];

        foreach ($this->db->loadColumn() ?: [] as $value) {
            $path = MediaPath::fromImageField((string) $value);

            if ($path === null) {
                $result['skipped'][] = (string) $value;

                continue;
            }

            if (isset($result['files'][$path]) || \in_array($path, $result['missing'], true)) {
                continue;
            }

            $real = $imagesDir === false ? false : realpath($this->rootPath . '/' . $path);

            // realpath() resolves symlinks: a link pointing out of images/ must not be followed.
            if ($real === false || !is_file($real) || !str_starts_with($real, $imagesDir . DIRECTORY_SEPARATOR)) {
                $result['missing'][] = $path;

                continue;
            }

            $size                   = (int) filesize($real);
            $result['files'][$path] = ['abs' => $real, 'size' => $size];
            $result['size']        += $size;
        }

        return $result;
    }

    /**
     * Writes the export to $targetPath.
     *
     * @return array{categories: int, venues: int, tags: int, events: int, images: int, missing: int, skipped: int}
     *
     * @throws \RuntimeException when the file cannot be written or the ZIP extension is missing
     */
    public function export(string $targetPath, bool $withImages): array
    {
        if ($withImages && !class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('The PHP zip extension is not available.');
        }

        $data      = $this->buildData();
        $inventory = $withImages ? $this->inventory() : null;
        $maps      = $this->mapPictures($data['venues'], $withImages);

        if ($inventory !== null) {
            $data['media']         = [];
            $data['media_missing'] = $inventory['missing'];

            foreach ($inventory['files'] as $path => $file) {
                $data['media'][] = [
                    'path'   => $path,
                    'size'   => $file['size'],
                    'sha256' => hash_file('sha256', $file['abs']),
                ];
            }
        }

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );

        if ($inventory === null) {
            if (file_put_contents($targetPath, $json, LOCK_EX) === false) {
                throw new \RuntimeException('The file ' . $targetPath . ' could not be written.');
            }
        } else {
            $this->writeZip($targetPath, $json, $inventory['files'], $maps);
        }

        return [
            'categories' => \count($data['categories']),
            'venues'     => \count($data['venues']),
            'tags'       => \count($data['tags']),
            'events'     => \count($data['events']),
            'images'     => $inventory === null ? 0 : \count($inventory['files']),
            'missing'    => $inventory === null ? 0 : \count($inventory['missing']),
            'skipped'    => $inventory === null ? 0 : \count($inventory['skipped']),
        ];
    }

    /**
     * @return array<string, mixed> The export document without the media section.
     */
    public function buildData(): array
    {
        return [
            'format'            => self::FORMAT,
            'format_version'    => self::FORMAT_VERSION,
            'generator'         => self::GENERATOR,
            'component_version' => $this->componentVersion,
            'exported_at'       => gmdate('Y-m-d\TH:i:s\Z'),
            'categories'        => $this->fetch('#__dinkycal_categories', ['id', 'title', 'alias', 'description', 'published', 'ordering', 'created', 'modified'], ['id', 'published', 'ordering']),
            'venues'            => $this->fetch('#__dinkycal_venues', ['id', 'title', 'alias', 'address', 'description', 'published', 'ordering', 'created', 'modified', 'lat', 'lon', 'map_zoom', 'map_image'], ['id', 'published', 'ordering', 'map_zoom']),
            // Every tag that is not in the trash, used or not - a backup or a move keeps the whole stock.
            // The status of a tag does not travel (the format has none): imported tags are published.
            'tags'              => $this->fetch('#__dinkycal_tags', ['id', 'title', 'alias', 'description'], ['id'], 'alias', 'published <> -2'),
            'events'            => $this->withTagIds($this->fetch(
                '#__dinkycal_events',
                [
                    'id', 'title', 'alias', 'category_id', 'venue_id', 'date_from', 'date_to', 'time_from', 'time_to',
                    'description', 'image', 'location', 'address', 'link', 'notice', 'notice_text', 'tour',
                    'published', 'ordering', 'created', 'modified',
                ],
                ['id', 'category_id', 'venue_id', 'published', 'ordering']
            )),
        ];
    }

    /**
     * Position and map picture of the venues. The picture is named after its place in the archive ("maps/...", next to
     * the event images, so that a reader without this field ignores it) and left out when no archive is written.
     *
     * @param list<array<string, mixed>> $venues changed in place
     *
     * @return array<string, string> entry in the archive => file
     */
    private function mapPictures(array &$venues, bool $withImages): array
    {
        $files = [];

        foreach ($venues as &$venue) {
            foreach (['lat', 'lon'] as $key) {
                $venue[$key] = $venue[$key] === null ? null : (float) $venue[$key];
            }

            $path = (string) $venue['map_image'];
            unset($venue['map_image']);

            if ($withImages && preg_match('#^images/dinkycal/maps/(venue-\d+-[0-9a-f]{8}\.jpg)$#D', $path, $match) === 1
                && is_file($this->rootPath . '/' . $path)) {
                $venue['map_image']                              = self::MAP_FOLDER . $match[1];
                $files[self::MAP_FOLDER . $match[1]] = $this->rootPath . '/' . $path;
            }
        }

        return $files;
    }

    /**
     * Adds to every event the export ids of its tags ("tag_ids", empty for none).
     *
     * @param list<array<string, mixed>> $events
     *
     * @return list<array<string, mixed>>
     */
    private function withTagIds(array $events): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select([$this->db->quoteName('m.event_id'), $this->db->quoteName('m.tag_id')])
                ->from($this->db->quoteName('#__dinkycal_event_tag_map', 'm'))
                ->join('INNER', $this->db->quoteName('#__dinkycal_tags', 't'), $this->db->quoteName('t.id') . ' = ' . $this->db->quoteName('m.tag_id'))
                ->where($this->db->quoteName('t.published') . ' <> -2')
                ->order($this->db->quoteName('m.event_id') . ', ' . $this->db->quoteName('m.tag_id'))
        );

        $byEvent = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            $byEvent[(int) $row['event_id']][] = (int) $row['tag_id'];
        }

        foreach ($events as &$event) {
            $event['tag_ids'] = $byEvent[(int) $event['id']] ?? [];
        }

        return $events;
    }

    /**
     * @param list<string> $columns
     * @param list<string> $intColumns
     *
     * @return list<array<string, mixed>>
     */
    private function fetch(string $table, array $columns, array $intColumns, string $orderBy = 'id', string $where = ''): array
    {
        $query = $this->db->createQuery()
            ->select(array_map([$this->db, 'quoteName'], $columns))
            ->from($this->db->quoteName($table))
            ->order($this->db->quoteName($orderBy));

        if ($where !== '') {
            // $where is one of this class' own constants, never input.
            $query->where($where);
        }

        $this->db->setQuery($query);

        $rows = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            foreach ($intColumns as $column) {
                if ($row[$column] !== null) {
                    $row[$column] = (int) $row[$column];
                }
            }

            // MySQL's "zero" placeholder dates carry no information.
            foreach (['created', 'modified'] as $column) {
                if (isset($row[$column]) && str_starts_with((string) $row[$column], '1000-01-01')) {
                    $row[$column] = null;
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param array<string, array{abs: string, size: int}> $files
     * @param array<string, string>                       $maps  entry in the archive => file
     */
    private function writeZip(string $targetPath, string $json, array $files, array $maps): void
    {
        $zip = new \ZipArchive();

        if ($zip->open($targetPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('The archive ' . $targetPath . ' could not be created.');
        }

        $zip->addFromString(self::JSON_NAME, $json);

        foreach ($files as $path => $file) {
            $entry = self::MEDIA_FOLDER . $path;

            $zip->addFile($file['abs'], $entry);
            // Photos are compressed already; deflating them again only burns CPU.
            $zip->setCompressionName($entry, \ZipArchive::CM_STORE);
        }

        foreach ($maps as $entry => $file) {
            $zip->addFile($file, $entry);
            $zip->setCompressionName($entry, \ZipArchive::CM_STORE);
        }

        // The archive is really written on close(); a false here means e.g. a full disk.
        if (!$zip->close()) {
            @unlink($targetPath);

            throw new \RuntimeException('The archive ' . $targetPath . ' could not be written.');
        }
    }
}
