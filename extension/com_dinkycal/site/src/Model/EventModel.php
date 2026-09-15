<?php

namespace Dinkycal\Component\Dinkycal\Site\Model;

defined('_JEXEC') or die;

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
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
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

        $this->item = $item;

        return $this->item;
    }
}
