<?php

namespace Dinkycal\Component\Dinkycal\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The optional notice badge of an event (cancelled, sold out, programme changed), shared by the
 * event list, the detail page, mod_dinkycal and the content plugin so they cannot drift apart.
 */
final class NoticeHelper
{
    /** Notice types an event can carry; each has a COM_DINKYCAL_NOTICE_<TYPE> language key. */
    public const TYPES = ['cancelled', 'soldout', 'changed'];

    /**
     * @return array{type: string, text: string}|null Null when the event has no (known) notice.
     *         The text is the event's own badge text if set, otherwise the standard text of the
     *         type. It is NOT escaped.
     */
    public static function get(object $item): ?array
    {
        $type = (string) ($item->notice ?? '');

        if (!\in_array($type, self::TYPES, true)) {
            return null;
        }

        $text = trim((string) ($item->notice_text ?? ''));

        return [
            'type' => $type,
            'text' => $text !== '' ? $text : Text::_('COM_DINKYCAL_NOTICE_' . strtoupper($type)),
        ];
    }
}
