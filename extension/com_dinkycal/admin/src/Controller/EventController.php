<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\EventModel;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Joomla\Input\Input;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "event.*" task,
 * not referenced directly anywhere in this codebase.
 */
class EventController extends FormController
{
    protected $text_prefix = 'COM_DINKYCAL_EVENT';

    /** Set while a "Save as Tour Copy" is being handled as the core's "Save as Copy". */
    private bool $copyJoinsTour = false;

    public function __construct($config = [], ?MVCFactoryInterface $factory = null, ?CMSApplicationInterface $app = null, ?Input $input = null, ?FormFactoryInterface $formFactory = null)
    {
        parent::__construct($config, $factory, $app, $input, $formFactory);

        $this->registerTask('save2tour', 'save');
    }

    /**
     * "Save as Tour Copy" is the core's "Save as Copy" (it checks the original in, resets the id and
     * saves the rest like Apply) - the only difference is that the copy then joins the tour of the
     * original. Plain "Save as Copy" stays an independent event.
     */
    public function save($key = null, $urlVar = null)
    {
        $task   = $this->getTask();
        $isCopy = \in_array($task, ['save2copy', 'save2tour'], true);

        // A copy is saved unpublished: it nearly always needs changes (date, venue, text) before it should show up.
        // The form's own status is overridden, as the core does for its articles.
        if ($isCopy) {
            $form              = $this->input->post->get('jform', [], 'array');
            $form['published'] = 0;

            $this->input->post->set('jform', $form);
        }

        if ($task === 'save2tour') {
            $this->copyJoinsTour = true;
            $this->task          = 'save2copy';
        }

        $saved = parent::save($key, $urlVar);

        if ($isCopy && $saved) {
            $this->app->enqueueMessage(Text::sprintf('COM_DINKYCAL_EVENT_COPY_UNPUBLISHED', Text::_('JUNPUBLISHED')), 'notice');
        }

        return $saved;
    }

    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        if ($this->copyJoinsTour && $model instanceof EventModel) {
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
