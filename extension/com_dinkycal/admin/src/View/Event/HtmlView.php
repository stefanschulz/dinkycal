<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Event;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractItemFormView;

class HtmlView extends AbstractItemFormView
{
    /** @return EventModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof EventModel);

        return $model;
    }

    protected function getItemTask(): string
    {
        return 'event';
    }

    protected function getToolbarIcon(): string
    {
        return 'calendar';
    }

    protected function getNewTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_EVENT_NEW';
    }

    protected function getEditTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_EVENT_EDIT';
    }
}
