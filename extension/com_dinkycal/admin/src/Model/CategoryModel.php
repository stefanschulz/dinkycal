<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;

class CategoryModel extends AdminModel
{
    public function getForm($data = [], $loadData = true): Form|bool
    {
        $form = $this->loadForm(
            'com_dinkycal.category',
            'category',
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
            ? $app->getUserState('com_dinkycal.edit.category.data', [])
            : [];

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
