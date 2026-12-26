<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Categories;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\CategoriesModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractListView;

class HtmlView extends AbstractListView
{
    /** @return CategoriesModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof CategoriesModel);

        return $model;
    }

    protected function getDeleteConfirmKey(): string
    {
        return 'COM_DINKYCAL_CATEGORIES_CONFIRM_DELETE';
    }

    protected function getManagerTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_CATEGORIES';
    }

    protected function getItemTaskPrefix(): string
    {
        return 'category';
    }

    protected function getListTaskPrefix(): string
    {
        return 'categories';
    }
}
