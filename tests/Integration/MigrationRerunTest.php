<?php

namespace Dinkycal\Tests\Integration;

/** Running the iCagenda migration again after deleting something it had created brings that back without errors. */
final class MigrationRerunTest extends DinkycalTestCase
{
    /** @return array<string, int> label => number of the report that migrate() produced */
    private function migrate(string $task): array
    {
        $admin = self::admin();
        $token = (string) $admin->get(self::ADMIN . '&view=transfer')->token();
        $page = $admin->post('administrator/index.php?option=com_dinkycal&task=migration.' . $task, [[$token, '1']]);

        $this->assertSame([], $page->phpErrors());
        preg_match_all('#<t[hd][^>]*>\s*([^<]+?)\s*</t[hd]>\s*<td[^>]*>\s*(\d+)\s*</td>#', $page->body, $m, PREG_SET_ORDER);

        $counters = [];

        foreach ($m as $row) {
            $counters[html_entity_decode($row[1])] = (int) $row[2];
        }

        return $counters + ['errors' => substr_count($page->body, 'Duplicate entry')];
    }

    private function delete(string $view, int $id): void
    {
        $page = self::admin()->get(self::ADMIN . '&view=' . $view . '&filter[published]=*');
        $token = (string) $page->token();

        foreach (['trash', 'delete'] as $task) {
            self::admin()->post(self::ADMIN . '&view=' . $view, [['task', $view . '.' . $task], ['boxchecked', '1'], ['cid[]', (string) $id], [$token, '1']]);
        }
    }

    public function testDeletedRecordsAreCreatedAgain(): void
    {
        if (self::admin()->get(self::ADMIN . '&view=transfer')->status !== 200 || !str_contains(self::admin()->get(self::ADMIN . '&view=transfer')->body, 'migration.run')) {
            $this->markTestSkipped('no iCagenda tables in this instance (run.sh creates them)');
        }

        $first = $this->migrate('run');
        $this->assertSame(2, $first['DinkyCal events created (or to be created)'] ?? null, json_encode($first));

        $export = $this->export();
        $one = $this->exportedEvent('IC Abend eins', $export);
        $two = $this->exportedEvent('IC Abend zwei', $export);

        // Everything it created goes: one event, then the category and the venue.
        $this->delete('events', $one['id']);
        $this->delete('events', $two['id']);
        $this->delete('categories', $one['category_id']);
        $this->delete('venues', $one['venue_id']);

        $dry = $this->migrate('analyze');
        $real = $this->migrate('run');

        $this->assertSame(0, $real['errors']);
        $this->assertSame($dry, $real);
        $this->assertSame(2, $real['DinkyCal events created (or to be created)'] ?? null, json_encode($real));

        $export = $this->export();

        foreach (['IC Abend eins', 'IC Abend zwei'] as $title) {
            $event = $this->exportedEvent($title, $export);
            $this->assertNotNull($event['category_id']);
            $this->assertNotNull($event['venue_id']);
            $this->remember('events', (int) $event['id']);
            $this->remember('categories', (int) $event['category_id']);
            $this->remember('venues', (int) $event['venue_id']);
        }

        $this->assertSame(0, $this->migrate('run')['DinkyCal events created (or to be created)'] ?? null, 'a third run finds everything there');
    }
}
