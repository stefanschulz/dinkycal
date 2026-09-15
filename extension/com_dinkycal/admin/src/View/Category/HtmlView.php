<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Category;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\CategoryModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\State;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected ?Form $form = null;

    protected ?object $item = null;

    protected ?State $state = null;

    public function display($tpl = null): void
    {
        /** @var CategoryModel $model */
        $model = $this->getModel();

        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->state = $model->getState();

        $errors = $model->getErrors();

        if (\count($errors)) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->addToolbar();

        $this->form->addControlField('task');

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $user       = $this->getCurrentUser();
        $isNew      = ((int) $this->item->id === 0);
        $checkedOut = !(\is_null($this->item->checked_out) || $this->item->checked_out == $user->id);
        $canDo      = ContentHelper::getActions('com_dinkycal');
        $toolbar    = $this->getDocument()->getToolbar();

        ToolbarHelper::title(
            $isNew ? Text::_('COM_DINKYCAL_MANAGER_CATEGORY_NEW') : Text::_('COM_DINKYCAL_MANAGER_CATEGORY_EDIT'),
            'folder'
        );

        if (!$checkedOut && ($canDo->get('core.edit') || $canDo->get('core.create'))) {
            $toolbar->apply('category.apply');
        }

        $saveGroup = $toolbar->dropdownButton('save-group');
        $saveGroup->configure(
            function (Toolbar $childBar) use ($checkedOut, $canDo, $isNew): void {
                if (!$checkedOut && ($canDo->get('core.edit') || $canDo->get('core.create'))) {
                    $childBar->save('category.save');
                }

                if (!$checkedOut && $canDo->get('core.create')) {
                    $childBar->save2new('category.save2new');
                }
            }
        );

        if (empty($this->item->id)) {
            $toolbar->cancel('category.cancel', 'JTOOLBAR_CANCEL');
        } else {
            $toolbar->cancel('category.cancel');
        }
    }
}
