<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Helper\TourHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

class EventModel extends AdminModel
{
    use EditFormTrait;

    // AdminModel defaults $batch_copymove to 'category_id' too, for its own core-#__categories
    // copy/move mechanism (expects a "catid" column). Disabling it here is what lets the plain
    // batch_commands dispatch below handle our "category_id" as a simple FK reassignment instead.
    protected $batch_copymove = '';

    protected $batch_commands = [
        'category_id' => 'batchCategory',
        'tour'        => 'batchTour',
        'venue_id'    => 'batchVenue',
    ];

    public function save($data)
    {
        if ((int) ($data['published'] ?? 0) === 1 && empty($data['category_id'])) {
            throw new \UnexpectedValueException(Text::_('COM_DINKYCAL_WARNING_CATEGORY_REQUIRED'));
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

        $saved = parent::save($data);

        if ($saved) {
            $this->dissolveSingleTours();
        }

        return $saved;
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
        if (preg_match(TourHelper::KEY_PATTERN, (string) $value) === 1) {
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
