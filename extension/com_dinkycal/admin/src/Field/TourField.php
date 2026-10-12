<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Field;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TourHelper;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * A list of the existing tours (see TourHelper), after the options the form XML gives it. Used with
 * the "fancy select" layout so a long list can be searched by typing.
 */
class TourField extends ListField
{
    protected $type = 'Tour';

    protected function getOptions()
    {
        $options = parent::getOptions();

        foreach (TourHelper::options() as $key => $label) {
            $options[] = HTMLHelper::_('select.option', $key, $label);
        }

        return $options;
    }
}
