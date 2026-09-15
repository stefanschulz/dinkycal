<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Categories;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\CategoriesModel;
use Dinkycal\Component\Dinkycal\Administrator\View\AdminListViewTrait;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\State;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    use AdminListViewTrait;

    public ?Form $filterForm = null;

    public array $activeFilters = [];

    protected array $items = [];

    protected ?Pagination $pagination = null;

    protected ?State $state = null;

    public function display($tpl = null): void
    {
        /** @var CategoriesModel $model */
        $model = $this->getModel();

        $this->items         = (array) $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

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

    protected function addToolbar(): void
    {
        $canDo   = ContentHelper::getActions('com_dinkycal');
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_DINKYCAL_MANAGER_CATEGORIES'), 'folder');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('category.add');
        }

        if ($canDo->get('core.edit.state') || $canDo->get('core.admin')) {
            $dropdown = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->toggleSplit(false)
                ->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')
                ->listCheck(true);

            $dropdown->configure(
                function (Toolbar $childBar) use ($canDo): void {
                    $childBar->publish('categories.publish')->listCheck(true);
                    $childBar->unpublish('categories.unpublish')->listCheck(true);

                    if ($canDo->get('core.admin')) {
                        $childBar->checkin('categories.checkin')->listCheck(true);
                    }

                    if ((int) $this->state->get('filter.published') !== -2) {
                        $childBar->trash('categories.trash')->listCheck(true);
                    }
                }
            );
        }

        if ((int) $this->state->get('filter.published') === -2 && $canDo->get('core.delete')) {
            $toolbar->delete('categories.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
        }

        if ($canDo->get('core.admin')) {
            $toolbar->preferences('com_dinkycal');
        }
    }
}
