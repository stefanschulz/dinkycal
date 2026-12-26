<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\MapPictureHelper;
use Dinkycal\Component\Dinkycal\Administrator\Helper\VenueHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

class VenueModel extends AdminModel
{
    use EditFormTrait;

    /**
     * Saving a venue that exists already (same name, or the same address under another name) is allowed - the
     * names can differ in spelling on purpose - but the admin is told, with the way out (merge in the list).
     */
    public function save($data)
    {
        $id     = (int) ($data['id'] ?? 0);
        $before = $id > 0 ? $this->getItem($id) : null;

        // A new map picture is checked first, so that a refused one saves nothing.
        $sent    = (string) ($data['map_picture'] ?? '');
        $picture = $sent === '' ? null : MapPictureHelper::decode($sent);

        unset($data['map_picture']);

        if ($sent !== '' && $picture === null) {
            // setError() is deprecated, but it is how FormController::save() learns why and keeps the input.
            $this->setError(Text::_('COM_DINKYCAL_WARNING_INVALID_PICTURE'));

            return false;
        }

        $saved = parent::save($data);

        if (!$saved) {
            return false;
        }

        if ($picture !== null) {
            $this->setPicture((int) $this->getState($this->getName() . '.id'), $picture);
        }

        $title   = (string) ($data['title'] ?? '');
        $address = (string) ($data['address'] ?? '');
        $changed = $before === null
            || VenueHelper::normalizeTitle((string) $before->title) !== VenueHelper::normalizeTitle($title)
            || VenueHelper::normalizeAddress((string) $before->address) !== VenueHelper::normalizeAddress($address);

        if ($changed) {
            $savedId = (int) $this->getState($this->getName() . '.id');
            $found   = VenueHelper::findSimilar($this->getDatabase(), $title, $address, $savedId);
            $others  = array_merge($found['exact'] ? [$found['exact']] : [], $found['similar']);

            if ($others !== []) {
                $names = array_map(static fn (array $v): string => $v['title'] . ' (#' . $v['id'] . ')', \array_slice($others, 0, 5));

                Factory::getApplication()->enqueueMessage(Text::sprintf('COM_DINKYCAL_VENUE_DUPLICATE_WARNING', implode(', ', $names)), 'warning');
            }
        }

        return true;
    }

    private function setPicture(int $id, string $bytes): void
    {
        $db = $this->getDatabase();
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('map_image'))
                ->from($db->quoteName('#__dinkycal_venues'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        );

        $old  = (string) $db->loadResult();
        $path = MapPictureHelper::store($id, $bytes);

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName('#__dinkycal_venues'))
                ->set($db->quoteName('map_image') . ' = :path')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':path', $path)
                ->bind(':id', $id, ParameterType::INTEGER)
        );
        $db->execute();

        if ($old !== $path) {
            MapPictureHelper::removeUnused($db, $old);
        }

        $this->cleanCache();
    }

    /**
     * Deleting a venue (from the trash) must not take the place away from the events that use it: they keep its name and
     * address as their own free text, and are told so. Done only for the venues that really got deleted - a venue that is
     * not in the trash, or that the user may not delete, stays and so do its events.
     */
    public function delete(&$pks)
    {
        $db  = $this->getDatabase();
        $ids = array_values(array_filter(array_map('intval', (array) $pks)));

        if ($ids === []) {
            return parent::delete($pks);
        }

        // What the events will need, read while the venues still exist.
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'title', 'address', 'map_image']))
                ->from($db->quoteName('#__dinkycal_venues'))
                ->whereIn($db->quoteName('id'), $ids)
        );

        $venues = $db->loadAssocList('id') ?: [];
        $result = parent::delete($pks);

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__dinkycal_venues'))
                ->whereIn($db->quoteName('id'), $ids)
        );

        $kept     = array_map('intval', $db->loadColumn() ?: []);
        $affected = 0;
        $now      = Factory::getDate()->toSql();
        $userId   = (int) Factory::getApplication()->getIdentity()->id;

        foreach ($venues as $id => $venue) {
            $id = (int) $id;

            if (\in_array($id, $kept, true)) {
                continue;
            }

            MapPictureHelper::removeUnused($db, (string) $venue['map_image']);

            $title   = (string) $venue['title'];
            $address = (string) $venue['address'];

            $db->setQuery(
                $db->createQuery()
                    ->update($db->quoteName('#__dinkycal_events'))
                    ->set($db->quoteName('location') . ' = :title')
                    ->set($db->quoteName('address') . ' = :address')
                    ->set($db->quoteName('venue_id') . ' = NULL')
                    ->set($db->quoteName('modified') . ' = :now')
                    ->set($db->quoteName('modified_by') . ' = :user')
                    ->where($db->quoteName('venue_id') . ' = :id')
                    ->bind(':title', $title)
                    ->bind(':address', $address)
                    ->bind(':now', $now)
                    ->bind(':user', $userId, ParameterType::INTEGER)
                    ->bind(':id', $id, ParameterType::INTEGER)
            );
            $db->execute();

            $affected += (int) $db->getAffectedRows();
        }

        if ($affected > 0) {
            Factory::getApplication()->enqueueMessage(Text::plural('COM_DINKYCAL_VENUES_DELETED_EVENTS_KEPT_TEXT', $affected), 'notice');
            $this->cleanCache();
        }

        return $result;
    }

    /**
     * Merges venues into one: the events of the others are moved to the venue to keep, the others are deleted.
     *
     * @param int   $keep the venue that stays
     * @param int[] $ids  all venues involved (including $keep)
     *
     * @return array{events: int, removed: list<array{title: string, address: string}>}
     *
     * @throws \RuntimeException when the selection does not make sense
     */
    public function merge(int $keep, array $ids): array
    {
        $ids    = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $others = array_values(array_diff($ids, [$keep]));

        if ($keep <= 0 || !\in_array($keep, $ids, true) || $others === []) {
            throw new \RuntimeException(Text::_('COM_DINKYCAL_VENUES_MERGE_INVALID'));
        }

        $db = $this->getDatabase();

        $db->transactionStart();

        try {
            $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName(['id', 'title', 'address', 'map_image']))
                    ->from($db->quoteName('#__dinkycal_venues'))
                    ->whereIn($db->quoteName('id'), $ids)
            );

            $found = $db->loadAssocList('id') ?: [];

            if (\count($found) !== \count($ids)) {
                throw new \RuntimeException(Text::_('COM_DINKYCAL_VENUES_MERGE_INVALID'));
            }

            $db->setQuery(
                $db->createQuery()
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__dinkycal_events'))
                    ->whereIn($db->quoteName('venue_id'), $others)
            );

            $events = (int) $db->loadResult();

            $db->setQuery(
                $db->createQuery()
                    ->update($db->quoteName('#__dinkycal_events'))
                    ->set($db->quoteName('venue_id') . ' = :keep')
                    ->whereIn($db->quoteName('venue_id'), $others)
                    ->bind(':keep', $keep, ParameterType::INTEGER)
            );
            $db->execute();

            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName('#__dinkycal_venues'))
                    ->whereIn($db->quoteName('id'), $others)
            );
            $db->execute();

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e instanceof \RuntimeException ? $e : new \RuntimeException($e->getMessage(), 0, $e);
        }

        $this->cleanCache();

        $removed = [];

        foreach ($others as $id) {
            MapPictureHelper::removeUnused($db, (string) $found[$id]['map_image']);
            $removed[] = ['title' => (string) $found[$id]['title'], 'address' => (string) $found[$id]['address']];
        }

        return ['events' => $events, 'removed' => $removed];
    }
}
