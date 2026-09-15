<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

class EventsModel extends ListModel
{
    use SearchFilterTrait;

    public function __construct($config = [])
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'category_id', 'a.category_id',
                'date_from', 'a.date_from',
                'published', 'a.published',
            ];
        }

        parent::__construct($config);
    }

    protected function populateState($ordering = 'a.date_from', $direction = 'asc'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');
        $id .= ':' . $this->getState('filter.category_id');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($this->getState('list.select', 'a.*'))
            ->select($db->quoteName('c.title', 'category_title'))
            ->select($db->quoteName('uc.name', 'editor'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__users', 'uc'), $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        $this->applySearchFilter($query, $db, (string) $this->getState('filter.search'));

        $published = (string) $this->getState('filter.published');

        if (is_numeric($published)) {
            $publishedInt = (int) $published;
            $query->where($db->quoteName('a.published') . ' = :published')
                ->bind(':published', $publishedInt, ParameterType::INTEGER);
        } elseif ($published === '') {
            $query->where($db->quoteName('a.published') . ' IN (0, 1)');
        }

        $categoryId = (string) $this->getState('filter.category_id');

        if ($categoryId !== '') {
            $categoryIdInt = (int) $categoryId;
            $query->where($db->quoteName('a.category_id') . ' = :categoryId')
                ->bind(':categoryId', $categoryIdInt, ParameterType::INTEGER);
        }

        $orderCol  = $this->state->get('list.ordering', 'a.date_from');
        $orderDirn = $this->state->get('list.direction', 'ASC');

        if ($orderCol) {
            $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));
        }

        return $query;
    }
}
