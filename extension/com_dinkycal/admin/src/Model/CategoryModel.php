<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;

class CategoryModel extends AdminModel
{
    use EditFormTrait;

    /**
     * Events of a deleted category are left without one, not pointing at nothing, and the message says how many.
     * Done only for the categories that really got deleted.
     */
    public function delete(&$pks)
    {
        $db  = $this->getDatabase();
        $ids = array_values(array_filter(array_map('intval', (array) $pks)));

        if ($ids === []) {
            return parent::delete($pks);
        }

        $result = parent::delete($pks);

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__dinkycal_categories'))
                ->whereIn($db->quoteName('id'), $ids)
        );

        $deleted = array_values(array_diff($ids, array_map('intval', $db->loadColumn() ?: [])));

        if ($deleted === []) {
            return $result;
        }

        $now    = Factory::getDate()->toSql();
        $userId = (int) $this->getCurrentUser()->id;

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName('#__dinkycal_events'))
                ->set($db->quoteName('category_id') . ' = NULL')
                ->set($db->quoteName('modified') . ' = ' . $db->quote($now))
                ->set($db->quoteName('modified_by') . ' = ' . $userId)
                ->whereIn($db->quoteName('category_id'), $deleted)
        );
        $db->execute();

        $affected = (int) $db->getAffectedRows();

        if ($affected > 0) {
            Factory::getApplication()->enqueueMessage(Text::plural('COM_DINKYCAL_CATEGORIES_DELETED_EVENTS_UNCATEGORISED', $affected), 'notice');
            $this->cleanCache();
        }

        return $result;
    }
}
