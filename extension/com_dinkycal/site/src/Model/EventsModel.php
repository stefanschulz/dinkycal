<?php

namespace Dinkycal\Component\Dinkycal\Site\Model;

defined('_JEXEC') or die;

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

    protected function populateState($ordering = 'a.date_from', $direction = 'asc'): void
    {
        try {
            $app = Factory::getApplication();
        } catch (\Exception) {
            $app = null;
        }

        $categoryId = $app?->getInput()->getInt('category_id', 0) ?? 0;
        $timeScope  = self::resolveTimeScope((string) ($app?->getInput()->getCmd('time_scope', '') ?? ''));
        $limit      = $app?->getInput()->getInt('limit', $app->get('list_limit', 20)) ?? 20;
        $limitstart = $app?->getInput()->getInt('limitstart', 0) ?? 0;

        $this->setState('filter.category_id', $categoryId);
        $this->setState('filter.time_scope', $timeScope);
        $this->setState('list.limit', $limit);
        $this->setState('list.start', $limitstart);

        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.category_id');
        $id .= ':' . $this->getState('filter.time_scope');
        $id .= ':' . $this->getState('filter.days_ahead');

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

        $categoryId = (int) $this->getState('filter.category_id');

        if ($categoryId > 0) {
            $query->where($db->quoteName('a.category_id') . ' = :categoryId')
                ->bind(':categoryId', $categoryId, ParameterType::INTEGER);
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
        // soonest-first.
        $query->order($db->quoteName('a.date_from') . ($isPast ? ' DESC, ' : ' ASC, ') . $db->quoteName('a.time_from') . ($isPast ? ' DESC' : ' ASC'));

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
        foreach ($items as $item) {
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
