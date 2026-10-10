<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\MVC\Model\State;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Shared list view for a simple (search/status filter, publish/unpublish/checkin/trash
 * toolbar, no versioning) admin list - used by Categories\HtmlView, Events\HtmlView and
 * Venues\HtmlView.
 */
abstract class AbstractListView extends BaseHtmlView
{
    use AdminListViewTrait;

    public ?Form $filterForm = null;

    public array $activeFilters = [];

    protected array $items = [];

    protected ?Pagination $pagination = null;

    protected ?State $state = null;

    abstract protected function getManagerTitleKey(): string;

    abstract protected function getToolbarIcon(): string;

    /** Singular task prefix used for the "Add new" button, e.g. 'category'. */
    abstract protected function getItemTaskPrefix(): string;

    /** Plural task prefix used for the rest of the toolbar, e.g. 'categories'. */
    abstract protected function getListTaskPrefix(): string;

    public function display($tpl = null): void
    {
        /** @var ListModel $model */
        $model = $this->getModel();

        $this->items         = (array) $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->prepareAdditionalData($model);

        // getErrors() is deprecated (removed in 7.0, without replacement) but is still how
        // ListModel::getItems() itself reports a failed query in Joomla 6.1 - no alternative exists yet.
        $errors = $model->getErrors();

        if (\count($errors)) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->addToolbar();

        $this->filterForm
            ->addControlField('task')
            ->addControlField('boxchecked', '0');

        parent::display($tpl);
    }

    /**
     * Hook for a subclass that needs extra view-model data beyond items/pagination/state/
     * filters - e.g. Events\HtmlView loading category options for its batch dropdown.
     */
    protected function prepareAdditionalData(ListModel $model): void
    {
    }

    /**
     * Hook for a subclass that needs extra buttons in the "Change status" dropdown, next to
     * publish/unpublish/checkin/trash - e.g. Events\HtmlView's batch button.
     */
    protected function addExtraStatusGroupButtons(Toolbar $childBar, object $canDo): void
    {
    }

    /**
     * Hook for a subclass that needs its own toolbar buttons, shown just before the Options
     * button - e.g. Events\HtmlView's "Import from iCagenda" link.
     */
    protected function addExtraToolbarButtons(Toolbar $toolbar, object $canDo): void
    {
    }

    protected function addToolbar(): void
    {
        $canDo   = ContentHelper::getActions('com_dinkycal');
        $toolbar = $this->getDocument()->getToolbar();
        $task    = $this->getListTaskPrefix();

        ToolbarHelper::title(Text::_($this->getManagerTitleKey()), $this->getToolbarIcon());

        if ($canDo->get('core.create')) {
            $toolbar->addNew($this->getItemTaskPrefix() . '.add');
        }

        if ($canDo->get('core.edit.state') || $canDo->get('core.admin')) {
            $dropdown = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->toggleSplit(false)
                ->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')
                ->listCheck(true);

            $dropdown->configure(
                function (Toolbar $childBar) use ($canDo, $task): void {
                    $childBar->publish($task . '.publish')->listCheck(true);
                    $childBar->unpublish($task . '.unpublish')->listCheck(true);

                    if ($canDo->get('core.admin')) {
                        $childBar->checkin($task . '.checkin')->listCheck(true);
                    }

                    if ((int) $this->state->get('filter.published') !== -2) {
                        $childBar->trash($task . '.trash')->listCheck(true);
                    }

                    $this->addExtraStatusGroupButtons($childBar, $canDo);
                }
            );
        }

        if ((int) $this->state->get('filter.published') === -2 && $canDo->get('core.delete')) {
            $toolbar->delete($task . '.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
        }

        $this->addExtraToolbarButtons($toolbar, $canDo);

        if ($canDo->get('core.admin')) {
            $toolbar->preferences('com_dinkycal');
        }
    }
}
