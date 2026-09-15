<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Venue;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\VenueModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractItemFormView;

class HtmlView extends AbstractItemFormView
{
    /** @return VenueModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof VenueModel);

        return $model;
    }

    protected function getItemTask(): string
    {
        return 'venue';
    }

    protected function getToolbarIcon(): string
    {
        return 'map-signs';
    }

    protected function getNewTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_VENUE_NEW';
    }

    protected function getEditTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_VENUE_EDIT';
    }
}
