<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

class TagsModel extends ListModel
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
                'event_count',
            ];
        }

        parent::__construct($config);
    }

    protected function populateState($ordering = 'a.title', $direction = 'asc'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($this->getState('list.select', 'a.*'))
            ->select($db->quoteName('uc.name', 'editor'))
            // How many events carry the tag, whatever their state - what a delete would take it off.
            ->select('(SELECT COUNT(*) FROM ' . $db->quoteName('#__dinkycal_event_tag_map', 'm')
                . ' WHERE ' . $db->quoteName('m.tag_id') . ' = ' . $db->quoteName('a.id') . ') AS ' . $db->quoteName('event_count'))
            ->from($db->quoteName('#__dinkycal_tags', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'uc'), $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        $this->applySearchFilter($query, $db, (string) $this->getState('filter.search'));
        $this->applyPublishedFilter($query, $db, (string) $this->getState('filter.published'));

        $orderCol  = $this->state->get('list.ordering', 'a.title');
        $orderDirn = $this->state->get('list.direction', 'ASC');

        if ($orderCol) {
            $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));
        }

        return $query;
    }
}
