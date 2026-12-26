<?php

namespace Dinkycal\Component\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Model\EventsModel;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;

/**
 * The internal (not yet SEF) route of an event page. The alias rides along as "id=<id>:<alias>" so the
 * router can build `/termine/<id>-<alias>` without a database lookup per link.
 */
final class RouteHelper
{
    /**
     * The event list filtered by a tag, in the time scope of the event the link stands at: an upcoming event leads to
     * upcoming events, a past one to the archive. The menu item is chosen here - the router would take any event list,
     * whatever its scope. Category and tag menu items are no target: they narrow the list by their own fixed value.
     *
     * @param string $dateTo end date of that event ("YYYY-MM-DD")
     */
    public static function tag(string $alias, string $dateTo): string
    {
        $url   = 'index.php?option=com_dinkycal&view=events&tag=' . rawurlencode($alias);
        $scope = $dateTo < gmdate('Y-m-d') ? 'past' : 'upcoming';

        try {
            $app = Factory::getApplication();
        } catch (\Exception) {
            $app = null;
        }

        if (!$app instanceof CMSWebApplicationInterface) {
            return $url . '&time_scope=' . $scope;
        }

        $menu  = $app->getMenu();
        $lists = array_filter(
            array_merge([$menu->getActive()], $menu->getItems('component', 'com_dinkycal') ?: []),
            static fn ($item): bool => $item !== null
                && ($item->query['option'] ?? '') === 'com_dinkycal'
                && ($item->query['view'] ?? '') === 'events'
                && !\in_array($item->query['layout'] ?? '', ['category', 'tag'], true)
        );

        foreach ($lists as $item) {
            if (EventsModel::resolveTimeScope((string) ($item->query['time_scope'] ?? '')) === $scope) {
                return $url . '&Itemid=' . (int) $item->id;
            }
        }

        // No list of that scope: say the scope in the address, on any general list or else from the home page.
        $fallback = reset($lists) ?: $menu->getDefault($app->getLanguage()->getTag());

        return $url . '&time_scope=' . $scope . ($fallback ? '&Itemid=' . (int) $fallback->id : '');
    }

    public static function event(int $id, string $alias = ''): string
    {
        return 'index.php?option=com_dinkycal&view=event&id=' . $id . ($alias !== '' ? ':' . $alias : '');
    }
}
