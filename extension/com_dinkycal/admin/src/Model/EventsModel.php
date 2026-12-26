<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TagHelper;
use Dinkycal\Component\Dinkycal\Administrator\Helper\TourHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

class EventsModel extends ListModel
{
    use ListFilterTrait;

    /** The sort orders offered in the list and in the component options ("column direction"). */
    public const SORT_ORDERS = [
        'a.published ASC', 'a.published DESC',
        'a.title ASC', 'a.title DESC',
        'a.date_from ASC', 'a.date_from DESC',
        'a.tour ASC', 'a.tour DESC',
        'a.id ASC', 'a.id DESC',
    ];

    public const DEFAULT_SORT_ORDER = 'a.id DESC';

    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'category_id', 'a.category_id',
                'date_from', 'a.date_from',
                'published', 'a.published',
                'venue_id', 'a.venue_id',
                'tour', 'a.tour',
                'tag',
            ];
        }

        parent::__construct($config);
    }

    /**
     * The sort order a fresh list starts with: the component option, or newest first (highest id).
     *
     * @return array{0: string, 1: string} column and direction
     */
    private function defaultSortOrder(): array
    {
        $order = (string) ComponentHelper::getParams('com_dinkycal')->get('default_ordering', self::DEFAULT_SORT_ORDER);

        if (!\in_array($order, self::SORT_ORDERS, true)) {
            $order = self::DEFAULT_SORT_ORDER;
        }

        return explode(' ', $order, 2);
    }

    protected function populateState($ordering = null, $direction = null): void
    {
        [$defaultOrdering, $defaultDirection] = $this->defaultSortOrder();

        parent::populateState($defaultOrdering, strtolower($defaultDirection));
    }

    /**
     * The sort selector of a fresh list shows the default order, not just the first form default.
     */
    protected function loadFormData()
    {
        $data = parent::loadFormData();

        if (!isset($data->list['fullordering'])) {
            $list                 = (array) ($data->list ?? []);
            $list['fullordering'] = implode(' ', $this->defaultSortOrder());
            $data->list           = $list;
        }

        return $data;
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');
        $id .= ':' . $this->getState('filter.category_id');
        $id .= ':' . $this->getState('filter.venue_id');
        $id .= ':' . $this->getState('filter.tour');
        $id .= ':' . $this->getState('filter.tag');
        $id .= ':' . $this->getState('filter.datefrom');
        $id .= ':' . $this->getState('filter.dateto');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($this->getState('list.select', 'a.*'))
            ->select($db->quoteName('c.title', 'category_title'))
            ->select($db->quoteName('uc.name', 'editor'))
            ->select($db->quoteName('v.title', 'venue_title'))
            // Size of the event's tour (0 = not part of one), for the badge in the list.
            ->select('(CASE WHEN ' . $db->quoteName('a.tour') . ' = ' . $db->quote('') . ' THEN 0 ELSE (SELECT COUNT(*) FROM '
                . $db->quoteName('#__dinkycal_events', 't') . ' WHERE ' . $db->quoteName('t.tour') . ' = ' . $db->quoteName('a.tour') . ') END) AS '
                . $db->quoteName('tour_size'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'))
            ->join('LEFT', $db->quoteName('#__users', 'uc'), $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        $this->applyEventSearch($query, $db, (string) $this->getState('filter.search'));
        $this->applyPublishedFilter($query, $db, (string) $this->getState('filter.published'));

        // Venue: one venue, "any" (has a venue) or "none" (only a free-text place).
        $venue = (string) $this->getState('filter.venue_id');

        if ($venue === 'none') {
            $query->where($db->quoteName('a.venue_id') . ' IS NULL');
        } elseif ($venue === 'any') {
            $query->where($db->quoteName('a.venue_id') . ' IS NOT NULL');
        } elseif (ctype_digit($venue) && (int) $venue > 0) {
            $venueId = (int) $venue;
            $query->where($db->quoteName('a.venue_id') . ' = :venueId')
                ->bind(':venueId', $venueId, ParameterType::INTEGER);
        }

        // Tour: "in" a tour or "none" (a loose event).
        $tour = (string) $this->getState('filter.tour');

        if ($tour === 'in') {
            $query->where($db->quoteName('a.tour') . ' <> ' . $db->quote(''));
        } elseif ($tour === 'none') {
            $query->where($db->quoteName('a.tour') . ' = ' . $db->quote(''));
        }

        // Tag: one tag, or "none" (an event without tags).
        $tag = (string) $this->getState('filter.tag');
        $map = $db->quoteName('#__dinkycal_event_tag_map', 'tm');

        if ($tag === 'none') {
            $query->where('NOT EXISTS (SELECT 1 FROM ' . $map . ' WHERE ' . $db->quoteName('tm.event_id') . ' = ' . $db->quoteName('a.id') . ')');
        } elseif (ctype_digit($tag) && (int) $tag > 0) {
            $tagId = (int) $tag;
            $query->where('EXISTS (SELECT 1 FROM ' . $map . ' WHERE ' . $db->quoteName('tm.event_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('tm.tag_id') . ' = ' . $tagId . ')');
        }

        $categoryId = (string) $this->getState('filter.category_id');

        if ($categoryId === '0') {
            // "Without category"
            $query->where($db->quoteName('a.category_id') . ' IS NULL');
        } elseif ($categoryId !== '') {
            $categoryIdInt = (int) $categoryId;
            $query->where($db->quoteName('a.category_id') . ' = :categoryId')
                ->bind(':categoryId', $categoryIdInt, ParameterType::INTEGER);
        }

        $dateFrom = (string) $this->getState('filter.datefrom');

        if ($dateFrom !== '') {
            $query->where($db->quoteName('a.date_from') . ' >= :dateFrom')
                ->bind(':dateFrom', $dateFrom);
        }

        $dateTo = (string) $this->getState('filter.dateto');

        if ($dateTo !== '') {
            $query->where($db->quoteName('a.date_from') . ' <= :dateTo')
                ->bind(':dateTo', $dateTo);
        }

        $orderCol  = $this->state->get('list.ordering', 'a.id');
        $orderDirn = $this->state->get('list.direction', 'DESC');

        if ($orderCol) {
            $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));

            // The dates of one tour then stand together in date order.
            if ($orderCol === 'a.tour') {
                $query->order($db->quoteName('a.date_from') . ' ASC');
            }

            // Ties (same status, title or date) need a fixed order too, or the pages repeat and lose events.
            if ($orderCol !== 'a.id') {
                $query->order($db->quoteName('a.id') . ' ' . $db->escape($orderDirn));
            }
        }

        return $query;
    }

    /**
     * The search box looks in the title, the free-text place and the venue's name; "id:12" finds one event.
     */
    private function applyEventSearch(QueryInterface $query, DatabaseInterface $db, string $search): void
    {
        if ($search === '') {
            return;
        }

        if (stripos($search, 'id:') === 0) {
            $this->applySearchFilter($query, $db, $search);

            return;
        }

        // Escape LIKE wildcards; spaces stay wildcards on purpose (see ListFilterTrait).
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));
        $like    = '%' . str_replace(' ', '%', $escaped) . '%';

        $query->where('(' . implode(' OR ', [
            $db->quoteName('a.title') . ' LIKE :searchTitle',
            $db->quoteName('a.location') . ' LIKE :searchLocation',
            $db->quoteName('v.title') . ' LIKE :searchVenue',
        ]) . ')')
            ->bind(':searchTitle', $like)
            ->bind(':searchLocation', $like)
            ->bind(':searchVenue', $like);
    }

    /**
     * @return array<int, string> Venues keyed by id ("Name - address"), for the batch "set venue" list.
     */
    public function getVenueOptions(): array
    {
        $db = $this->getDatabase();

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'title', 'address']))
                ->from($db->quoteName('#__dinkycal_venues'))
                ->where($db->quoteName('published') . ' <> -2')
                ->order($db->quoteName('title') . ' ASC')
        );

        $options = [];

        foreach ($db->loadAssocList() ?: [] as $row) {
            $address = trim((string) $row['address']);

            $options[(int) $row['id']] = $row['title'] . ($address !== '' ? ' - ' . mb_substr($address, 0, 60) : '');
        }

        return $options;
    }

    /**
     * The list's events, each with its tags (titles, alphabetically) in $item->tags.
     *
     * @return object[]
     */
    public function getItems()
    {
        $items = parent::getItems();

        if (!$items) {
            return $items;
        }

        $db  = $this->getDatabase();
        $ids = array_map(static fn ($item) => (int) $item->id, $items);

        $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('m.event_id'), $db->quoteName('t.title'), $db->quoteName('t.published')])
                ->from($db->quoteName('#__dinkycal_event_tag_map', 'm'))
                ->join('INNER', $db->quoteName('#__dinkycal_tags', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.tag_id'))
                ->whereIn($db->quoteName('m.event_id'), $ids)
                ->order($db->quoteName('t.title') . ' ASC')
        );

        $tags = [];

        foreach ($db->loadObjectList() ?: [] as $row) {
            $tags[(int) $row->event_id][] = $row;
        }

        foreach ($items as $item) {
            $item->tags = $tags[(int) $item->id] ?? [];
        }

        return $items;
    }

    /** @return array<int, string> Published tags (title keyed by id), for the batch "add tags" list. */
    public function getTagOptions(): array
    {
        return TagHelper::options($this->getDatabase());
    }

    /** @return array<int, string> Tags that can be taken off (title keyed by id), for the batch "remove tags" list. */
    public function getRemovableTagOptions(): array
    {
        return TagHelper::optionsForRemoval($this->getDatabase());
    }

    /** @return array<string, string> Existing tours (key => label), for the batch "add to a tour" list. */
    public function getTourOptions(): array
    {
        return TourHelper::options($this->getDatabase());
    }

    /**
     * @return array<int, string> Published category titles keyed by id, for the batch "set category" dropdown.
     */
    public function getCategoryOptions(): array
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select([$db->quoteName('id'), $db->quoteName('title')])
            ->from($db->quoteName('#__dinkycal_categories'))
            ->where($db->quoteName('published') . ' = 1')
            ->order($db->quoteName('title') . ' ASC');

        $db->setQuery($query);

        return $db->loadAssocList('id', 'title');
    }
}
