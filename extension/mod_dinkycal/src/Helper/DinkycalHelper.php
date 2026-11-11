<?php

namespace Dinkycal\Module\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Dinkycal\Component\Dinkycal\Site\Model\EventsModel;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;

class DinkycalHelper
{
    public function getEvents(Registry $params, SiteApplication $app): array
    {
        // bootComponent() only guarantees ComponentInterface (getDispatcher() only) -
        // getMVCFactory() is a narrower interface a component's provider may or may not
        // register. com_dinkycal's own provider always does, but check rather than assume.
        $component = $app->bootComponent('com_dinkycal');

        if (!$component instanceof MVCFactoryServiceInterface) {
            return [];
        }

        // The "Cancelled" badge text lives in the component's language file.
        $app->getLanguage()->load('com_dinkycal', JPATH_SITE);

        /** @var EventsModel $model */
        $model = $component->getMVCFactory()
            ->createModel('Events', 'Site', ['ignore_request' => true]);

        $model->setState('list.start', 0);
        $model->setState('list.limit', (int) $params->get('count', 5));
        $model->setState('filter.category_id', (int) $params->get('catid', 0));
        $model->setState('filter.tag_id', (int) $params->get('tag_id', 0));
        $model->setState('filter.time_scope', EventsModel::resolveTimeScope((string) $params->get('time_scope', '')));
        $model->setState('filter.days_ahead', (int) $params->get('days_ahead', 0));

        $items = $model->getItems();

        foreach ($items as &$item) {
            $item->link = Route::_(RouteHelper::event((int) $item->id, (string) $item->alias));
        }

        return $items;
    }
}
