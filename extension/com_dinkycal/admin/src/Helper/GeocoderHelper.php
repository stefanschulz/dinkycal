<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;

/** Where the backend's "find address" button asks. The address is a setting, so it can be changed without an update. */
final class GeocoderHelper
{
    public const DEFAULT_URL = 'https://nominatim.openstreetmap.org/search';

    /** The search address, or '' when the search is switched off. */
    public static function url(): string
    {
        $params = ComponentHelper::getParams('com_dinkycal');
        $url    = trim((string) $params->get('geocoder_url', self::DEFAULT_URL));

        return (int) $params->get('address_search', 1) === 1 && str_starts_with($url, 'https://') ? $url : '';
    }
}
