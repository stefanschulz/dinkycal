<?php

namespace Dinkycal\Component\Dinkycal\Site\Model;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\TagHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

class EventModel extends BaseDatabaseModel
{
    protected ?object $item = null;

    public function getItem(?int $id = null): object
    {
        if ($this->item !== null) {
            return $this->item;
        }

        // A caller outside the normal request flow (e.g. the {dinkycal id=..} content
        // plugin, rendering an event unrelated to the current page's own "id") passes its
        // own id explicitly; the detail view itself keeps relying on the request input.
        if ($id === null) {
            try {
                $app = Factory::getApplication();
            } catch (\Exception) {
                $app = null;
            }

            $id = $app?->getInput()->getInt('id', 0) ?? 0;
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('a.*')
            ->select($db->quoteName('c.title', 'category_title'))
            ->select($db->quoteName('v.title', 'venue_title'))
            ->select($db->quoteName('v.address', 'venue_address'))
            ->select($db->quoteName(['v.lat', 'v.lon', 'v.map_zoom', 'v.map_image']))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'))
            ->where($db->quoteName('a.id') . ' = :id')
            ->where($db->quoteName('a.published') . ' = 1')
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query);

        $item = $db->loadObject();

        if (!$item) {
            // Caught by Joomla's default exception handler and rendered as a proper 404 page,
            // same pattern as com_contact's ContactModel::getItem().
            throw new \Exception(Text::_('COM_DINKYCAL_ERROR_EVENT_NOT_FOUND'), 404);
        }

        // A venue's own name/address supersede the event's free-text location/address - this
        // is the ONLY place that decision is made, so every consumer (this detail view, the
        // frontend list, mod_dinkycal, the content plugin - all built on these two site models)
        // gets venue-aware output for free without duplicating the fallback logic themselves.
        if (!empty($item->venue_title)) {
            $item->location = $item->venue_title;
        }

        if (!empty($item->venue_address)) {
            $item->address = $item->venue_address;
        }

        $item->tags = TagHelper::forEvents($db, [(int) $item->id])[(int) $item->id] ?? [];

        $this->item = $item;

        return $this->item;
    }

    /**
     * The other published dates of the event's tour, soonest first - each with its own venue (a
     * tour plays somewhere else every night), so the usual venue-over-location fallback applies.
     *
     * @return object[] id, title, date_from, date_to, time_from, location, notice, notice_text, is_past
     */
    public function getTourDates(object $item): array
    {
        $tour = trim((string) ($item->tour ?? ''));

        if ($tour === '') {
            return [];
        }

        $id    = (int) $item->id;
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.alias', 'a.title', 'a.date_from', 'a.date_to', 'a.time_from', 'a.location', 'a.notice', 'a.notice_text']))
            ->select($db->quoteName('v.title', 'venue_title'))
            ->select('(' . $db->quoteName('a.date_to') . ' < CURRENT_DATE()) AS ' . $db->quoteName('is_past'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'))
            ->where($db->quoteName('a.tour') . ' = :tour')
            ->where($db->quoteName('a.id') . ' <> :id')
            ->where($db->quoteName('a.published') . ' = 1')
            ->order($db->quoteName('a.date_from') . ' ASC, ' . $db->quoteName('a.time_from') . ' ASC')
            ->bind(':tour', $tour)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query, 0, 100);

        $dates = $db->loadObjectList() ?: [];

        foreach ($dates as $date) {
            if (!empty($date->venue_title)) {
                $date->location = $date->venue_title;
            }
        }

        return $dates;
    }
}
