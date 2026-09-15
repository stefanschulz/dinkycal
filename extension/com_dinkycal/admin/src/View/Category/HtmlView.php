<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Category;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\CategoryModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractItemFormView;

class HtmlView extends AbstractItemFormView
{
    /** @return CategoryModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof CategoryModel);

        return $model;
    }

    protected function getItemTask(): string
    {
        return 'category';
    }

    protected function getToolbarIcon(): string
    {
        return 'folder';
    }

    protected function getNewTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_CATEGORY_NEW';
    }

    protected function getEditTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_CATEGORY_EDIT';
    }
}
