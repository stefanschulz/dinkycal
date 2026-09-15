<?php

namespace Dinkycal\Module\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Model\EventsModel;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;

class DinkycalHelper
{
    public function getEvents(Registry $params, SiteApplication $app): array
    {
        /** @var EventsModel $model */
        $model = $app->bootComponent('com_dinkycal')
            ->getMVCFactory()
            ->createModel('Events', 'Site', ['ignore_request' => true]);

        $model->setState('list.start', 0);
        $model->setState('list.limit', (int) $params->get('count', 5));
        $model->setState('filter.category_id', (int) $params->get('catid', 0));
        $model->setState('filter.days_ahead', (int) $params->get('days_ahead', 0));

        $items = $model->getItems();

        foreach ($items as &$item) {
            $item->link = Route::_('index.php?option=com_dinkycal&view=event&id=' . (int) $item->id);
        }

        return $items;
    }
}
