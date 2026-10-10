<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;

/**
 * The form data of an edit form: what the user entered before a failed save (kept in the session by
 * FormController under "com_dinkycal.edit.<name>.data"), else the stored record. The same for every
 * AdminModel of this component - <name> is the model's own name ("event", "category", "venue").
 */
trait EditFormDataTrait
{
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
