<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

class EventTable extends AbstractSimpleTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__dinkycal_events', $db, $dispatcher);
    }

    public function check(): bool
    {
        parent::check();

        if (strtotime((string) $this->date_to) < strtotime((string) $this->date_from)) {
            throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_END_DATE_BEFORE_START_DATE'));
        }

        if (
            $this->date_from === $this->date_to
            && $this->time_from !== null && $this->time_from !== ''
            && $this->time_to !== null && $this->time_to !== ''
            && strtotime($this->time_to) < strtotime($this->time_from)
        ) {
            throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_END_TIME_BEFORE_START_TIME'));
        }

        $this->category_id = $this->category_id ?: null;
        $this->venue_id    = $this->venue_id ?: null;
        $this->time_from   = $this->time_from !== '' ? $this->time_from : null;
        $this->time_to     = $this->time_to !== '' ? $this->time_to : null;

        return true;
    }
}
