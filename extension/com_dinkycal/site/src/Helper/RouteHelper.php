<?php

namespace Dinkycal\Component\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

/**
 * The internal (not yet SEF) route of an event page. The alias rides along as "id=<id>:<alias>" so the
 * router can build `/termine/<id>-<alias>` without a database lookup per link.
 */
final class RouteHelper
{
    /** The event list filtered by a tag. The router picks the menu item of an event list for it. */
    public static function tag(string $alias): string
    {
        return 'index.php?option=com_dinkycal&view=events&tag=' . rawurlencode($alias);
    }

    public static function event(int $id, string $alias = ''): string
    {
        return 'index.php?option=com_dinkycal&view=event&id=' . $id . ($alias !== '' ? ':' . $alias : '');
    }
}
