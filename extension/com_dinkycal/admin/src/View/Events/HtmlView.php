<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Events;

defined('_JEXEC') or die;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $items;

    protected $pagination;

    protected $state;

    public function display($tpl = null)
    {
        $this->items      = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->state      = $this->get('State');

        $errors = $this->get('Errors');

        if (\count($errors)) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->addToolbar();

        return parent::display($tpl);
    }

    protected function addToolbar()
    {
        $canDo = ContentHelper::getActions('com_dinkycal');

        ToolbarHelper::title(Text::_('COM_DINKYCAL_MANAGER_EVENTS'), 'calendar');

        if ($canDo->get('core.admin')) {
            ToolbarHelper::preferences('com_dinkycal');
        }
    }
}
