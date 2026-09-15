<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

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
        $data = Factory::getApplication()->getUserState('com_dinkycal.edit.category.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
