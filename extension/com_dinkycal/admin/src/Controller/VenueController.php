<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\VenueHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Session\Session;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "venue.*" task,
 * not referenced directly anywhere in this codebase.
 */
class VenueController extends FormController
{
    protected $text_prefix = 'COM_DINKYCAL_VENUE';

    /**
     * AJAX endpoint backing the event edit form's "Save as venue" button (see
     * media/js/event-form.js) - turns the free-text location/address an admin already typed
     * into a reusable venue, without a separate trip through the full venue admin screen.
     * Responds with raw JSON and closes the request itself instead of going through a view,
     * matching the size of what this endpoint actually does.
     */
    public function quickCreate(): void
    {
        $this->app->getDocument()->setMimeEncoding('application/json');

        if (!Session::checkToken('post')) {
            $this->respondJson(['success' => false, 'message' => Text::_('JINVALID_TOKEN')]);
        }

        if (!$this->app->getIdentity()?->authorise('core.create', 'com_dinkycal')) {
            $this->respondJson(['success' => false, 'message' => Text::_('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED')]);
        }

        $title   = trim($this->input->getString('title', ''));
        $address = trim($this->input->getString('address', ''));

        if ($title === '') {
            $this->respondJson(['success' => false, 'message' => Text::_('COM_DINKYCAL_WARNING_PROVIDE_VALID_TITLE')]);
        }

        // The same name and address again: use that venue instead of making a second one.
        $found = VenueHelper::findSimilar(Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class), $title, $address);

        if ($found['exact'] !== null) {
            $this->respondJson([
                'success'  => true,
                'id'       => $found['exact']['id'],
                'title'    => $found['exact']['title'],
                'address'  => $found['exact']['address'],
                'existing' => true,
            ]);
        }

        $table = $this->getModel('Venue', '', [])->getTable();

        if (
            !$table->bind(['title' => $title, 'address' => $address, 'description' => '', 'published' => $this->app->getIdentity()->authorise('core.edit.state', 'com_dinkycal') ? 1 : 0])
            || !$table->check()
            || !$table->store()
        ) {
            $this->respondJson(['success' => false, 'message' => $table->getError()]);
        }

        // Venues with the same name (another address) or the same address (another name) are only reported.
        $this->respondJson([
            'success' => true,
            'id'      => (int) $table->id,
            'title'   => $table->title,
            'address' => $table->address,
            'similar' => array_map(static fn (array $v): string => $v['title'], \array_slice($found['similar'], 0, 5)),
        ]);
    }

    private function respondJson(array $payload): void
    {
        echo json_encode($payload);
        $this->app->close();
    }
}
