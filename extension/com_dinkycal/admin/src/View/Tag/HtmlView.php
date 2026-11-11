<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Tag;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\TagModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractItemFormView;

class HtmlView extends AbstractItemFormView
{
    /** @return TagModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof TagModel);

        return $model;
    }

    protected function getItemTask(): string
    {
        return 'tag';
    }

    protected function getNewTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_TAG_NEW';
    }

    protected function getEditTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_TAG_EDIT';
    }
}
