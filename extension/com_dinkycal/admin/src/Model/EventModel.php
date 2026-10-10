<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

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
    ];

    public function save($data)
    {
        // "Leave the tour" is a form-only switch (there is no column of that name).
        if (!empty($data['leave_tour'])) {
            $data['tour'] = '';
        }

        return parent::save($data);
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
