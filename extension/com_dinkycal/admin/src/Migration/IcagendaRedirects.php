<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Migration;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Forwards the old iCagenda event URLs to the DinkyCal pages with Joomla's redirect component
 * (#__redirect_links, answered with 301 by the "System - Redirect" plugin once a URL turns out to be a 404).
 *
 * iCagenda's event URLs are `[<menu path>/]<id>-<alias>[/<YYYY-MM-DD-HH-MM>]`; the id and alias are in
 * #__icagenda_events, the DinkyCal event that took their place in #__dinkycal_migration_map (key
 * "<iCagenda id>:<first day>"). The menu paths differ from site to site, so they are detected from the
 * iCagenda menu items (or entered by hand) and the new URLs are built by the site router - whatever the
 * DinkyCal menu item is called. The DinkyCal router answers 404 for an id with another alias, so an old
 * URL never shows an unrelated event.
 *
 * Re-running is safe: a row made here is updated, a row somebody else made (or edited) is left alone.
 * A URL the redirect plugin merely collected (unpublished, no target) is completed.
 */
final class IcagendaRedirects
{
    public const COMMENT = 'DinkyCal: iCagenda migration';

    /** Rows per INSERT. */
    private const CHUNK = 100;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * The menu paths of the iCagenda list/event menu items; '' stands for the site root (home menu item).
     *
     * @return list<string>
     */
    public function detectPrefixes(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['path', 'home', 'link']))
                ->from($this->db->quoteName('#__menu'))
                ->where($this->db->quoteName('client_id') . ' = 0')
                ->where($this->db->quoteName('published') . ' IN (0, 1)')
                ->where($this->db->quoteName('link') . ' LIKE ' . $this->db->quote('index.php?option=com_icagenda%'))
                ->order($this->db->quoteName('lft'))
        );

        $prefixes = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            if (!preg_match('/[?&]view=(list|events?)(&|$)/', (string) $row['link'])) {
                continue;
            }

            $prefixes[] = (int) $row['home'] === 1 ? '' : trim((string) $row['path'], '/');
        }

        return array_values(array_unique($prefixes));
    }

    /**
     * One prefix per line; "/" (or an empty line with other text around it) means the site root.
     *
     * @return list<string>
     */
    public static function parsePrefixes(string $text): array
    {
        $prefixes = [];

        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            // "https://www.example.org/kalender" and "/index.php/kalender/" both mean "kalender".
            $line = (string) preg_replace('#^[a-z][a-z0-9+.-]*://[^/]*#i', '', $line);
            $line = trim((string) preg_replace('#^/?index\.php(?=/|$)#', '', $line), '/');

            $prefixes[] = $line;
        }

        return array_values(array_unique($prefixes));
    }

    /**
     * The published site menu items that show the DinkyCal event list.
     *
     * @return array<int, string> id => "Title (/path)"
     */
    public function listMenuItems(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'title', 'path', 'home']))
                ->from($this->db->quoteName('#__menu'))
                ->where($this->db->quoteName('client_id') . ' = 0')
                ->where($this->db->quoteName('published') . ' = 1')
                ->where($this->db->quoteName('link') . ' LIKE ' . $this->db->quote('index.php?option=com_dinkycal&view=events%'))
                ->order($this->db->quoteName('lft'))
        );

        $items = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            $items[(int) $row['id']] = $row['title'] . ' (/' . ((int) $row['home'] === 1 ? '' : $row['path']) . ')';
        }

        return $items;
    }

    /** Number of events that came from iCagenda (0 = the migration has not run yet). */
    public function migratedEvents(): int
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__dinkycal_migration_map'))
                ->where($this->db->quoteName('source') . ' = ' . $this->db->quote(IcagendaPlanner::SOURCE))
                ->where($this->db->quoteName('source_type') . ' = ' . $this->db->quote('event'))
        );

        return (int) $this->db->loadResult();
    }

    /**
     * Works out the redirect rows; writes nothing.
     *
     * @param list<string>                  $prefixes  menu paths of the old URLs ('' = site root)
     * @param \Closure(int, string): string $eventUrl  public URL of a DinkyCal event from id and alias
     * @param ?string                   $listUrl   public URL of the DinkyCal event list (old list paths forward there), or null
     *
     * @return array{rows: list<array{kind: string, old: string, new: string}>, stats: array<string, int>}
     */
    public function plan(array $prefixes, \Closure $eventUrl, ?string $listUrl, string $today, string $oldBase = ''): array
    {
        $stats = ['source_events' => 0, 'unmapped_events' => 0, 'events' => 0, 'dates' => 0, 'lists' => 0, 'same' => 0, 'shadowed' => 0];
        $rows  = [];

        // An old URL that is also the new one (same id and alias by chance) is served as it is - no row.
        $add = static function (string $kind, string $old, string $new, string $statKey) use (&$rows, &$stats): void {
            if (rtrim((string) parse_url($new, PHP_URL_PATH), '/') === $old) {
                ++$stats['same'];

                return;
            }

            $rows[] = ['kind' => $kind, 'old' => $old, 'new' => $new];
            ++$stats[$statKey];
        };

        $mapped  = $this->mappedEvents();
        $aliases = $this->eventAliases();
        $planner  = new IcagendaPlanner($this->db);
        $urls     = [];
        $segments = static fn (int $id, string $alias): string => $id . ($alias !== '' ? '-' . $alias : '');

        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'alias', 'period', 'dates']))
                ->from($this->db->quoteName('#__icagenda_events'))
                ->order($this->db->quoteName('id'))
        );

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            ++$stats['source_events'];

            $sourceId = (int) $row['id'];
            $targets  = $mapped[$sourceId] ?? [];

            if ($targets === []) {
                ++$stats['unmapped_events'];

                continue;
            }

            $default  = $this->pickDefault($targets, $today);
            $oldAlias = trim((string) $row['alias']);
            $segment  = $segments($sourceId, $oldAlias);

            // The DinkyCal event with the old id and the very same alias answers the old URL itself, so the
            // redirect can never fire: only a hint (typically another date of the same tour).
            if (isset($aliases[$sourceId]) && $aliases[$sourceId] === $oldAlias && !\in_array($sourceId, array_column($targets, 'id'), true)) {
                ++$stats['shadowed'];
            }

            $dates   = [];

            foreach ($planner->urlDates($row) as $day) {
                $dates[$day['stamp']] = $this->pickForDate($targets, $day['date']) ?? $default;
            }

            foreach ($prefixes as $prefix) {
                $base = $oldBase . ($prefix === '' ? '' : '/' . $prefix) . '/' . $segment;

                $add('event', $base, $urls[$default['id']] ??= $eventUrl($default['id'], $default['alias']), 'events');

                foreach ($dates as $stamp => $target) {
                    $add('date', $base . '/' . $stamp, $urls[$target['id']] ??= $eventUrl($target['id'], $target['alias']), 'dates');
                }
            }
        }

        if ($listUrl !== null) {
            $listPath = rtrim((string) parse_url($listUrl, PHP_URL_PATH), '/');

            foreach ($prefixes as $prefix) {
                // The root and a path DinkyCal serves itself (the menu item was switched over) need nothing.
                if ($prefix === '' || str_ends_with($listPath, '/' . $prefix)) {
                    continue;
                }

                $add('list', $oldBase . '/' . $prefix, $listUrl, 'lists');
            }
        }

        return ['rows' => $rows, 'stats' => $stats];
    }

    /**
     * Writes the rows of a plan into #__redirect_links.
     *
     * @param list<array{kind: string, old: string, new: string}> $rows
     *
     * @return array{created: int, updated: int, unchanged: int, kept: int}
     */
    public function apply(array $rows, bool $dryRun): array
    {
        $result = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'kept' => 0];

        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'old_url', 'new_url', 'published', 'header', 'comment']))
                ->from($this->db->quoteName('#__redirect_links'))
        );

        $existing = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            $existing[$row['old_url']] ??= $row;
        }

        $now    = Factory::getDate()->toSql();
        $insert = [];

        foreach ($rows as $row) {
            $current = $existing[$row['old']] ?? null;

            if ($current === null) {
                ++$result['created'];
                $insert[] = $row;
                $existing[$row['old']] = ['new_url' => $row['new'], 'published' => 1, 'header' => 301, 'comment' => self::COMMENT, 'id' => 0];

                continue;
            }

            $ours      = $current['comment'] === self::COMMENT;
            $collected = (int) $current['published'] === 0 && trim((string) $current['new_url']) === '';

            if (!$ours && !$collected) {
                ++$result['kept'];

                continue;
            }

            if ($ours && $current['new_url'] === $row['new'] && (int) $current['published'] === 1 && (int) $current['header'] === 301) {
                ++$result['unchanged'];

                continue;
            }

            ++$result['updated'];

            if (!$dryRun && (int) $current['id'] > 0) {
                $this->update((int) $current['id'], $row['new'], $now);
            }
        }

        if (!$dryRun) {
            foreach (array_chunk($insert, self::CHUNK) as $chunk) {
                $this->insertChunk($chunk, $now);
            }
        }

        return $result;
    }

    /**
     * The DinkyCal events that replaced each iCagenda event, from the migration map; published ones only
     * (an unpublished page would answer 404 anyway).
     *
     * @return array<int, list<array{id: int, alias: string, from: string, to: string}>> iCagenda id => events by date
     */
    private function mappedEvents(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select([
                    $this->db->quoteName('m.source_key'),
                    $this->db->quoteName('e.id'),
                    $this->db->quoteName('e.alias'),
                    $this->db->quoteName('e.date_from'),
                    $this->db->quoteName('e.date_to'),
                ])
                ->from($this->db->quoteName('#__dinkycal_migration_map', 'm'))
                ->join('INNER', $this->db->quoteName('#__dinkycal_events', 'e') . ' ON ' . $this->db->quoteName('e.id') . ' = ' . $this->db->quoteName('m.target_id'))
                ->where($this->db->quoteName('m.source') . ' = ' . $this->db->quote(IcagendaPlanner::SOURCE))
                ->where($this->db->quoteName('m.source_type') . ' = ' . $this->db->quote('event'))
                ->where($this->db->quoteName('e.published') . ' = 1')
                ->order($this->db->quoteName('e.date_from'))
        );

        $mapped = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            $sourceId = (int) strstr((string) $row['source_key'], ':', true);

            if ($sourceId <= 0) {
                continue;
            }

            $mapped[$sourceId][] = [
                'id'    => (int) $row['id'],
                'alias' => (string) $row['alias'],
                'from'  => (string) $row['date_from'],
                'to'    => (string) ($row['date_to'] ?: $row['date_from']),
            ];
        }

        return $mapped;
    }

    /** @return array<int, string> alias of every published DinkyCal event by id: only those answer a URL */
    private function eventAliases(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'alias']))
                ->from($this->db->quoteName('#__dinkycal_events'))
                ->where($this->db->quoteName('published') . ' = 1')
        );

        $aliases = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            $aliases[(int) $row['id']] = (string) $row['alias'];
        }

        return $aliases;
    }

    /** The URL without a date shows the next date of a tour (the last one when all are over). */
    private function pickDefault(array $targets, string $today): array
    {
        foreach ($targets as $target) {
            if ($target['to'] >= $today) {
                return $target;
            }
        }

        return $targets[\count($targets) - 1];
    }

    private function pickForDate(array $targets, string $date): ?array
    {
        foreach ($targets as $target) {
            if ($target['from'] <= $date && $date <= $target['to']) {
                return $target;
            }
        }

        return null;
    }

    private function update(int $id, string $newUrl, string $now): void
    {
        $comment = self::COMMENT;

        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName('#__redirect_links'))
                ->set($this->db->quoteName('new_url') . ' = :new')
                ->set($this->db->quoteName('published') . ' = 1')
                ->set($this->db->quoteName('header') . ' = 301')
                ->set($this->db->quoteName('comment') . ' = :comment')
                ->set($this->db->quoteName('modified_date') . ' = :now')
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':new', $newUrl)
                ->bind(':comment', $comment)
                ->bind(':now', $now)
                ->bind(':id', $id, ParameterType::INTEGER)
        );
        $this->db->execute();
    }

    /** @param list<array{kind: string, old: string, new: string}> $chunk */
    private function insertChunk(array $chunk, string $now): void
    {
        $values = [];

        foreach ($chunk as $row) {
            $values[] = implode(', ', [
                $this->db->quote($row['old']),
                $this->db->quote($row['new']),
                $this->db->quote(''),
                $this->db->quote(self::COMMENT),
                '0',
                '1',
                $this->db->quote($now),
                $this->db->quote($now),
                '301',
            ]);
        }

        $this->db->setQuery(
            $this->db->createQuery()
                ->insert($this->db->quoteName('#__redirect_links'))
                ->columns($this->db->quoteName(['old_url', 'new_url', 'referer', 'comment', 'hits', 'published', 'created_date', 'modified_date', 'header']))
                ->values($values)
        );
        $this->db->execute();
    }
}
