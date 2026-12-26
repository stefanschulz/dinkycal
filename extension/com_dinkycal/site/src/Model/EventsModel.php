<?php

namespace Dinkycal\Component\Dinkycal\Site\Model;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\TagHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

class EventsModel extends ListModel
{
    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'category_id', 'a.category_id',
                'date_from', 'a.date_from',
            ];
        }

        parent::__construct($config);
    }

    /**
     * Resolves the "upcoming" vs "past" (archive) list mode: an explicit 'upcoming'/'past'
     * wins, anything else (empty, from a menu item/module/shortcode left on "use default")
     * falls back to the component's own global "Default time scope" option - the one place
     * shared by the frontend view, mod_dinkycal and the {dinkycal ..} content plugin.
     */
    public static function resolveTimeScope(string $requested): string
    {
        if ($requested === 'upcoming' || $requested === 'past') {
            return $requested;
        }

        $default = ComponentHelper::getParams('com_dinkycal')->get('default_time_scope', 'upcoming');

        return $default === 'past' ? 'past' : 'upcoming';
    }

    /** A "YYYY-MM-DD" string that is a real date, or '' - what a date input of the filter form sends. */
    public static function validDate(string $value): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }

        return $value;
    }

    /**
     * The state comes from this request alone. ListModel::populateState() is deliberately not called: it remembers
     * page, limit and filter[..]/list[..] values in the visitor's session, so a plain address showed an earlier choice.
     */
    protected function populateState($ordering = 'a.date_from', $direction = 'asc'): void
    {
        try {
            $app = Factory::getApplication();
        } catch (\Exception) {
            $app = null;
        }

        // Only plain values: "?q[]=x" counts as not given.
        $param = static function (string $name) use ($app): string {
            $value = $app?->getInput()->get($name, '', 'raw');

            return \is_scalar($value) ? trim((string) $value) : '';
        };

        $categoryId  = (int) $param('category_id');
        $timeScope   = self::resolveTimeScope($param('time_scope'));
        $perPage     = (int) $param('limit');
        $defaultSize = (int) ($app?->get('list_limit', 20) ?? 20);
        $limit       = max(1, min(100, $perPage > 0 ? $perPage : ($defaultSize > 0 ? $defaultSize : 20)));
        $limitstart  = intdiv(max(0, (int) $param('limitstart')), $limit) * $limit;

        // The visitor's own filter (the search form of the event list), all optional GET parameters.
        $search = mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags($param('q')))), 0, 100);
        $from   = self::validDate($param('from'));
        $to     = self::validDate($param('to'));

        // A tag: the menu item of a tag list names it by id (request field), a visitor's link by alias (?tag=jazz).
        // An alias that names no published tag yields no events - it must not show the whole list.
        $tagId    = (int) $param('tag_id');
        $tagAlias = mb_substr($param('tag'), 0, 191);

        if ($tagId <= 0 && $tagAlias !== '') {
            $tagId = TagHelper::idByAlias($this->getDatabase(), $tagAlias) ?: -1;
        }

        $this->setState('filter.tag_id', $tagId);
        $this->setState('filter.tag_alias', $tagAlias);
        $this->setState('filter.search', $search);
        $this->setState('filter.range_from', $from);
        $this->setState('filter.range_to', $to);
        $this->setState('filter.category_id', $categoryId);
        $this->setState('filter.time_scope', $timeScope);
        $this->setState('list.limit', $limit);
        $this->setState('list.start', $limitstart);
        $this->setState('list.ordering', $ordering);
        $this->setState('list.direction', $direction);

        // What the address itself asked for: the page links have to carry it, nothing else remembers it.
        $this->setState('url.limit', $perPage > 0 ? $limit : 0);
        $this->setState('url.time_scope', \in_array($param('time_scope'), ['upcoming', 'past'], true) ? $param('time_scope') : '');
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.category_id');
        $id .= ':' . $this->getState('filter.tag_id');
        $id .= ':' . $this->getState('filter.time_scope');
        $id .= ':' . $this->getState('filter.days_ahead');
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.range_from');
        $id .= ':' . $this->getState('filter.range_to');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($this->getState('list.select', 'a.*'))
            ->select($db->quoteName('c.title', 'category_title'))
            ->select($db->quoteName('v.title', 'venue_title'))
            ->select($db->quoteName('v.address', 'venue_address'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'))
            ->where($db->quoteName('a.published') . ' = 1');

        $isPast = self::resolveTimeScope((string) $this->getState('filter.time_scope')) === 'past';

        if ($isPast) {
            $query->where($db->quoteName('a.date_to') . ' < CURRENT_DATE()');
        } else {
            $query->where($db->quoteName('a.date_to') . ' >= CURRENT_DATE()');
        }

        // The visitor's date range narrows the list further: it can only show events that are in
        // the menu item's scope (upcoming or past) anyway, never widen it.
        $rangeFrom = (string) $this->getState('filter.range_from');
        $rangeTo   = (string) $this->getState('filter.range_to');

        if ($rangeFrom !== '') {
            $query->where($db->quoteName('a.date_to') . ' >= :rangeFrom')
                ->bind(':rangeFrom', $rangeFrom, ParameterType::STRING);
        }

        if ($rangeTo !== '') {
            $query->where($db->quoteName('a.date_from') . ' <= :rangeTo')
                ->bind(':rangeTo', $rangeTo, ParameterType::STRING);
        }

        // Every word has to appear in the title, the location or the venue name.
        $search = (string) $this->getState('filter.search');
        $likes  = [];

        foreach (\array_slice(explode(' ', $search), 0, 5) as $i => $word) {
            if ($word === '') {
                continue;
            }

            $likes[$i] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word) . '%';
            $parts     = [];

            foreach (['a.title', 'a.location', 'v.title'] as $j => $column) {
                $parts[] = $db->quoteName($column) . ' LIKE :search' . $i . '_' . $j;
                $query->bind(':search' . $i . '_' . $j, $likes[$i]);
            }

            $query->where('(' . implode(' OR ', $parts) . ')');
        }

        $categoryId = (int) $this->getState('filter.category_id');

        if ($categoryId > 0) {
            $query->where($db->quoteName('a.category_id') . ' = :categoryId')
                ->bind(':categoryId', $categoryId, ParameterType::INTEGER);
        }

        // Only events that carry the (published) tag; a tag that does not exist (-1) matches nothing.
        $tagId = (int) $this->getState('filter.tag_id');

        if ($tagId > 0) {
            $query->where('EXISTS (SELECT 1 FROM ' . $db->quoteName('#__dinkycal_event_tag_map', 'tm')
                . ' INNER JOIN ' . $db->quoteName('#__dinkycal_tags', 'tg') . ' ON ' . $db->quoteName('tg.id') . ' = ' . $db->quoteName('tm.tag_id')
                . ' WHERE ' . $db->quoteName('tm.event_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('tm.tag_id') . ' = :tagId AND ' . $db->quoteName('tg.published') . ' = 1)')
                ->bind(':tagId', $tagId, ParameterType::INTEGER);
        } elseif ($tagId < 0) {
            $query->where('1 = 0');
        }

        // Restricts to events starting within the next N days - used by mod_dinkycal's
        // "Zeitraum" option. 0 (the default) means "no limit". Only meaningful for the
        // upcoming list - a past archive is already bounded by "before today".
        $daysAhead = (int) $this->getState('filter.days_ahead');

        if ($daysAhead > 0 && !$isPast) {
            $maxDateFrom = (new \DateTimeImmutable('+' . $daysAhead . ' days'))->format('Y-m-d');

            $query->where($db->quoteName('a.date_from') . ' <= :maxDateFrom')
                ->bind(':maxDateFrom', $maxDateFrom, ParameterType::STRING);
        }

        // The archive reads naturally most-recent-first; the upcoming list stays
        // soonest-first. The id decides ties, so that paging neither repeats nor loses an event.
        $direction = $isPast ? ' DESC' : ' ASC';
        $query->order($db->quoteName('a.date_from') . $direction . ', ' . $db->quoteName('a.time_from') . $direction . ', ' . $db->quoteName('a.id') . $direction);

        return $query;
    }

    /**
     * @return object[]
     */
    public function getItems(): array
    {
        $items = parent::getItems() ?: [];

        // See EventModel::getItem() for why this fallback lives here rather than in every
        // consumer of these items (frontend list, mod_dinkycal, the content plugin).
        $tags = TagHelper::forEvents($this->getDatabase(), array_map(static fn ($item) => (int) $item->id, $items));

        foreach ($items as $item) {
            $item->tags = $tags[(int) $item->id] ?? [];

            if (!empty($item->venue_title)) {
                $item->location = $item->venue_title;
            }

            if (!empty($item->venue_address)) {
                $item->address = $item->venue_address;
            }
        }

        return $items;
    }

    /**
     * Published categories for the filter form's dropdown.
     *
     * @return array<int, string> titles keyed by id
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

        return $db->loadAssocList('id', 'title') ?: [];
    }

    /**
     * The days the date inputs of the filter form may offer: the span of the events in the list's
     * scope - upcoming events from today on, past events up to yesterday - so the browser's picker
     * (and its year list) never offers a day the list could not show. A fixed category (category
     * menu item) narrows it to that category's events.
     *
     * @return array{min: string, max: string} '' where there is no limit
     */
    public function getDateBounds(int $categoryId = 0): array
    {
        $db     = $this->getDatabase();
        $isPast = self::resolveTimeScope((string) $this->getState('filter.time_scope')) === 'past';

        $query = $db->createQuery()
            ->select('MIN(' . $db->quoteName('date_from') . ') AS min_date, MAX(' . $db->quoteName('date_to') . ') AS max_date')
            ->from($db->quoteName('#__dinkycal_events'))
            ->where($db->quoteName('published') . ' = 1')
            ->where($db->quoteName('date_to') . ($isPast ? ' < ' : ' >= ') . 'CURRENT_DATE()');

        if ($categoryId > 0) {
            $query->where($db->quoteName('category_id') . ' = :categoryId')
                ->bind(':categoryId', $categoryId, ParameterType::INTEGER);
        }

        $db->setQuery($query);
        $row = $db->loadObject();

        $min = self::validDate((string) ($row->min_date ?? ''));
        $max = self::validDate((string) ($row->max_date ?? ''));

        // Today / yesterday are taken from the database like the list's own cut-off, not from PHP.
        $db->setQuery('SELECT CURRENT_DATE() AS today, DATE_SUB(CURRENT_DATE(), INTERVAL 1 DAY) AS yesterday');
        $days = $db->loadObject();

        if ($isPast) {
            // Everything in the list ended before today, so nothing after yesterday is selectable.
            $max = $max === '' ? (string) $days->yesterday : min($max, (string) $days->yesterday);
        } else {
            // Running events started earlier, but the list never shows days before today.
            $min = $min === '' ? (string) $days->today : max($min, (string) $days->today);
        }

        return ['min' => $min, 'max' => $max];
    }

    /**
     * Published tags that at least one published event carries, for the filter form's dropdown.
     *
     * @return array<string, string> titles keyed by alias
     */
    public function getTagOptions(): array
    {
        $db = $this->getDatabase();

        $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('t.alias'), $db->quoteName('t.title')])
                ->from($db->quoteName('#__dinkycal_tags', 't'))
                ->where($db->quoteName('t.published') . ' = 1')
                ->where('EXISTS (SELECT 1 FROM ' . $db->quoteName('#__dinkycal_event_tag_map', 'm')
                    . ' INNER JOIN ' . $db->quoteName('#__dinkycal_events', 'e') . ' ON ' . $db->quoteName('e.id') . ' = ' . $db->quoteName('m.event_id')
                    . ' WHERE ' . $db->quoteName('m.tag_id') . ' = ' . $db->quoteName('t.id') . ' AND ' . $db->quoteName('e.published') . ' = 1)')
                ->order($db->quoteName('t.title') . ' ASC')
        );

        return $db->loadAssocList('alias', 'title') ?: [];
    }

    /** The tag being filtered on, for the heading and its description - null when no (published) tag is. */
    public function getTag(): ?object
    {
        return TagHelper::byId($this->getDatabase(), (int) $this->getState('filter.tag_id'));
    }

    /**
     * The category being filtered on, for the page heading - null when showing all events.
     */
    public function getCategory(): ?object
    {
        $categoryId = (int) $this->getState('filter.category_id');

        if ($categoryId <= 0) {
            return null;
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select(['id', 'title'])
            ->from($db->quoteName('#__dinkycal_categories'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('published') . ' = 1')
            ->bind(':id', $categoryId, ParameterType::INTEGER);
        $db->setQuery($query);

        return $db->loadObject() ?: null;
    }
}
