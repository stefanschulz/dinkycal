<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

class EventsModel extends ListModel
{
    use ListFilterTrait;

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
            // Size of the event's tour (0 = not part of one), for the badge in the list.
            ->select('(CASE WHEN ' . $db->quoteName('a.tour') . ' = ' . $db->quote('') . ' THEN 0 ELSE (SELECT COUNT(*) FROM '
                . $db->quoteName('#__dinkycal_events', 't') . ' WHERE ' . $db->quoteName('t.tour') . ' = ' . $db->quoteName('a.tour') . ') END) AS '
                . $db->quoteName('tour_size'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__users', 'uc'), $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        $this->applySearchFilter($query, $db, (string) $this->getState('filter.search'));
        $this->applyPublishedFilter($query, $db, (string) $this->getState('filter.published'));

        $categoryId = (string) $this->getState('filter.category_id');

        if ($categoryId !== '') {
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

        $orderCol  = $this->state->get('list.ordering', 'a.date_from');
        $orderDirn = $this->state->get('list.direction', 'ASC');

        if ($orderCol) {
            $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));
        }

        return $query;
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
