<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * The existing tours for the pickers (event form, batch). A tour is nothing but a shared key on its
 * events, so the list is a grouping of #__dinkycal_events: the title of its alphabetically first event,
 * how many dates it has and the span they cover.
 */
final class TourHelper
{
    /** A tour key as the exchange format allows it: EventModel::newTourKey() makes 16 hex characters, an import may bring others. */
    public const KEY_PATTERN = '/^[A-Za-z0-9]{1,32}$/D';

    /**
     * @return array<string, string> tour key => "Title - 12 dates, 07.10.2026 - 18.11.2026"
     */
    public static function options(?DatabaseInterface $db = null): array
    {
        $db ??= Factory::getContainer()->get(DatabaseInterface::class);

        $db->setQuery(
            $db->createQuery()
                ->select([
                    $db->quoteName('tour'),
                    'MIN(' . $db->quoteName('title') . ') AS ' . $db->quoteName('first_title'),
                    'COUNT(*) AS ' . $db->quoteName('dates'),
                    'MIN(' . $db->quoteName('date_from') . ') AS ' . $db->quoteName('span_from'),
                    'MAX(' . $db->quoteName('date_to') . ') AS ' . $db->quoteName('span_to'),
                ])
                ->from($db->quoteName('#__dinkycal_events'))
                ->where($db->quoteName('tour') . ' <> ' . $db->quote(''))
                ->group($db->quoteName('tour'))
                ->order('MIN(' . $db->quoteName('title') . ') ASC')
                ->order('MIN(' . $db->quoteName('date_from') . ') ASC')
        );

        $format  = Text::_('DATE_FORMAT_LC4');
        $options = [];

        foreach ($db->loadAssocList() ?: [] as $row) {
            $options[(string) $row['tour']] = Text::sprintf(
                'COM_DINKYCAL_TOUR_OPTION',
                (string) $row['first_title'],
                (int) $row['dates'],
                // $tz=false: calendar dates, not UTC instants.
                HTMLHelper::_('date', (string) $row['span_from'], $format, false),
                HTMLHelper::_('date', (string) $row['span_to'], $format, false)
            );
        }

        return $options;
    }
}
