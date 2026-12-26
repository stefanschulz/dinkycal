<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

class VenueTable extends AbstractSimpleTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__dinkycal_venues', $db, $dispatcher);
    }

    public function check(): bool
    {
        parent::check();
        $this->checkPosition();

        return true;
    }

    /** Latitude and longitude come as a pair within their ranges, or not at all. */
    private function checkPosition(): void
    {
        foreach (['lat' => 90, 'lon' => 180, 'map_zoom' => 19] as $column => $limit) {
            $value = trim((string) ($this->$column ?? ''));

            if ($value === '') {
                $this->$column = null;

                continue;
            }

            if (!is_numeric($value) || abs((float) $value) > $limit || ($column === 'map_zoom' && (float) $value < 0)) {
                throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_INVALID_POSITION'));
            }
        }

        if (($this->lat === null) !== ($this->lon === null)) {
            throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_INVALID_POSITION'));
        }
    }
}
