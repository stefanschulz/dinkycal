<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;

class VenuesModel extends ListModel
{
    use ListFilterTrait;

    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'alias', 'a.alias',
                'published', 'a.published',
            ];
        }

        parent::__construct($config);
    }

    protected function populateState($ordering = 'a.ordering', $direction = 'asc'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');
        $id .= ':' . $this->getState('filter.check');
        $id .= ':' . $this->getState('filter.events');
        $id .= ':' . $this->getState('filter.picture');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($this->getState('list.select', 'a.*'))
            ->from($db->quoteName('#__dinkycal_venues', 'a'))
            ->select($db->quoteName('uc.name', 'editor'))
            // How many events use the venue (a venue without events can go).
            ->select('(SELECT COUNT(*) FROM ' . $db->quoteName('#__dinkycal_events', 'ev') . ' WHERE ' . $db->quoteName('ev.venue_id')
                . ' = ' . $db->quoteName('a.id') . ') AS ' . $db->quoteName('event_count'))
            ->join('LEFT', $db->quoteName('#__users', 'uc'), $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        $this->applySearchFilter($query, $db, (string) $this->getState('filter.search'));
        $this->applyPublishedFilter($query, $db, (string) $this->getState('filter.published'));

        // "Upcoming" as on the website: a published event that is not over yet.
        $of       = static fn (string $where): string => '(SELECT 1 FROM ' . $db->quoteName('#__dinkycal_events', 'e')
            . ' WHERE ' . $db->quoteName('e.venue_id') . ' = ' . $db->quoteName('a.id') . $where . ')';
        $published = ' AND ' . $db->quoteName('e.published') . ' = 1';
        $upcoming  = $published . ' AND ' . $db->quoteName('e.date_to') . ' >= CURRENT_DATE()';

        match ((string) $this->getState('filter.events')) {
            'upcoming' => $query->where('EXISTS ' . $of($upcoming)),
            'past'     => $query->where('EXISTS ' . $of($published))->where('NOT EXISTS ' . $of($upcoming)),
            'none'     => $query->where('NOT EXISTS ' . $of('')),
            default    => null,
        };

        match ((string) $this->getState('filter.picture')) {
            'with'    => $query->where($db->quoteName('a.map_image') . " <> ''"),
            'without' => $query->where($db->quoteName('a.map_image') . " = ''"),
            default   => null,
        };

        // Check: venues that may be doubles (same name, or the same address).
        $check = (string) $this->getState('filter.check');

        if ($check === 'duplicates') {
            $normA = $this->normalizedTitleSql($db, 'a.title');
            $normB = $this->normalizedTitleSql($db, 'b.title');

            $query->where('EXISTS (SELECT 1 FROM ' . $db->quoteName('#__dinkycal_venues', 'b') . ' WHERE ' . $db->quoteName('b.id') . ' <> ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('b.published') . ' <> -2 AND (' . $normB . ' = ' . $normA
                . ' OR (' . $db->quoteName('a.address') . ' <> ' . $db->quote('') . ' AND LOWER(TRIM(' . $db->quoteName('b.address')
                . ')) = LOWER(TRIM(' . $db->quoteName('a.address') . ')))))');
        }

        $orderCol  = $this->state->get('list.ordering', 'a.ordering');
        $orderDirn = $this->state->get('list.direction', 'ASC');

        // Possible doubles stand next to each other.
        if ($check === 'duplicates') {
            $query->order($this->normalizedTitleSql($db, 'a.title') . ' ASC');
        }

        if ($orderCol) {
            $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));
        }

        return $query;
    }

    /** The same normalisation as VenueHelper::normalizeTitle(), in SQL: lower case, no trailing "(NL)". */
    private function normalizedTitleSql(DatabaseInterface $db, string $column): string
    {
        return 'LOWER(TRIM(REGEXP_REPLACE(' . $db->quoteName($column) . ', ' . $db->quote('\\s*\\([A-Za-z]{2}\\)\\s*$') . ', ' . $db->quote('') . ')))';
    }

    /**
     * The venues to merge, with the number of their events - for the confirmation page.
     *
     * @param int[] $ids
     *
     * @return list<object>
     */
    public function getMergeCandidates(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $db = $this->getDatabase();

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['a.id', 'a.title', 'a.address']))
                ->select('(SELECT COUNT(*) FROM ' . $db->quoteName('#__dinkycal_events', 'ev') . ' WHERE ' . $db->quoteName('ev.venue_id')
                    . ' = ' . $db->quoteName('a.id') . ') AS ' . $db->quoteName('event_count'))
                ->from($db->quoteName('#__dinkycal_venues', 'a'))
                ->whereIn($db->quoteName('a.id'), $ids)
                ->order($db->quoteName('a.title') . ' ASC')
                ->order($db->quoteName('a.id') . ' ASC')
        );

        return $db->loadObjectList() ?: [];
    }
}
