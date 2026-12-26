<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Event;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractItemFormView;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class HtmlView extends AbstractItemFormView
{
    /** @return EventModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof EventModel);

        return $model;
    }

    /**
     * Id => address for every published venue, for the "Venue" tab's live map preview
     * (media/js/event-venue-map.js) - the venue_id select field's own <option>s only carry a
     * title (see event.xml's sql_select), so the map has no other way to find out where a
     * selected venue actually is.
     *
     * @return array<int, string>
     */
    public function getVenueAddresses(): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select([$db->quoteName('id'), $db->quoteName('address')])
            ->from($db->quoteName('#__dinkycal_venues'))
            // Plus the event's own venue, published or not: its map needs the address too.
            ->where('(' . $db->quoteName('published') . ' = 1 OR ' . $db->quoteName('id') . ' = ' . (int) ($this->item->venue_id ?? 0) . ')');
        $db->setQuery($query);

        return $db->loadAssocList('id', 'address');
    }

    /** @return array<int, object> id => lat, lon, map_zoom of the venues that have a stored position */
    public function getVenuePositions(): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'lat', 'lon', 'map_zoom']))
            ->from($db->quoteName('#__dinkycal_venues'))
            ->where($db->quoteName('lat') . ' IS NOT NULL');
        $db->setQuery($query);

        return $db->loadObjectList('id');
    }

    /**
     * The other dates of the event's tour (any status - an unpublished date is still part of it).
     *
     * @return object[] id, title, published, date_from, date_to, time_from, location, venue_title
     */
    public function getTourDates(): array
    {
        $tour = (string) ($this->item->tour ?? '');
        $id   = (int) ($this->item->id ?? 0);

        if ($tour === '') {
            return [];
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.title', 'a.published', 'a.date_from', 'a.date_to', 'a.time_from', 'a.location']))
            ->select($db->quoteName('v.title', 'venue_title'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'))
            ->where($db->quoteName('a.tour') . ' = :tour')
            ->where($db->quoteName('a.id') . ' <> :id')
            ->where($db->quoteName('a.published') . ' <> -2')
            ->order($db->quoteName('a.date_from') . ' ASC, ' . $db->quoteName('a.time_from') . ' ASC')
            ->bind(':tour', $tour)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query);

        return $db->loadObjectList() ?: [];
    }

    /** "Save as Copy" makes an independent event; this one makes another date of the same tour. */
    protected function addExtraCopyButtons(Toolbar $childBar): void
    {
        $childBar->standardButton('save2tour', 'COM_DINKYCAL_TOOLBAR_SAVE2TOUR', 'event.save2tour')
            ->icon('icon-save-copy');
    }

    protected function getItemTask(): string
    {
        return 'event';
    }

    protected function getNewTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_EVENT_NEW';
    }

    protected function getEditTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_EVENT_EDIT';
    }
}
