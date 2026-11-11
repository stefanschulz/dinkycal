<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Venues;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\VenuesModel;
use Dinkycal\Component\Dinkycal\Administrator\Controller\VenuesController;
use Dinkycal\Component\Dinkycal\Administrator\View\AbstractListView;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;

class HtmlView extends AbstractListView
{
    /** @var list<object> The venues of the merge page (layout "merge"), with their number of events. */
    public array $mergeVenues = [];

    /** The venue the merge page suggests to keep: the one with the most events. */
    public int $mergeSuggested = 0;

    protected function getDeleteConfirmKey(): string
    {
        return 'COM_DINKYCAL_VENUES_CONFIRM_DELETE';
    }

    public function display($tpl = null): void
    {
        if ($this->getLayout() !== 'merge') {
            parent::display($tpl);

            return;
        }

        $app = Factory::getApplication();
        $ids = $app instanceof CMSWebApplicationInterface ? (array) $app->getUserState(VenuesController::MERGE_STATE_KEY, []) : [];

        $this->mergeVenues = $this->getModel()->getMergeCandidates($ids);

        if (\count($this->mergeVenues) < 2) {
            $app->enqueueMessage(Text::_('COM_DINKYCAL_VENUES_MERGE_SELECT_TWO'), 'warning');
            $app->redirect(Route::_('index.php?option=com_dinkycal&view=venues', false));

            return;
        }

        foreach ($this->mergeVenues as $venue) {
            if ($this->mergeSuggested === 0 || (int) $venue->event_count > $this->mergeCount($this->mergeSuggested)) {
                $this->mergeSuggested = (int) $venue->id;
            }
        }

        $this->brandTitle(Text::_('COM_DINKYCAL_VENUES_MERGE_TITLE'));

        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->standardButton('merge', 'COM_DINKYCAL_VENUES_MERGE_BUTTON', 'venues.merge')->icon('icon-check');
        $toolbar->cancel('venues.cancelMerge', 'JTOOLBAR_CANCEL');

        // The list preparation of the parent does not apply to this page.
        BaseHtmlView::display($tpl);
    }

    private function mergeCount(int $id): int
    {
        foreach ($this->mergeVenues as $venue) {
            if ((int) $venue->id === $id) {
                return (int) $venue->event_count;
            }
        }

        return 0;
    }

    protected function addExtraToolbarButtons(Toolbar $toolbar, object $canDo): void
    {
        if ($canDo->get('core.edit') && $canDo->get('core.delete')) {
            $toolbar->standardButton('merge', 'COM_DINKYCAL_VENUES_MERGE_BUTTON', 'venues.mergeForm')
                ->icon('icon-copy')
                ->listCheck(true);
        }
    }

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

    protected function getItemTaskPrefix(): string
    {
        return 'venue';
    }

    protected function getListTaskPrefix(): string
    {
        return 'venues';
    }
}
