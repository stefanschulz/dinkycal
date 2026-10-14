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

/**
 * Shared title/alias validation, created/modified stamping and alias generation for a
 * simple title+alias+published table - used by CategoryTable, EventTable and VenueTable.
 */
abstract class AbstractSimpleTable extends Table implements CurrentUserInterface
{
    use CurrentUserTrait;

    public function __construct(string $tableName, DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct($tableName, 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        parent::check();

        if (trim((string) $this->title) === '') {
            throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_PROVIDE_VALID_TITLE'));
        }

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
        if (trim((string) $this->alias) === '') {
            $this->alias = $this->title;
        }

        $this->alias = ApplicationHelper::stringURLSafe($this->alias);

        if (trim(str_replace('-', '', $this->alias)) === '') {
            $this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }

        return $this->alias;
    }
}
