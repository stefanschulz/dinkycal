<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventModel;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "event.*" task,
 * not referenced directly anywhere in this codebase.
 */
class EventController extends FormController
{
    protected $text_prefix = 'COM_DINKYCAL_EVENT';

    /** A copy made with "Save as Copy" becomes another date of the original's tour. */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        if ($this->getTask() === 'save2copy' && $model instanceof EventModel) {
            $model->joinTour($this->input->getInt('id'), (int) $model->getState($model->getName() . '.id'));
        }
    }

    public function batch($model = null): bool
    {
        $this->checkToken();

        $model = $this->getModel('Event', '', []);

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=events' . $this->getRedirectToListAppend(), false));

        return parent::batch($model);
    }
}
