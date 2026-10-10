<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Events;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaPlanner;
use Dinkycal\Component\Dinkycal\Administrator\Model\EventsModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractListView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\Database\DatabaseInterface;

class HtmlView extends AbstractListView
{
    /** Published categories keyed by id, for the batch "set category" dropdown. */
    public array $categories = [];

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

    protected function getToolbarIcon(): string
    {
        return 'calendar';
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
    }

    /** Only offered while iCagenda's tables still exist - the migration reads them directly. */
    protected function addExtraToolbarButtons(Toolbar $toolbar, object $canDo): void
    {
        if (!$canDo->get('core.admin')) {
            return;
        }

        if ((new IcagendaPlanner(Factory::getContainer()->get(DatabaseInterface::class)))->isAvailable()) {
            $toolbar->linkButton('migration', 'COM_DINKYCAL_MIGRATION_TOOLBAR')
                ->url(Route::_('index.php?option=com_dinkycal&view=migration'))
                ->icon('icon-download');
        }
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
