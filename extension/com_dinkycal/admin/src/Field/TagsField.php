<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Field;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TagHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * The tags of an event: a multiple choice with a search box (Joomla's "fancy select") that also takes a
 * new title typed in, for users who may create tags - EventModel::save() turns the "#new#Title" values
 * the select sends into tags (TagHelper::resolve()).
 */
class TagsField extends ListField
{
    protected $type = 'Tags';

    protected function getInput()
    {
        $db       = Factory::getContainer()->get(DatabaseInterface::class);
        $values   = array_map('strval', (array) $this->value);
        $existing = array_map('intval', array_filter($values, 'ctype_digit'));
        $options  = TagHelper::options($db, $existing);
        $html     = [];

        foreach ($options as $id => $title) {
            $html[] = '<option value="' . (int) $id . '"' . (\in_array((string) $id, $values, true) ? ' selected' : '')
                . '>' . htmlspecialchars($title, ENT_COMPAT, 'UTF-8') . '</option>';
        }

        // Titles typed in on a form that was then not saved stay on the form.
        foreach ($values as $value) {
            if (str_starts_with($value, TagHelper::NEW_PREFIX)) {
                $html[] = '<option value="' . htmlspecialchars($value, ENT_COMPAT, 'UTF-8') . '" selected>'
                    . htmlspecialchars(substr($value, \strlen(TagHelper::NEW_PREFIX)), ENT_COMPAT, 'UTF-8') . '</option>';
            }
        }

        $mayCreate = Factory::getApplication()->getIdentity()->authorise('core.create', 'com_dinkycal');
        $custom    = $mayCreate ? ' allow-custom new-item-prefix="' . TagHelper::NEW_PREFIX . '"' : '';
        $hint      = Text::_($mayCreate ? 'COM_DINKYCAL_FIELD_TAGS_HINT_CREATE' : 'COM_DINKYCAL_FIELD_TAGS_HINT');

        Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
        Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');

        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->usePreset('choicesjs')
            ->useScript('webcomponent.field-fancy-select');

        return '<joomla-field-fancy-select placeholder="' . htmlspecialchars($hint, ENT_COMPAT, 'UTF-8') . '"' . $custom . '>'
            // An empty multiple select is not sent at all; this empty value says "no tags" when the last one is removed.
            . '<input type="hidden" name="' . $this->name . '" value="">'
            . '<select id="' . $this->id . '" name="' . $this->name . '" multiple>' . implode('', $html) . '</select>'
            . '</joomla-field-fancy-select>';
    }
}
