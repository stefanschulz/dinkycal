<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

/**
 * A tag of events. Unlike categories its alias is unique: the alias is what the frontend filter
 * (?tag=<alias>), {dinkycal tag=<alias>} and the export/import identify a tag by.
 */
class TagTable extends AbstractSimpleTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__dinkycal_tags', $db, $dispatcher);
    }

    public function check(): bool
    {
        parent::check();

        $db    = $this->getDbo();
        $alias = (string) $this->alias;
        $id    = (int) $this->id;

        $db->setQuery(
            $db->createQuery()
                ->select('1')
                ->from($db->quoteName($this->_tbl))
                ->where($db->quoteName('alias') . ' = :alias')
                ->where($db->quoteName('id') . ' <> :id')
                ->bind(':alias', $alias)
                ->bind(':id', $id, ParameterType::INTEGER)
                ->setLimit(1)
        );

        if ($db->loadResult()) {
            throw new \UnexpectedValueException(Text::sprintf('COM_DINKYCAL_ERROR_TAG_ALIAS_EXISTS', $alias));
        }

        return true;
    }
}
