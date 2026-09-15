<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Venues;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\VenuesModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractListView;

class HtmlView extends AbstractListView
{
    /** @return VenuesModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof VenuesModel);

        return $model;
    }

    protected function getManagerTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_VENUES';
    }

    protected function getToolbarIcon(): string
    {
        return 'map-signs';
    }

    protected function getItemTaskPrefix(): string
    {
        return 'venue';
    }

    protected function getListTaskPrefix(): string
    {
        return 'venues';
    }
}
