<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Events;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventsModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractListView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Toolbar\Toolbar;

class HtmlView extends AbstractListView
{
    /** Published categories keyed by id, for the batch "set category" dropdown. */
    public array $categories = [];

    /** @var array<int, string> Venues keyed by id, for the batch "set venue" list */
    public array $venues = [];

    /** @var array<int, string> Published tags keyed by id, for the batch "add tags" list */
    public array $tags = [];

    /** @var array<int, string> Tags that can be taken off, keyed by id, for the batch "remove tags" list */
    public array $removableTags = [];

    /** @var array<string, string> Existing tours (key => label), for the batch "add to a tour" list */
    public array $tours = [];

    /** @return EventsModel */
    public function getModel($name = null)
    {
        $model = parent::getModel($name);

        assert($model instanceof EventsModel);

        return $model;
    }

    protected function getManagerTitleKey(): string
    {
        return 'COM_DINKYCAL_MANAGER_EVENTS';
    }

    protected function getItemTaskPrefix(): string
    {
        return 'event';
    }

    protected function getListTaskPrefix(): string
    {
        return 'events';
    }

    protected function prepareAdditionalData(ListModel $model): void
    {
        /** @var EventsModel $model */
        $this->categories = $model->getCategoryOptions();
        $this->venues     = $model->getVenueOptions();
        $this->tours      = $model->getTourOptions();
        $this->tags          = $model->getTagOptions();
        $this->removableTags = $model->getRemovableTagOptions();

        $this->getDocument()->getWebAssetManager()
            ->registerAndUseScript('com_dinkycal.admin-events', 'com_dinkycal/admin-events.js', [], ['defer' => true]);
    }

    protected function addExtraStatusGroupButtons(Toolbar $childBar, object $canDo): void
    {
        if ($canDo->get('core.edit')) {
            $childBar->popupButton('batch', 'JTOOLBAR_BATCH')
                ->popupType('inline')
                ->textHeader(Text::_('COM_DINKYCAL_EVENTS_BATCH_OPTIONS'))
                ->url('#joomla-dialog-batch')
                ->modalWidth('600px')
                ->modalHeight('fit-content')
                ->listCheck(true);
        }
    }
}
