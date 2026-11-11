<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\AdminModel;

class TagModel extends AdminModel
{
    use EditFormTrait;

    /**
     * Deleting a tag takes it off its events (the events themselves stay unchanged).
     */
    public function delete(&$pks)
    {
        $deleted = parent::delete($pks);

        $db = $this->getDatabase();
        $db->setQuery(
            'DELETE FROM ' . $db->quoteName('#__dinkycal_event_tag_map')
            . ' WHERE ' . $db->quoteName('tag_id') . ' NOT IN (SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__dinkycal_tags') . ')'
        );
        $db->execute();

        return $deleted;
    }
}
