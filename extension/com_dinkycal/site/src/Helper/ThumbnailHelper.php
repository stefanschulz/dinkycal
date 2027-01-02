<?php

namespace Dinkycal\Component\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

/** The thumbnail of an event in a list that shows pictures (event list and module). */
final class ThumbnailHelper
{
    private const PLACEHOLDER = 'media/com_dinkycal/images/placeholder.svg';

    /**
     * An event without a picture gets a placeholder - the one from the options, else the shipped blank one -
     * so that the entries of a list look alike.
     *
     * @return array{src: string, class: string}
     */
    public static function forImage(string $image): array
    {
        $class = 'dinkycal-event-thumb';

        if ($image === '') {
            $image = (string) ComponentHelper::getParams('com_dinkycal')->get('placeholder_image', '') ?: self::PLACEHOLDER;
            $class .= ' dinkycal-event-thumb-placeholder';
        }

        return ['src' => Uri::root() . HTMLHelper::cleanImageURL($image)->url, 'class' => $class];
    }
}
