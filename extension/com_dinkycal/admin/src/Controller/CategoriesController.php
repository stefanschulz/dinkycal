<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "categories" view name / "categories.*" task,
 * not referenced directly anywhere in this codebase.
 */
class CategoriesController extends AdminController
{
    protected $text_prefix = 'COM_DINKYCAL_CATEGORIES';

    public function getModel($name = 'Category', $prefix = 'Administrator', $config = ['ignore_request' => true]): BaseDatabaseModel|bool
    {
        return parent::getModel($name, $prefix, $config);
    }
}
