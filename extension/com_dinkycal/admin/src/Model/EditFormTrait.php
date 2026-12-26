<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;

/**
 * The edit form of an AdminModel of this component and the data it starts with. Everything is derived
 * from the model's own name ("event", "category", "venue"): the form definition forms/<name>.xml
 * and the session key "com_dinkycal.edit.<name>.data" where FormController keeps what the user
 * entered before a failed save.
 */
trait EditFormTrait
{
    public function getForm($data = [], $loadData = true): Form|bool
    {
        $name = $this->getName();
        $form = $this->loadForm(
            'com_dinkycal.' . $name,
            $name,
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (empty($form)) {
            return false;
        }

        // Without "Edit State" the status cannot be chosen: the field is locked and whatever a request sends for it
        // is dropped (as core does for articles). A new item starts unpublished.
        if (!$this->mayEditState()) {
            $form->setFieldAttribute('published', 'disabled', 'true');
            $form->setFieldAttribute('published', 'filter', 'unset');

            if (!((int) ($data['id'] ?? 0) ?: (int) $this->getState($name . '.id'))) {
                $form->setValue('published', null, 0);
            }
        }

        return $form;
    }

    protected function prepareTable($table)
    {
        // The tables' own default would publish some new items (tags).
        if (empty($table->id) && !$this->mayEditState()) {
            $table->published = 0;
        }
    }

    private function mayEditState(): bool
    {
        return $this->getCurrentUser()->authorise('core.edit.state', 'com_dinkycal');
    }

    protected function loadFormData()
    {
        try {
            $app = Factory::getApplication();
        } catch (\Exception) {
            $app = null;
        }

        $data = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState('com_dinkycal.edit.' . $this->getName() . '.data', [])
            : [];

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
