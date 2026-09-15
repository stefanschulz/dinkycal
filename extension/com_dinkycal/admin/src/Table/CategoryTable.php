<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

class CategoryTable extends AbstractSimpleTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__dinkycal_categories', $db, $dispatcher);
    }
}
