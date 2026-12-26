<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Transfer;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TagHelper;
use Dinkycal\Component\Dinkycal\Administrator\Helper\MapPictureHelper;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;

/**
 * Applies an export (see Exporter) to this site. It only ever ADDS: a category or tag with the same alias,
 * a venue with the same name and address, or an event with the same title and dates is taken to be
 * the one already here and is left alone, so importing the same file twice - or a file from this
 * very site - creates nothing new. Everything read from the file is validated and re-filtered as
 * if it came from a form; images are restored under their original path unless a different file is
 * already there, in which case the new one gets a name derived from its checksum.
 *
 * With $dryRun nothing is written (not even images), but everything is checked, so the result says
 * what a real run would do - including damaged or oversized images.
 */
final class Importer
{
    /** @var array<string, array{status: string, path: ?string, reason: string}> */
    private array $media = [];

    private int $virtualId = 0;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MVCFactoryInterface $factory,
        private readonly string $workDir,
        private readonly string $rootPath = JPATH_ROOT
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function apply(ArchiveReader $archive, bool $dryRun): array
    {
        $data = $archive->data();

        $result = [
            'dry_run'            => $dryRun,
            'source'             => [
                'component_version' => (string) ($data['component_version'] ?? ''),
                'exported_at'       => (string) ($data['exported_at'] ?? ''),
                'categories'        => \count($data['categories']),
                'venues'            => \count($data['venues']),
                'tags'              => \count($data['tags'] ?? []),
                'events'            => \count($data['events']),
                'has_images'        => $archive->hasImages(),
            ],
            'categories_created' => 0,
            'categories_reused'  => 0,
            'venues_created'     => 0,
            'venues_reused'      => 0,
            'tags_created'       => 0,
            'tags_reused'        => 0,
            'event_tags_added'   => 0,
            'events_created'     => 0,
            'events_existing'    => 0,
            'images_written'     => 0,
            'images_identical'   => 0,
            'images_renamed'     => 0,
            'images_failed'      => 0,
            'images_unavailable' => 0,
            'errors'             => [],
            'warnings'           => [],
        ];

        $this->media = [];

        $categoryIds = $this->importCategories($data['categories'], $dryRun, $result);
        $venueIds    = $this->importVenues($data['venues'], $archive, $dryRun, $result);
        $tagIds      = $this->importTags(\is_array($data['tags'] ?? null) ? $data['tags'] : [], $dryRun, $result);
        $known       = $this->loadEventKeys();

        foreach ($data['events'] as $row) {
            $id    = \is_array($row) ? (int) ($row['id'] ?? 0) : 0;
            $title = \is_array($row) ? trim((string) ($row['title'] ?? '')) : '';

            try {
                if (!\is_array($row)) {
                    throw new \RuntimeException('Not an event record.');
                }

                $this->importEvent($row, $categoryIds, $venueIds, $tagIds, $known, $archive, $dryRun, $result);
            } catch (\Throwable $e) {
                $result['errors'][] = ['id' => $id, 'title' => $title, 'detail' => $e->getMessage()];
            }
        }

        return $result;
    }

    /**
     * @param array<int, mixed> $rows
     *
     * @return array<int, int> export id => local id (negative in a dry run for new records)
     */
    private function importCategories(array $rows, bool $dryRun, array &$result): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'alias']))
                ->from($this->db->quoteName('#__dinkycal_categories'))
        );

        $byAlias = [];

        foreach ($this->db->loadAssocList() ?: [] as $existing) {
            $byAlias[mb_strtolower((string) $existing['alias'])] = (int) $existing['id'];
        }

        $ids = [];

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $exportId = (int) ($row['id'] ?? 0);
            $title    = mb_substr(trim((string) ($row['title'] ?? '')), 0, 255);

            if ($title === '') {
                $this->warn($result, 'category_skipped', $exportId, '', '');

                continue;
            }

            $alias = trim((string) ($row['alias'] ?? '')) !== '' ? (string) $row['alias'] : $title;
            $alias = mb_substr(ApplicationHelper::stringURLSafe($alias), 0, 255);
            $key   = mb_strtolower($alias);

            if (isset($byAlias[$key])) {
                $ids[$exportId] = $byAlias[$key];
                ++$result['categories_reused'];

                continue;
            }

            ++$result['categories_created'];

            if ($dryRun) {
                $ids[$exportId] = $byAlias[$key] = --$this->virtualId;

                continue;
            }

            try {
                $table = $this->factory->createTable('Category', 'Administrator');
                $table->bind([
                    'title'       => $title,
                    'alias'       => $alias,
                    'description' => ComponentHelper::filterText((string) ($row['description'] ?? '')),
                    'published'   => $this->state($row['published'] ?? 0),
                    'ordering'    => (int) ($row['ordering'] ?? 0),
                ]);
                $this->store($table);
                $ids[$exportId] = $byAlias[$key] = (int) $table->id;
            } catch (\Throwable $e) {
                --$result['categories_created'];
                $result['errors'][] = ['id' => $exportId, 'title' => $title, 'detail' => $e->getMessage()];
            }
        }

        return $ids;
    }

    /**
     * @param array<int, mixed> $rows
     *
     * @return array<int, int> export id => local id (negative in a dry run for new records)
     */
    private function importVenues(array $rows, ArchiveReader $archive, bool $dryRun, array &$result): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'title', 'address']))
                ->from($this->db->quoteName('#__dinkycal_venues'))
        );

        $byName = [];

        foreach ($this->db->loadAssocList() ?: [] as $existing) {
            $byName[$this->venueKey((string) $existing['title'], (string) $existing['address'])] = (int) $existing['id'];
        }

        $ids = [];

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $exportId = (int) ($row['id'] ?? 0);
            $title    = mb_substr(trim((string) ($row['title'] ?? '')), 0, 255);
            $address  = mb_substr(trim((string) ($row['address'] ?? '')), 0, 255);

            if ($title === '') {
                $this->warn($result, 'venue_skipped', $exportId, '', '');

                continue;
            }

            $key = $this->venueKey($title, $address);

            if (isset($byName[$key])) {
                $ids[$exportId] = $byName[$key];
                ++$result['venues_reused'];

                continue;
            }

            ++$result['venues_created'];

            if ($dryRun) {
                $ids[$exportId] = $byName[$key] = --$this->virtualId;

                continue;
            }

            try {
                $table = $this->factory->createTable('Venue', 'Administrator');
                $table->bind([
                    'title'       => $title,
                    'alias'       => mb_substr(trim((string) ($row['alias'] ?? '')), 0, 255),
                    'address'     => $address,
                    'description' => ComponentHelper::filterText((string) ($row['description'] ?? '')),
                    'published'   => $this->state($row['published'] ?? 0),
                    'ordering'    => (int) ($row['ordering'] ?? 0),
                ] + $this->position($row));
                $this->store($table);
                $ids[$exportId] = $byName[$key] = (int) $table->id;
                $this->restoreMapPicture($archive, (string) ($row['map_image'] ?? ''), $table, $result);
            } catch (\Throwable $e) {
                --$result['venues_created'];
                $result['errors'][] = ['id' => $exportId, 'title' => $title, 'detail' => $e->getMessage()];
            }
        }

        return $ids;
    }

    /**
     * Tags are found by their alias (made from the title when the file has none); the ones this site lacks are
     * created, published. A tag of the file is never allowed to change one that is here.
     *
     * @param array<int, mixed> $rows
     *
     * @return array<int, int> export id => local id (negative in a dry run for new records)
     */
    private function importTags(array $rows, bool $dryRun, array &$result): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'alias']))
                ->from($this->db->quoteName('#__dinkycal_tags'))
        );

        $byAlias = [];

        foreach ($this->db->loadAssocList() ?: [] as $existing) {
            $byAlias[mb_strtolower((string) $existing['alias'])] = (int) $existing['id'];
        }

        $ids = [];

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $exportId = (int) ($row['id'] ?? 0);
            $title    = mb_substr(trim((string) ($row['title'] ?? '')), 0, 255);
            $alias    = trim((string) ($row['alias'] ?? '')) !== '' ? (string) $row['alias'] : $title;
            $alias    = mb_substr(TagHelper::aliasFor($alias), 0, 255);

            if ($alias === '') {
                $this->warn($result, 'tag_skipped', $exportId, $title, '');

                continue;
            }

            $key = mb_strtolower($alias);

            if (isset($byAlias[$key])) {
                $ids[$exportId] = $byAlias[$key];
                ++$result['tags_reused'];

                continue;
            }

            ++$result['tags_created'];

            if ($dryRun) {
                $ids[$exportId] = $byAlias[$key] = --$this->virtualId;

                continue;
            }

            try {
                $table = $this->factory->createTable('Tag', 'Administrator');
                $table->bind([
                    'title'       => $title !== '' ? $title : $alias,
                    'alias'       => $alias,
                    // Shown as plain text (escaped, line breaks kept) on the tag's page.
                    'description' => trim(strip_tags((string) ($row['description'] ?? ''))),
                    'published'   => 1,
                ]);
                $this->store($table);
                $ids[$exportId] = $byAlias[$key] = (int) $table->id;
            } catch (\Throwable $e) {
                --$result['tags_created'];
                $result['errors'][] = ['id' => $exportId, 'title' => $title, 'detail' => $e->getMessage()];
            }
        }

        return $ids;
    }

    /** @return array<string, true> */
    private function loadEventKeys(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['title', 'date_from', 'date_to', 'time_from', 'venue_id', 'location']))
                ->from($this->db->quoteName('#__dinkycal_events'))
        );

        $keys = [];

        foreach ($this->db->loadAssocList() ?: [] as $existing) {
            $keys[$this->eventKey(
                (string) $existing['title'],
                (string) $existing['date_from'],
                (string) $existing['date_to'],
                $existing['time_from'],
                (int) $existing['venue_id'],
                (string) $existing['location']
            )] = true;
        }

        return $keys;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, int>      $categoryIds
     * @param array<int, int>      $venueIds
     * @param array<int, int>      $tagIds
     * @param array<string, true>  $known
     */
    private function importEvent(array $row, array $categoryIds, array $venueIds, array $tagIds, array &$known, ArchiveReader $archive, bool $dryRun, array &$result): void
    {
        $id    = (int) ($row['id'] ?? 0);
        $title = mb_substr(trim((string) ($row['title'] ?? '')), 0, 255);

        if ($title === '') {
            throw new \RuntimeException('The event has no title.');
        }

        $dateFrom = $this->date($row['date_from'] ?? null);

        if ($dateFrom === null) {
            throw new \RuntimeException('The start date is missing or not a valid YYYY-MM-DD date.');
        }

        $dateTo = $this->date($row['date_to'] ?? null) ?? $dateFrom;

        if ($dateTo < $dateFrom) {
            throw new \RuntimeException('The end date lies before the start date.');
        }

        $timeFrom = $this->time($row['time_from'] ?? null, $id, $title, $result);
        $timeTo   = $this->time($row['time_to'] ?? null, $id, $title, $result);

        $categoryId = null;
        $venueId    = null;

        if (($row['category_id'] ?? null) !== null) {
            $categoryId = $categoryIds[(int) $row['category_id']] ?? null;

            if ($categoryId === null) {
                $this->warn($result, 'category_unknown', $id, $title, (string) $row['category_id']);
            }
        }

        if (($row['venue_id'] ?? null) !== null) {
            $venueId = $venueIds[(int) $row['venue_id']] ?? null;

            if ($venueId === null) {
                $this->warn($result, 'venue_unknown', $id, $title, (string) $row['venue_id']);
            }
        }

        // The tags of the event, by their ids in the file; ones the file does not define are reported and left out.
        $eventTags = [];

        foreach ((array) ($row['tag_ids'] ?? []) as $tagExportId) {
            $local = \is_int($tagExportId) || (\is_string($tagExportId) && ctype_digit($tagExportId)) ? ($tagIds[(int) $tagExportId] ?? null) : null;

            if ($local === null) {
                $this->warn($result, 'tag_unknown', $id, $title, (string) (\is_scalar($tagExportId) ? $tagExportId : ''));

                continue;
            }

            $eventTags[$local] = $local;
        }

        $location = mb_substr(trim((string) ($row['location'] ?? '')), 0, 255);
        $key      = $this->eventKey($title, $dateFrom, $dateTo, $timeFrom, $venueId !== null ? $venueId : 0, $location);

        if (isset($known[$key])) {
            ++$result['events_existing'];

            return;
        }

        $link = trim((string) ($row['link'] ?? ''));

        if ($link !== '' && (!preg_match('#^https?://#i', $link) || filter_var($link, FILTER_VALIDATE_URL) === false || mb_strlen($link) > 500)) {
            $this->warn($result, 'link_dropped', $id, $title, $link);
            $link = '';
        }

        $notice = (string) ($row['notice'] ?? '');

        if ($notice !== '' && !\in_array($notice, ['cancelled', 'soldout', 'changed'], true)) {
            $this->warn($result, 'notice_dropped', $id, $title, $notice);
            $notice = '';
        }

        $image = $this->resolveImage((string) ($row['image'] ?? ''), $id, $title, $archive, $dryRun, $result);

        $fields = [
            'title'       => $title,
            'alias'       => mb_substr(trim((string) ($row['alias'] ?? '')), 0, 255),
            'category_id' => $categoryId !== null && $categoryId > 0 ? $categoryId : null,
            'venue_id'    => $venueId !== null && $venueId > 0 ? $venueId : null,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'time_from'   => $timeFrom,
            'time_to'     => $timeTo,
            'description' => ComponentHelper::filterText((string) ($row['description'] ?? '')),
            'image'       => $image,
            'location'    => $location,
            'address'     => mb_substr(trim((string) ($row['address'] ?? '')), 0, 255),
            'link'        => $link,
            'notice'      => $notice,
            'notice_text' => $notice === '' ? '' : mb_substr(trim(strip_tags((string) ($row['notice_text'] ?? ''))), 0, 100),
            // A tour is only a shared key: keep it when it looks like one, so tours survive the move.
            'tour'        => preg_match('/^[A-Za-z0-9]{1,32}$/D', (string) ($row['tour'] ?? '')) ? (string) $row['tour'] : '',
            'published'   => $this->state($row['published'] ?? 0),
            'ordering'    => (int) ($row['ordering'] ?? 0),
        ];

        foreach (['created', 'modified'] as $stamp) {
            $value = $this->dateTime($row[$stamp] ?? null);

            if ($value !== null) {
                $fields[$stamp] = $value;
            }
        }

        if (!$dryRun) {
            $this->db->transactionStart();

            try {
                $table = $this->factory->createTable('Event', 'Administrator');
                $table->bind($fields);
                $this->store($table);

                // Tags only ever go onto events this import adds, never onto ones that were already here.
                TagHelper::add($this->db, [(int) $table->id], array_filter($eventTags, static fn (int $tag): bool => $tag > 0));
                $this->db->transactionCommit();
            } catch (\Throwable $e) {
                $this->db->transactionRollback();

                throw $e;
            }
        }

        $known[$key] = true;
        ++$result['events_created'];
        $result['event_tags_added'] += \count($eventTags);
    }

    /**
     * Decides what ends up in an event's image field: only a safe path below images/ (with the
     * media manager's width/height suffix when it has the expected shape), restored from the archive
     * where needed. Returns '' when the image cannot be used.
     */
    private function resolveImage(string $value, int $id, string $title, ArchiveReader $archive, bool $dryRun, array &$result): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        $path = MediaPath::fromImageField($value);

        if ($path === null) {
            $this->warn($result, 'image_dropped', $id, $title, $value);

            return '';
        }

        $suffix = '';
        $hash   = strpos($value, '#');

        if ($hash !== false && preg_match('/^#joomlaImage:\/\/[A-Za-z0-9_-]+\/[\p{L}\p{N}_ .,()+@=\/-]+\?width=\d+&height=\d+$/u', substr($value, $hash))) {
            $suffix = substr($value, $hash);
        }

        $restored = $archive->hasImages() ? $this->restoreImage($archive, $path, $dryRun, $result) : ['status' => 'absent', 'path' => null, 'reason' => ''];

        if ($restored['status'] === 'failed') {
            $this->warn($result, 'image_dropped', $id, $title, $path . ' (' . $restored['reason'] . ')');

            return '';
        }

        if ($restored['status'] === 'renamed') {
            $this->warn($result, 'image_renamed', $id, $title, $path . ' → ' . $restored['path']);

            return (string) $restored['path'];
        }

        // Written, identical to what is here, or not part of the archive: it is there afterwards
        // only if it was written or already on disk.
        if ($restored['status'] === 'absent' && !is_file($this->rootPath . '/' . $path)) {
            ++$result['images_unavailable'];
            $this->warn($result, 'image_unavailable', $id, $title, $path);
        }

        return $path . $suffix;
    }

    /**
     * @return array{status: string, path: ?string, reason: string} status is written, identical,
     *         renamed, failed or absent (not in the archive)
     */
    private function restoreImage(ArchiveReader $archive, string $path, bool $dryRun, array &$result): array
    {
        if (isset($this->media[$path])) {
            return $this->media[$path];
        }

        if (!isset($archive->media()[$path])) {
            return $this->media[$path] = ['status' => 'absent', 'path' => null, 'reason' => ''];
        }

        $fail = function (string $reason) use ($path, &$result): array {
            ++$result['images_failed'];

            return $this->media[$path] = ['status' => 'failed', 'path' => null, 'reason' => $reason];
        };

        $imagesDir = realpath($this->rootPath . '/images');

        if ($imagesDir === false) {
            return $fail('no images folder');
        }

        $tmp = $this->workDir . '/import-' . bin2hex(random_bytes(6)) . '.tmp';
        $sha = $archive->extractImage($path, $tmp);

        try {
            if ($sha === null) {
                return $fail('unreadable or too large');
            }

            if ($sha !== $archive->media()[$path]['sha256']) {
                return $fail('checksum mismatch');
            }

            if (@getimagesize($tmp) === false) {
                return $fail('not a valid image');
            }

            $target = $this->rootPath . '/' . $path;
            $final  = $path;

            if (is_file($target)) {
                if (!$this->isInside($target, $imagesDir)) {
                    return $fail('outside the images folder');
                }

                if (hash_file('sha256', $target) === $sha) {
                    ++$result['images_identical'];

                    return $this->media[$path] = ['status' => 'identical', 'path' => $path, 'reason' => ''];
                }

                // A different file is already there - never overwrite, keep both.
                $info   = pathinfo($path);
                $final  = $info['dirname'] . '/' . $info['filename'] . '-' . substr($sha, 0, 8) . '.' . $info['extension'];
                $target = $this->rootPath . '/' . $final;

                if (MediaPath::normalize($final) === null) {
                    return $fail('unusable file name');
                }

                if (is_file($target)) {
                    if (hash_file('sha256', $target) === $sha) {
                        ++$result['images_identical'];

                        return $this->media[$path] = ['status' => 'renamed', 'path' => $final, 'reason' => ''];
                    }

                    return $fail('name collision');
                }
            }

            // The folder the file goes to (or the nearest one that exists) must really lie in images/.
            $folder = \dirname($target);

            while (!is_dir($folder) && \dirname($folder) !== $folder) {
                $folder = \dirname($folder);
            }

            if (!$this->isInside($folder . '/x', $imagesDir)) {
                return $fail('outside the images folder');
            }

            if (!$dryRun) {
                $dir = \dirname($target);

                if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                    return $fail('folder could not be created');
                }

                if (!@rename($tmp, $target) && !(@copy($tmp, $target) && @unlink($tmp))) {
                    return $fail('file could not be written');
                }

                @chmod($target, 0644);
            }

            $status = $final === $path ? 'written' : 'renamed';

            ++$result[$status === 'written' ? 'images_written' : 'images_renamed'];

            return $this->media[$path] = ['status' => $status, 'path' => $final, 'reason' => ''];
        } finally {
            @unlink($tmp);
        }
    }

    /** True when $path (a file, which may not exist yet) lies below $directory after resolving links. */
    private function isInside(string $path, string $directory): bool
    {
        $real = realpath(\dirname($path));

        return $real !== false && ($real === $directory || str_starts_with($real . DIRECTORY_SEPARATOR, $directory . DIRECTORY_SEPARATOR));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{lat?: float, lon?: float, map_zoom?: int|null} empty unless the row has a position that is one
     */
    private function position(array $row): array
    {
        $lat  = $row['lat'] ?? null;
        $lon  = $row['lon'] ?? null;
        $zoom = $row['map_zoom'] ?? null;

        if (!is_numeric($lat) || !is_numeric($lon) || abs((float) $lat) > 90 || abs((float) $lon) > 180) {
            return [];
        }

        return [
            'lat'      => (float) $lat,
            'lon'      => (float) $lon,
            'map_zoom' => is_numeric($zoom) && $zoom >= 0 && $zoom <= 19 ? (int) $zoom : null,
        ];
    }

    /** Only for a venue the import has just created: an existing one is never changed. */
    private function restoreMapPicture(ArchiveReader $archive, string $entry, object $table, array &$result): void
    {
        if ($entry === '' || !$archive->hasImages()) {
            return;
        }

        $bytes   = $archive->mapPicture($entry);
        $picture = $bytes === null ? null : MapPictureHelper::decode('data:image/jpeg;base64,' . base64_encode($bytes));

        if ($picture === null) {
            $this->warn($result, 'map_picture', (int) $table->id, (string) $table->title, $entry);

            return;
        }

        $table->map_image = MapPictureHelper::store((int) $table->id, $picture);
        $this->store($table);
    }

    private function venueKey(string $title, string $address): string
    {
        return mb_strtolower(trim($title)) . '|' . mb_strtolower(trim($address));
    }

    /**
     * What makes an event "the same one": title, dates, start time, venue and location text. The
     * venue and location keep two shows of the same name and time at different places apart.
     */
    private function eventKey(string $title, string $dateFrom, string $dateTo, mixed $timeFrom, int $venueId, string $location): string
    {
        return mb_strtolower(trim($title)) . '|' . $dateFrom . '|' . $dateTo . '|' . substr((string) $timeFrom, 0, 5)
            . '|' . $venueId . '|' . mb_strtolower(trim($location));
    }

    private function state(mixed $value): int
    {
        return \in_array((int) $value, [0, 1, -2], true) ? (int) $value : 0;
    }

    private function date(mixed $value): ?string
    {
        if (!\is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $value;
    }

    private function dateTime(mixed $value): ?string
    {
        if (!\is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2}) ([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $value;
    }

    private function time(mixed $value, int $id, string $title, array &$result): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (\is_string($value) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $value, $m)) {
            return $m[1] . ':' . $m[2] . ':' . ($m[4] ?? '00');
        }

        $this->warn($result, 'time_dropped', $id, $title, (string) (\is_scalar($value) ? $value : ''));

        return null;
    }

    private function warn(array &$result, string $code, int $id, string $title, string $detail): void
    {
        $result['warnings'][$code][] = ['id' => $id, 'title' => $title, 'detail' => $detail];
    }

    private function store(object $table): void
    {
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException($table->getError() ?: 'Could not store the record.');
        }
    }
}
