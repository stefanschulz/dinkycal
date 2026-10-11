<?php

namespace Dinkycal\Component\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

/**
 * The internal (not yet SEF) route of an event page. The alias rides along as "id=<id>:<alias>" so the
 * router can build `/termine/<id>-<alias>` without a database lookup per link.
 */
final class RouteHelper
{
    public static function event(int $id, string $alias = ''): string
    {
        return 'index.php?option=com_dinkycal&view=event&id=' . $id . ($alias !== '' ? ':' . $alias : '');
    }
}
