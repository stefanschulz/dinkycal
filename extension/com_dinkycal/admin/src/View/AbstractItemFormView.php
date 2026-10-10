<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\State;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Shared single-item edit view for a simple (title/alias/published, no versioning or
 * associations) admin form - used by Category\HtmlView, Event\HtmlView and Venue\HtmlView.
 */
abstract class AbstractItemFormView extends BaseHtmlView
{
    protected ?Form $form = null;

    protected ?object $item = null;

    protected ?State $state = null;

    abstract protected function getItemTask(): string;

    abstract protected function getToolbarIcon(): string;

    abstract protected function getNewTitleKey(): string;

    abstract protected function getEditTitleKey(): string;

    /**
     * Hook for a subclass that offers further ways to copy the record next to "Save as Copy" - e.g.
     * Event\HtmlView's "Save as Tour Copy". Only called for an existing record the user may copy.
     */
    protected function addExtraCopyButtons(Toolbar $childBar): void
    {
    }

    public function display($tpl = null): void
    {
        $model = $this->getModel();

        $this->form  = $model->getForm();
        // getItem() returns false (not null) on failure; normalise so it fits the ?object type.
        $this->item  = $model->getItem() ?: null;
        $this->state = $model->getState();

        // getErrors() is deprecated (removed in 7.0, without replacement) but is still how
        // AdminModel::save()/getItem() themselves report failures in Joomla 6.1 - no alternative exists yet.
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
        try {
            Factory::getApplication()->getInput()->set('hidemainmenu', true);
        } catch (\Exception) {
            // No application booted (shouldn't happen for a web request rendering a view) -
            // hiding the main menu is a non-essential cosmetic tweak, safe to skip.
        }

        $task       = $this->getItemTask();
        $user       = $this->getCurrentUser();
        $isNew      = ((int) $this->item->id === 0);
        $checkedOut = !(\is_null($this->item->checked_out) || $this->item->checked_out == $user->id);
        $canDo      = ContentHelper::getActions('com_dinkycal');
        $toolbar    = $this->getDocument()->getToolbar();

        ToolbarHelper::title(
            $isNew ? Text::_($this->getNewTitleKey()) : Text::_($this->getEditTitleKey()),
            $this->getToolbarIcon()
        );

        if (!$checkedOut && ($canDo->get('core.edit') || $canDo->get('core.create'))) {
            $toolbar->apply($task . '.apply');
        }

        $saveGroup = $toolbar->dropdownButton('save-group');
        $saveGroup->configure(
            function (Toolbar $childBar) use ($checkedOut, $canDo, $isNew, $task): void {
                if (!$checkedOut && ($canDo->get('core.edit') || $canDo->get('core.create'))) {
                    $childBar->save($task . '.save');
                }

                if (!$checkedOut && $canDo->get('core.create')) {
                    $childBar->save2new($task . '.save2new');
                }

                // Only meaningful for an existing record (there is nothing to copy yet on a
                // blank new-item form) - matches core's own FormView::addToolbar() gating.
                // Unlike save/save2new, core allows this even when checked out (copying the
                // saved row doesn't touch the checkout on the original), so this isn't gated
                // on !$checkedOut either.
                if (!$isNew && $canDo->get('core.create')) {
                    $childBar->save2copy($task . '.save2copy');
                    $this->addExtraCopyButtons($childBar);
                }
            }
        );

        if (empty($this->item->id)) {
            $toolbar->cancel($task . '.cancel', 'JTOOLBAR_CANCEL');
        } else {
            $toolbar->cancel($task . '.cancel');
        }
    }
}
