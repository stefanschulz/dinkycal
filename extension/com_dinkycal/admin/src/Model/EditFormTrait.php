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
            ? $app->getUserState('com_dinkycal.edit.' . $this->getName() . '.data', [])
            : [];

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
