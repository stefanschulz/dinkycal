<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;

class EventModel extends AdminModel
{
    // AdminModel defaults $batch_copymove to 'category_id' too, for its own core-#__categories
    // copy/move mechanism (expects a "catid" column). Disabling it here is what lets the plain
    // batch_commands dispatch below handle our "category_id" as a simple FK reassignment instead.
    protected $batch_copymove = '';

    protected $batch_commands = [
        'category_id' => 'batchCategory',
    ];

    public function getForm($data = [], $loadData = true): Form|bool
    {
        $form = $this->loadForm(
            'com_dinkycal.event',
            'event',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    protected function loadFormData()
    {
        try {
            $app = Factory::getApplication();
        } catch (\Exception) {
            $app = null;
        }

        $data = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState('com_dinkycal.edit.event.data', [])
            : [];

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    /**
     * Mirrors AdminModel::batchAccess()/batchLanguage() exactly, including their use of the
     * deprecated setError()/getError(): FormController::batch() (unmodified core code) reads
     * $model->getError() after a false return to report the failure to the user - there's no
     * other hook into that reporting path in Joomla 6.1, so the three calls below are
     * intentional, not an oversight.
     */
    protected function batchCategory($value, $pks, $contexts): bool
    {
        $categoryId = (int) $value ?: null;

        foreach ($pks as $pk) {
            if (!$this->user->authorise('core.edit', 'com_dinkycal')) {
                // setError() is deprecated (removed in 7.0, without replacement) - see docblock above.
                $this->setError(Text::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'));

                return false;
            }

            $this->table->reset();
            $this->table->load($pk);
            $this->table->category_id = $categoryId;

            try {
                $this->table->check();
            } catch (\Exception $e) {
                // setError() is deprecated (removed in 7.0, without replacement) - see docblock above.
                $this->setError($e->getMessage());

                return false;
            }

            if (!$this->table->store()) {
                // setError()/getError() are deprecated (removed in 7.0, without replacement) - see docblock above.
                $this->setError($this->table->getError());

                return false;
            }
        }

        $this->cleanCache();

        return true;
    }
}
