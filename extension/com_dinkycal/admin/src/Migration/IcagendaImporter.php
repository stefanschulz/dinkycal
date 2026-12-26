<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Migration;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Write half of the iCagenda migration: applies a plan from IcagendaPlanner. Every created (or
 * re-used) category, venue and event is recorded in #__dinkycal_migration_map, so running the
 * import again - after a failure part-way, or after more events were added in iCagenda -
 * skips what already exists instead of duplicating it. Each event is written atomically (row +
 * map entry in one transaction); a failing event is reported and does not stop the others.
 *
 * With $dryRun nothing is written; the result then says what a real run would do.
 */
final class IcagendaImporter
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MVCFactoryInterface $factory,
    ) {
    }

    /**
     * @return array<string, mixed>  counts per kind plus a list of per-event errors
     */
    public function apply(array $plan, bool $dryRun): array
    {
        $result = [
            'dry_run'            => $dryRun,
            'categories_created' => 0,
            'categories_reused'  => 0,
            'venues_created'     => 0,
            'venues_reused'      => 0,
            'events_created'     => 0,
            'events_existing'    => 0,
            'errors'             => [],
        ];

        $categoryIds = [];
        $venueIds    = [];

        $mapped = $this->loadMap();

        foreach ($plan['events'] as $event) {
            if (isset($mapped['event'][$event['key']]) && $this->exists('#__dinkycal_events', $mapped['event'][$event['key']])) {
                ++$result['events_existing'];

                continue;
            }

            try {
                // array_key_exists, not ??=: a dry run resolves to null on purpose and must
                // still count each category/venue only once.
                $categoryKey = $event['category_key'];
                $venueKey    = $event['venue_key'];

                if ($categoryKey !== null && !\array_key_exists($categoryKey, $categoryIds)) {
                    $categoryIds[$categoryKey] = $this->resolveCategory($plan['categories'][$categoryKey], $mapped, $dryRun, $result);
                }

                if ($venueKey !== null && !\array_key_exists($venueKey, $venueIds)) {
                    $venueIds[$venueKey] = $this->resolveVenue($plan['venues'][$venueKey], $mapped, $dryRun, $result);
                }

                $categoryId = $categoryKey === null ? null : $categoryIds[$categoryKey];
                $venueId    = $venueKey === null ? null : $venueIds[$venueKey];

                if (!$dryRun) {
                    $this->createEvent($event, $categoryId, $venueId);
                }

                ++$result['events_created'];
            } catch (\Throwable $e) {
                $result['errors'][] = [
                    'source_id' => $event['source_id'],
                    'title'     => $event['fields']['title'],
                    'detail'    => $event['fields']['date_from'] . ': ' . $e->getMessage(),
                ];
            }
        }

        return $result;
    }

    /** @return array<string, array<string, int>> source_type => source_key => target_id */
    private function loadMap(): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['source_type', 'source_key', 'target_id']))
                ->from($this->db->quoteName('#__dinkycal_migration_map'))
                ->where($this->db->quoteName('source') . ' = ' . $this->db->quote(IcagendaPlanner::SOURCE))
        );

        $map = [];

        foreach ($this->db->loadAssocList() ?: [] as $row) {
            $map[$row['source_type']][$row['source_key']] = (int) $row['target_id'];
        }

        return $map;
    }

    private function exists(string $table, int $id): bool
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select('1')
                ->from($this->db->quoteName($table))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        );

        return (bool) $this->db->loadResult();
    }

    private function remember(string $type, string $key, int $targetId): void
    {
        $source = IcagendaPlanner::SOURCE;

        // What was imported before may have been deleted since: the old entry gives way to the new record.
        $this->db->setQuery(
            $this->db->createQuery()
                ->delete($this->db->quoteName('#__dinkycal_migration_map'))
                ->where($this->db->quoteName('source') . ' = :source')
                ->where($this->db->quoteName('source_type') . ' = :type')
                ->where($this->db->quoteName('source_key') . ' = :key')
                ->bind(':source', $source)
                ->bind(':type', $type)
                ->bind(':key', $key)
        );
        $this->db->execute();

        $this->db->setQuery(
            $this->db->createQuery()
                ->insert($this->db->quoteName('#__dinkycal_migration_map'))
                ->columns($this->db->quoteName(['source', 'source_type', 'source_key', 'target_id']))
                ->values(':source, :type, :key, :target')
                ->bind(':source', $source)
                ->bind(':type', $type)
                ->bind(':key', $key)
                ->bind(':target', $targetId, ParameterType::INTEGER)
        );
        $this->db->execute();
    }

    private function resolveCategory(array $category, array &$mapped, bool $dryRun, array &$result): ?int
    {
        $known = $mapped['category'][$category['key']] ?? null;

        if ($known !== null && $this->exists('#__dinkycal_categories', $known)) {
            ++$result['categories_reused'];

            return $known;
        }

        // A category the admin already has under the same alias is the same category.
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__dinkycal_categories'))
                ->where($this->db->quoteName('alias') . ' = :alias')
                ->where($this->db->quoteName('alias') . ' <> ' . $this->db->quote(''))
                ->bind(':alias', $category['alias'])
        );
        $existing = (int) $this->db->loadResult();

        if ($existing > 0) {
            if (!$dryRun) {
                $this->remember('category', $category['key'], $existing);
            }

            ++$result['categories_reused'];

            return $existing;
        }

        ++$result['categories_created'];

        if ($dryRun) {
            return null;
        }

        $table = $this->factory->createTable('Category', 'Administrator');
        $table->bind([
            'title'       => $category['title'],
            'alias'       => $category['alias'],
            'description' => $category['description'],
            'published'   => $category['published'],
            'ordering'    => $category['ordering'],
        ]);
        $this->store($table);
        $this->remember('category', $category['key'], (int) $table->id);

        return (int) $table->id;
    }

    private function resolveVenue(array $venue, array &$mapped, bool $dryRun, array &$result): ?int
    {
        $known = $mapped['venue'][$venue['key']] ?? null;

        if ($known !== null && $this->exists('#__dinkycal_venues', $known)) {
            ++$result['venues_reused'];

            return $known;
        }

        // A venue the admin already created by hand with the same name and address is the same one.
        $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__dinkycal_venues'))
                ->where($this->db->quoteName('title') . ' = :title')
                ->where($this->db->quoteName('address') . ' = :address')
                ->bind(':title', $venue['title'])
                ->bind(':address', $venue['address'])
        );
        $existing = (int) $this->db->loadResult();

        if ($existing > 0) {
            if (!$dryRun) {
                $this->remember('venue', $venue['key'], $existing);
            }

            ++$result['venues_reused'];

            return $existing;
        }

        ++$result['venues_created'];

        if ($dryRun) {
            return null;
        }

        $table = $this->factory->createTable('Venue', 'Administrator');
        $table->bind([
            'title'       => $venue['title'],
            'address'     => $venue['address'],
            'description' => '',
            'published'   => 1,
        ]);
        $this->store($table);
        $this->remember('venue', $venue['key'], (int) $table->id);

        return (int) $table->id;
    }

    private function createEvent(array $event, ?int $categoryId, ?int $venueId): void
    {
        $fields                = $event['fields'];
        $fields['description'] = ComponentHelper::filterText($fields['description']);
        $fields['category_id'] = $categoryId;
        $fields['venue_id']    = $venueId;

        // Only carry a source timestamp over when it is a real one - the table fills the rest.
        foreach (['created', 'modified'] as $stamp) {
            if ($fields[$stamp] === null) {
                unset($fields[$stamp]);
            }
        }

        $this->db->transactionStart();

        try {
            $table = $this->factory->createTable('Event', 'Administrator');
            $table->bind($fields);
            $this->store($table);
            $this->remember('event', $event['key'], (int) $table->id);
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }
    }

    private function store(object $table): void
    {
        if (!$table->check() || !$table->store()) {
            throw new \RuntimeException($table->getError() ?: 'Could not store the record.');
        }
    }
}
