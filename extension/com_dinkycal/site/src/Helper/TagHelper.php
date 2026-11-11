<?php

namespace Dinkycal\Component\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * The published tags of events on the frontend. An unpublished tag stays on its events in the backend but is
 * never shown here: no badge, no filter.
 */
final class TagHelper
{
    /**
     * @param int[] $eventIds
     *
     * @return array<int, object[]> per event id the tags (id, title, alias), alphabetically
     */
    public static function forEvents(DatabaseInterface $db, array $eventIds): array
    {
        $eventIds = array_values(array_unique(array_filter(array_map('intval', $eventIds))));

        if ($eventIds === []) {
            return [];
        }

        $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('m.event_id'), $db->quoteName('t.id'), $db->quoteName('t.title'), $db->quoteName('t.alias')])
                ->from($db->quoteName('#__dinkycal_event_tag_map', 'm'))
                ->join('INNER', $db->quoteName('#__dinkycal_tags', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.tag_id'))
                ->whereIn($db->quoteName('m.event_id'), $eventIds)
                ->where($db->quoteName('t.published') . ' = 1')
                ->order($db->quoteName('t.title') . ' ASC')
        );

        $tags = [];

        foreach ($db->loadObjectList() ?: [] as $row) {
            $tags[(int) $row->event_id][] = (object) ['id' => (int) $row->id, 'title' => (string) $row->title, 'alias' => (string) $row->alias];
        }

        return $tags;
    }

    /** The id of the published tag with this alias, or 0 - what {dinkycal tag=...} and ?tag=... name a tag by. */
    public static function idByAlias(DatabaseInterface $db, string $alias): int
    {
        $alias = ApplicationHelper::stringURLSafe(trim($alias));

        if ($alias === '') {
            return 0;
        }

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__dinkycal_tags'))
                ->where($db->quoteName('alias') . ' = :alias')
                ->where($db->quoteName('published') . ' = 1')
                ->bind(':alias', $alias)
                ->setLimit(1)
        );

        return (int) $db->loadResult();
    }

    /** The published tag with this id (id, title, alias, description), or null. */
    public static function byId(DatabaseInterface $db, int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'title', 'alias', 'description']))
                ->from($db->quoteName('#__dinkycal_tags'))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('published') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
        );

        return $db->loadObject() ?: null;
    }
}
