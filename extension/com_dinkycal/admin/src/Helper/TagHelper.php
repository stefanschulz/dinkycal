<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * The tags of events: the list for the pickers, the assignments of an event (#__dinkycal_event_tag_map)
 * and turning what the event form sends - tag ids and new titles typed in - into tag ids.
 */
final class TagHelper
{
    /** Marks a value of the tag field that is a new title, not an id (what Joomla's fancy select sends). */
    public const NEW_PREFIX = '#new#';

    /**
     * Published tags for the pickers, alphabetically.
     *
     * @param int[] $alwaysInclude tags to offer whatever their state (the ones an event already carries)
     *
     * @return array<int, string> title keyed by id
     */
    public static function options(DatabaseInterface $db, array $alwaysInclude = []): array
    {
        $alwaysInclude = array_values(array_filter(array_map('intval', $alwaysInclude)));

        $query = $db->createQuery()
            ->select([$db->quoteName('id'), $db->quoteName('title'), $db->quoteName('published')])
            ->from($db->quoteName('#__dinkycal_tags'))
            ->order($db->quoteName('title') . ' ASC');

        if ($alwaysInclude === []) {
            $query->where($db->quoteName('published') . ' = 1');
        } else {
            $query->where('(' . $db->quoteName('published') . ' = 1 OR ' . $db->quoteName('id') . ' IN (' . implode(',', $alwaysInclude) . '))');
        }

        $db->setQuery($query);

        $options = [];

        foreach ($db->loadObjectList() ?: [] as $row) {
            $options[(int) $row->id] = (string) $row->title;
        }

        return $options;
    }

    /**
     * Every tag that is not in the trash, for "remove tags" - an unpublished tag can still be on events.
     *
     * @return array<int, string> title keyed by id
     */
    public static function optionsForRemoval(DatabaseInterface $db): array
    {
        $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('id'), $db->quoteName('title')])
                ->from($db->quoteName('#__dinkycal_tags'))
                ->where($db->quoteName('published') . ' <> -2')
                ->order($db->quoteName('title') . ' ASC')
        );

        $options = [];

        foreach ($db->loadObjectList() ?: [] as $row) {
            $options[(int) $row->id] = (string) $row->title;
        }

        return $options;
    }

    /** @return int[] ids of the tags an event carries */
    public static function idsForEvent(DatabaseInterface $db, int $eventId): array
    {
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('tag_id'))
                ->from($db->quoteName('#__dinkycal_event_tag_map'))
                ->where($db->quoteName('event_id') . ' = :id')
                ->bind(':id', $eventId, ParameterType::INTEGER)
        );

        return array_map('intval', $db->loadColumn() ?: []);
    }

    /** Makes the tags of an event exactly these. */
    public static function replaceForEvent(DatabaseInterface $db, int $eventId, array $tagIds): void
    {
        $tagIds = array_values(array_unique(array_filter(array_map('intval', $tagIds))));

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__dinkycal_event_tag_map'))
                ->where($db->quoteName('event_id') . ' = :id')
                ->bind(':id', $eventId, ParameterType::INTEGER)
        );
        $db->execute();

        self::add($db, [$eventId], $tagIds);
    }

    /**
     * Adds these tags to these events, leaving what is there alone.
     *
     * @param int[] $eventIds
     * @param int[] $tagIds
     */
    public static function add(DatabaseInterface $db, array $eventIds, array $tagIds): void
    {
        $eventIds = array_values(array_unique(array_filter(array_map('intval', $eventIds))));
        $tagIds   = array_values(array_unique(array_filter(array_map('intval', $tagIds))));

        if ($eventIds === [] || $tagIds === []) {
            return;
        }

        $rows = [];

        foreach ($eventIds as $eventId) {
            foreach ($tagIds as $tagId) {
                $rows[] = '(' . $eventId . ',' . $tagId . ')';
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            $db->setQuery(
                'INSERT IGNORE INTO ' . $db->quoteName('#__dinkycal_event_tag_map')
                . ' (' . $db->quoteName('event_id') . ', ' . $db->quoteName('tag_id') . ') VALUES ' . implode(',', $chunk)
            );
            $db->execute();
        }
    }

    /**
     * Takes these tags off these events.
     *
     * @param int[] $eventIds
     * @param int[] $tagIds
     */
    public static function remove(DatabaseInterface $db, array $eventIds, array $tagIds): void
    {
        $eventIds = array_values(array_unique(array_filter(array_map('intval', $eventIds))));
        $tagIds   = array_values(array_unique(array_filter(array_map('intval', $tagIds))));

        if ($eventIds === [] || $tagIds === []) {
            return;
        }

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__dinkycal_event_tag_map'))
                ->whereIn($db->quoteName('event_id'), $eventIds)
                ->whereIn($db->quoteName('tag_id'), $tagIds)
        );
        $db->execute();
    }

    /** Gives the tags of an event another event as well ("Save as Copy"). */
    public static function copy(DatabaseInterface $db, int $fromEventId, int $toEventId): void
    {
        self::add($db, [$toEventId], self::idsForEvent($db, $fromEventId));
    }

    /** The normalised alias a tag title stands for - what makes "Jazz", "jazz" and "Jazz!" one tag. */
    public static function aliasFor(string $title): string
    {
        $alias = ApplicationHelper::stringURLSafe(trim($title));

        return trim(str_replace('-', '', $alias)) === '' ? '' : $alias;
    }

    /** The id of the tag with this alias, whatever its state, or 0. */
    public static function idByAlias(DatabaseInterface $db, string $alias): int
    {
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__dinkycal_tags'))
                ->where($db->quoteName('alias') . ' = :alias')
                ->bind(':alias', $alias)
                ->setLimit(1)
        );

        return (int) $db->loadResult();
    }

    /**
     * Turns what the tag field of the event form sent into tag ids: a number is a tag that has to exist, a value
     * with the "new" prefix is a title - found by its alias, or created when the user may create tags.
     *
     * @param array<int|string, mixed> $values
     * @param callable                 $newTable  returns a new, empty TagTable
     *
     * @return array{ids: int[], created: int, skipped: int}
     */
    public static function resolve(DatabaseInterface $db, array $values, bool $mayCreate, bool $mayPublish, callable $newTable): array
    {
        $ids     = [];
        $created = 0;
        $skipped = 0;

        foreach ($values as $value) {
            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            if (str_starts_with($value, self::NEW_PREFIX)) {
                $title = mb_substr(trim(substr($value, \strlen(self::NEW_PREFIX))), 0, 255);
                $alias = self::aliasFor($title);

                if ($title === '' || $alias === '') {
                    $skipped++;

                    continue;
                }

                $id = self::idByAlias($db, $alias);

                if ($id === 0 && $mayCreate) {
                    $table = $newTable();

                    $table->bind(['title' => $title, 'alias' => $alias, 'description' => '', 'published' => $mayPublish ? 1 : 0]);

                    try {
                        if ($table->check() && $table->store()) {
                            $id = (int) $table->id;
                            $created++;
                        }
                    } catch (\Exception) {
                        $id = 0;
                    }
                }

                if ($id > 0) {
                    $ids[] = $id;
                } else {
                    $skipped++;
                }

                continue;
            }

            if (ctype_digit($value) && (int) $value > 0) {
                $id = (int) $value;

                $db->setQuery(
                    $db->createQuery()
                        ->select('1')
                        ->from($db->quoteName('#__dinkycal_tags'))
                        ->where($db->quoteName('id') . ' = :id')
                        ->bind(':id', $id, ParameterType::INTEGER)
                );

                if ($db->loadResult()) {
                    $ids[] = $id;
                } else {
                    $skipped++;
                }

                continue;
            }

            $skipped++;
        }

        return ['ids' => array_values(array_unique($ids)), 'created' => $created, 'skipped' => $skipped];
    }
}
