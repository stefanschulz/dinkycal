<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TagHelper;
use Dinkycal\Component\Dinkycal\Administrator\Helper\TourHelper;
use Joomla\CMS\Event\Finder\AfterSaveEvent as FinderAfterSaveEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\ParameterType;

class EventModel extends AdminModel
{
    use EditFormTrait {
        getForm as private loadEditForm;
    }

    // AdminModel defaults $batch_copymove to 'category_id' too, for its own core-#__categories
    // copy/move mechanism (expects a "catid" column). Disabling it here is what lets the plain
    // batch_commands dispatch below handle our "category_id" as a simple FK reassignment instead.
    protected $batch_copymove = '';

    protected $batch_commands = [
        'category_id' => 'batchCategory',
        'tour'        => 'batchTour',
        'venue_id'    => 'batchVenue',
        'tags_add'    => 'batchTagsAdd',
        'tags_remove' => 'batchTagsRemove',
    ];

    /**
     * The venue and category lists offer published entries only - plus the ones the saved event already uses.
     * Without them the field would fall back to "none" and the next save would drop the assignment.
     */
    public function getForm($data = [], $loadData = true): Form|bool
    {
        $form = $this->loadEditForm($data, $loadData);
        $id   = (int) ($data['id'] ?? 0) ?: (int) $this->getState($this->getName() . '.id');

        if ($form && $id > 0) {
            foreach (['venue_id', 'category_id'] as $field) {
                $form->setFieldAttribute(
                    $field,
                    'sql_where',
                    'published = 1 OR id = (SELECT ' . $field . ' FROM #__dinkycal_events WHERE id = ' . $id . ')'
                );
            }
        }

        return $form;
    }

    /** The tags of the event, for the form (a form-only field: there is no column of this name). */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item) {
            $item->tag_ids = (int) $item->id > 0 ? TagHelper::idsForEvent($this->getDatabase(), (int) $item->id) : [];
        }

        return $item;
    }

    /** Deleting events takes their tag assignments with them. */
    public function delete(&$pks)
    {
        $deleted = parent::delete($pks);

        $db = $this->getDatabase();
        $db->setQuery(
            'DELETE FROM ' . $db->quoteName('#__dinkycal_event_tag_map')
            . ' WHERE ' . $db->quoteName('event_id') . ' NOT IN (SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__dinkycal_events') . ')'
        );
        $db->execute();

        return $deleted;
    }

    /** Publishing from the list leaves out the events that have no category, and says how many. */
    public function publish(&$pks, $value = 1)
    {
        $pks = array_values(array_filter(array_map('intval', (array) $pks)));

        if ((int) $value === 1 && $pks !== []) {
            $db = $this->getDatabase();
            $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__dinkycal_events'))
                    ->whereIn($db->quoteName('id'), $pks)
                    ->where($db->quoteName('category_id') . ' IS NULL')
                    // The ones already published stay as they are: nothing to report for them.
                    ->where($db->quoteName('published') . ' <> 1')
            );
            $without = array_map('intval', $db->loadColumn() ?: []);

            if ($without !== []) {
                // By reference: the controller's "n items published" counts what is left.
                $pks = array_values(array_diff($pks, $without));
                Factory::getApplication()->enqueueMessage(Text::plural('COM_DINKYCAL_EVENTS_NOT_PUBLISHED_WITHOUT_CATEGORY', \count($without)), 'warning');

                if ($pks === []) {
                    return true;
                }
            }
        }

        return parent::publish($pks, $value);
    }

    public function save($data)
    {
        // Without "Edit State" the status is not part of the request: the stored one counts.
        $published = $data['published'] ?? null;

        if ($published === null) {
            $stored    = (int) ($data['id'] ?? 0) > 0 ? $this->getItem((int) $data['id']) : null;
            $published = $stored->published ?? 0;
        }

        if ((int) $published === 1 && empty($data['category_id'])) {
            // setError() is deprecated, but it is how FormController::save() learns why: it keeps the input
            // and shows the form again, where an exception ends in an error page.
            $this->setError(Text::_('COM_DINKYCAL_WARNING_CATEGORY_REQUIRED'));

            return false;
        }

        // "Leave the tour" and "Add to a tour" are form-only fields (there are no columns of these names).
        $join = (string) ($data['join_tour'] ?? '');

        unset($data['join_tour']);

        if (!empty($data['leave_tour'])) {
            $data['tour'] = '';
        } elseif ($join !== '' && $this->tourExists($join)) {
            // Only an existing tour can be joined: a made-up key would start a tour of one.
            $data['tour'] = $join;
        }

        // The tags are a form-only field, written to the assignment table once the event has an id.
        $tagValues = \array_key_exists('tag_ids', $data) ? (array) $data['tag_ids'] : null;

        unset($data['tag_ids']);

        $saved = parent::save($data);

        if ($saved) {
            $this->dissolveSingleTours();

            if ($tagValues !== null) {
                $this->saveTags((int) $this->getState($this->getName() . '.id'), $tagValues);
            }
        }

        return $saved;
    }

    /**
     * @param array<int|string, mixed> $values tag ids, and titles marked with TagHelper::NEW_PREFIX for new tags
     */
    private function saveTags(int $eventId, array $values): void
    {
        if ($eventId <= 0) {
            return;
        }

        $db     = $this->getDatabase();
        $result = TagHelper::resolve(
            $db,
            $values,
            Factory::getApplication()->getIdentity()->authorise('core.create', 'com_dinkycal'),
            Factory::getApplication()->getIdentity()->authorise('core.edit.state', 'com_dinkycal'),
            fn () => $this->getTable('Tag')
        );

        $before = TagHelper::idsForEvent($db, $eventId);

        TagHelper::replaceForEvent($db, $eventId, $result['ids']);

        $after = TagHelper::idsForEvent($db, $eventId);

        sort($before);
        sort($after);

        if ($before !== $after) {
            $this->reindexEvents([$eventId]);
        }

        if ($result['created'] > 0) {
            Factory::getApplication()->enqueueMessage(Text::plural('COM_DINKYCAL_TAGS_CREATED_ON_SAVE', $result['created']), 'message');
        }

        if ($result['skipped'] > 0) {
            Factory::getApplication()->enqueueMessage(Text::plural('COM_DINKYCAL_TAGS_SKIPPED_ON_SAVE', $result['skipped']), 'warning');
        }
    }

    /**
     * Batch: put these tags on the selected events (what they carry stays).
     *
     * @param int[] $value tag ids
     */
    protected function batchTagsAdd($value, $pks, $contexts): bool
    {
        return $this->changeTags('add', (array) $value, (array) $pks);
    }

    /**
     * Batch: take these tags off the selected events.
     *
     * @param int[] $value tag ids
     */
    protected function batchTagsRemove($value, $pks, $contexts): bool
    {
        return $this->changeTags('remove', (array) $value, (array) $pks);
    }

    /**
     * Smart Search indexes an event when it is saved - before its tags are written. Telling the search
     * adapter again, once they are, puts the tags into the index too (nothing happens without the adapter).
     *
     * @param int[] $eventIds
     */
    private function reindexEvents(array $eventIds): void
    {
        try {
            PluginHelper::importPlugin('finder');

            $dispatcher = Factory::getApplication()->getDispatcher();

            foreach ($eventIds as $eventId) {
                $table = $this->getTable();

                if (!$table->load((int) $eventId)) {
                    continue;
                }

                $dispatcher->dispatch('onFinderAfterSave', new FinderAfterSaveEvent('onFinderAfterSave', [
                    'context' => 'com_dinkycal.event',
                    'subject' => $table,
                    'isNew'   => false,
                ]));
            }
        } catch (\Throwable) {
            // The search index is a convenience: it must never get in the way of saving an event.
        }
    }

    private function changeTags(string $mode, array $tagIds, array $pks): bool
    {
        if (!$this->user->authorise('core.edit', 'com_dinkycal')) {
            // setError() is deprecated (removed in 7.0, without replacement) - see batchCategory().
            $this->setError(Text::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'));

            return false;
        }

        $db     = $this->getDatabase();
        $tagIds = array_values(array_filter(array_map('intval', $tagIds)));
        $pks    = array_values(array_filter(array_map('intval', $pks)));

        if ($tagIds === [] || $pks === []) {
            return true;
        }

        if ($mode === 'add') {
            // Only tags that exist can be put on events.
            $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__dinkycal_tags'))
                    ->whereIn($db->quoteName('id'), $tagIds)
                    ->where($db->quoteName('published') . ' <> -2')
            );

            TagHelper::add($db, $pks, array_map('intval', $db->loadColumn() ?: []));
        } else {
            TagHelper::remove($db, $pks, $tagIds);
        }

        $this->reindexEvents($pks);

        $this->cleanCache();

        return true;
    }

    private function tourExists(string $tour): bool
    {
        if (preg_match(TourHelper::KEY_PATTERN, $tour) !== 1) {
            return false;
        }

        $db = $this->getDatabase();

        $db->setQuery(
            $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__dinkycal_events'))
                ->where($db->quoteName('tour') . ' = :tour')
                ->bind(':tour', $tour)
                ->setLimit(1)
        );

        return (bool) $db->loadResult();
    }

    /** A tour of one date is none: whoever stayed behind when the others left it is released too. */
    private function dissolveSingleTours(): void
    {
        $db = $this->getDatabase();
        $t  = $db->quoteName('tour');
        $e  = $db->quoteName('#__dinkycal_events');

        $db->setQuery(
            'UPDATE ' . $e . ' SET ' . $t . ' = ' . $db->quote('')
            . ' WHERE ' . $t . ' <> ' . $db->quote('') . ' AND ' . $t . ' IN ('
            . 'SELECT ' . $t . ' FROM (SELECT ' . $t . ' FROM ' . $e . ' WHERE ' . $t . ' <> ' . $db->quote('')
            . ' GROUP BY ' . $t . ' HAVING COUNT(*) = 1) AS ' . $db->quoteName('single_tours') . ')'
        );
        $db->execute();
    }

    /**
     * "Save as Copy" makes the copy another date of the original's tour: both share one tour key,
     * created now when the original was not part of a tour yet. Venue, place and everything else
     * stay independent per event (a tour plays a different venue each night).
     */
    public function joinTour(int $sourceId, int $copyId): void
    {
        if ($sourceId <= 0 || $copyId <= 0 || $sourceId === $copyId) {
            return;
        }

        $db = $this->getDatabase();

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('tour'))
                ->from($db->quoteName('#__dinkycal_events'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $sourceId, ParameterType::INTEGER)
        );

        $tour = (string) $db->loadResult();

        if ($tour === '') {
            $tour = self::newTourKey();
        }

        $this->setTour([$sourceId, $copyId], $tour);
    }

    /** A new, random tour key - tours are just a shared value, there is no tour record. */
    public static function newTourKey(): string
    {
        return bin2hex(random_bytes(8));
    }

    /**
     * @param int[] $ids
     */
    private function setTour(array $ids, string $tour): void
    {
        $db  = $this->getDatabase();
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if ($ids === []) {
            return;
        }

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName('#__dinkycal_events'))
                ->set($db->quoteName('tour') . ' = :tour')
                ->whereIn($db->quoteName('id'), $ids)
                ->bind(':tour', $tour)
        );
        $db->execute();
    }

    /**
     * Batch: "group" makes the selected events one tour (they join the tour one of them already
     * belongs to, else a new one), "ungroup" takes them out of their tours.
     */
    protected function batchTour($value, $pks, $contexts): bool
    {
        if (!$this->user->authorise('core.edit', 'com_dinkycal')) {
            // setError() is deprecated (removed in 7.0, without replacement) - see batchCategory().
            $this->setError(Text::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'));

            return false;
        }

        $pks = array_values(array_filter(array_map('intval', (array) $pks)));

        if ($pks === []) {
            return true;
        }

        if ($value === 'ungroup') {
            $this->setTour($pks, '');
            $this->dissolveSingleTours();
            $this->cleanCache();

            return true;
        }

        // An existing tour picked from the list: the selected events become further dates of it.
        // "group" looks like a key too, so it is told apart first.
        if ($value !== 'group' && preg_match(TourHelper::KEY_PATTERN, (string) $value) === 1) {
            if (!$this->tourExists((string) $value)) {
                $this->setError(Text::_('COM_DINKYCAL_BATCH_TOUR_INVALID'));

                return false;
            }

            $this->setTour($pks, (string) $value);
            $this->dissolveSingleTours();
            $this->cleanCache();

            return true;
        }

        if ($value !== 'group') {
            return true;
        }

        $db = $this->getDatabase();
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('tour'))
                ->from($db->quoteName('#__dinkycal_events'))
                ->whereIn($db->quoteName('id'), $pks)
                ->where($db->quoteName('tour') . ' <> ' . $db->quote(''))
                ->order($db->quoteName('date_from') . ' ASC')
        );

        $this->setTour($pks, (string) ($db->loadResult() ?: self::newTourKey()));
        $this->dissolveSingleTours();
        $this->cleanCache();

        return true;
    }

    /**
     * Batch: a number sets that venue on the selected events (their free-text place and address are
     * cleared - the venue replaces them), "remove" detaches the venue but keeps its name and address
     * as the event's free text, so nothing is lost.
     */
    protected function batchVenue($value, $pks, $contexts): bool
    {
        if (!$this->user->authorise('core.edit', 'com_dinkycal')) {
            // setError() is deprecated (removed in 7.0, without replacement) - see batchCategory().
            $this->setError(Text::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'));

            return false;
        }

        $pks = array_values(array_filter(array_map('intval', (array) $pks)));

        if ($pks === []) {
            return true;
        }

        $db   = $this->getDatabase();
        $now  = Factory::getDate()->toSql();
        $user = (int) $this->user->id;

        if ($value === 'remove') {
            $db->setQuery(
                'UPDATE ' . $db->quoteName('#__dinkycal_events') . ' AS ' . $db->quoteName('a')
                . ' INNER JOIN ' . $db->quoteName('#__dinkycal_venues') . ' AS ' . $db->quoteName('v')
                . ' ON ' . $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id')
                . ' SET ' . $db->quoteName('a.location') . ' = ' . $db->quoteName('v.title') . ', '
                . $db->quoteName('a.address') . ' = ' . $db->quoteName('v.address') . ', '
                . $db->quoteName('a.venue_id') . ' = NULL, '
                . $db->quoteName('a.modified') . ' = ' . $db->quote($now) . ', '
                . $db->quoteName('a.modified_by') . ' = ' . $user
                . ' WHERE ' . $db->quoteName('a.id') . ' IN (' . implode(',', $pks) . ')'
            );
            $db->execute();
            $this->cleanCache();

            return true;
        }

        $venueId = (int) $value;

        $db->setQuery(
            $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__dinkycal_venues'))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('published') . ' <> -2')
                ->bind(':id', $venueId, ParameterType::INTEGER)
        );

        if ($venueId <= 0 || !$db->loadResult()) {
            $this->setError(Text::_('COM_DINKYCAL_BATCH_VENUE_INVALID'));

            return false;
        }

        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName('#__dinkycal_events'))
                ->set($db->quoteName('venue_id') . ' = :venue')
                ->set($db->quoteName('location') . ' = ' . $db->quote(''))
                ->set($db->quoteName('address') . ' = ' . $db->quote(''))
                ->set($db->quoteName('modified') . ' = :now')
                ->set($db->quoteName('modified_by') . ' = :user')
                ->whereIn($db->quoteName('id'), $pks)
                ->bind(':venue', $venueId, ParameterType::INTEGER)
                ->bind(':now', $now)
                ->bind(':user', $user, ParameterType::INTEGER)
        );
        $db->execute();
        $this->cleanCache();

        return true;
    }

    /**
     * Mirrors AdminModel::batchAccess()/batchLanguage() exactly, including their use of the
     * deprecated setError()/getError(): FormController::batch() (unmodified core code) reads
     * $model->getError() after a false return to report the failure to the user - there's no
     * other hook into that reporting path in Joomla 6.1, so the three calls below are
     * intentional, not an oversight.
     */
    protected function batchCategory($value, $pks, $contexts): bool
    {
        $categoryId = (int) $value ?: null;

        foreach ($pks as $pk) {
            if (!$this->user->authorise('core.edit', 'com_dinkycal')) {
                // setError() is deprecated (removed in 7.0, without replacement) - see docblock above.
                $this->setError(Text::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'));

                return false;
            }

            $this->table->reset();
            $this->table->load($pk);
            $this->table->category_id = $categoryId;

            try {
                $this->table->check();
            } catch (\Exception $e) {
                // setError() is deprecated (removed in 7.0, without replacement) - see docblock above.
                $this->setError($e->getMessage());

                return false;
            }

            if (!$this->table->store()) {
                // setError()/getError() are deprecated (removed in 7.0, without replacement) - see docblock above.
                $this->setError($this->table->getError());

                return false;
            }
        }

        $this->cleanCache();

        return true;
    }
}
