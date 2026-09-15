<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "event.*" task,
 * not referenced directly anywhere in this codebase.
 */
class EventController extends FormController
{
    protected $text_prefix = 'COM_DINKYCAL_EVENT';

    public function batch($model = null): bool
    {
        $this->checkToken();

        $model = $this->getModel('Event', '', []);

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=events' . $this->getRedirectToListAppend(), false));

        return parent::batch($model);
    }
}
