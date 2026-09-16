<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Event;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractItemFormView;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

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
            ->where($db->quoteName('published') . ' = 1');
        $db->setQuery($query);

        return $db->loadAssocList('id', 'address');
    }

    protected function getItemTask(): string
    {
        return 'event';
    }

    protected function getToolbarIcon(): string
    {
        return 'calendar';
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
