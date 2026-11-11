<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Tags;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\TagsModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractListView;

class HtmlView extends AbstractListView
{
    /** @return TagsModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof TagsModel);

        return $model;
    }

    protected function getManagerTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_TAGS';
    }

    protected function getItemTaskPrefix(): string
    {
        return 'tag';
    }

    protected function getListTaskPrefix(): string
    {
        return 'tags';
    }

    protected function getDeleteConfirmKey(): string
    {
        return 'COM_DINKYCAL_TAGS_CONFIRM_DELETE';
    }
}
