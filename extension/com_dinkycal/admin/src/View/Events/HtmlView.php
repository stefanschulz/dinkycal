<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Events;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventsModel;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\State;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected array $items = [];

    protected ?Pagination $pagination = null;

    protected ?State $state = null;

    public function display($tpl = null): void
    {
        /** @var EventsModel $model */
        $model = $this->getModel();

        $this->items      = (array) $model->getItems();
        $this->pagination = $model->getPagination();
        $this->state      = $model->getState();

        // getErrors() is deprecated (removed in 7.0, without replacement) but is still how
        // ListModel::getItems() itself reports a failed query in Joomla 6.1 - no alternative exists yet.
        $errors = $model->getErrors();

        if (\count($errors)) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $canDo = ContentHelper::getActions('com_dinkycal');

        ToolbarHelper::title(Text::_('COM_DINKYCAL_MANAGER_EVENTS'), 'calendar');

        if ($canDo->get('core.admin')) {
            ToolbarHelper::preferences('com_dinkycal');
        }
    }
}
