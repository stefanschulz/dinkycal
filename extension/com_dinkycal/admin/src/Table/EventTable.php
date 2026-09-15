<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

class EventTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__dinkycal_events', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        parent::check();

        if (trim($this->title) === '') {
            throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_PROVIDE_VALID_TITLE'));
        }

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

        $this->generateAlias();

        return true;
    }

    public function store($updateNulls = true): bool
    {
        $date   = Factory::getDate()->toSql();
        $userId = $this->getCurrentUser()->id;

        if ($this->id) {
            $this->modified_by = $userId;
            $this->modified    = $date;
        } else {
            if (empty($this->created)) {
                $this->created = $date;
            }

            if (empty($this->created_by)) {
                $this->created_by = $userId;
            }
        }

        return parent::store($updateNulls);
    }

    protected function generateAlias(): string
    {
        if (trim($this->alias) === '') {
            $this->alias = $this->title;
        }

        $this->alias = ApplicationHelper::stringURLSafe($this->alias);

        if (trim(str_replace('-', '', $this->alias)) === '') {
            $this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }

        return $this->alias;
    }
}
