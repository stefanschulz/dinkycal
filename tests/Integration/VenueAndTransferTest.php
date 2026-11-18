<?php

namespace Dinkycal\Tests\Integration;

/** Venues (delete keeps the place on the events, merge) and the exchange format (export, import, round trip). */
final class VenueAndTransferTest extends DinkycalTestCase
{
    private function venueAction(string $task, array $ids): Response
    {
        $page = self::admin()->get(self::ADMIN . '&view=venues&filter[published]=*');
        $fields = [['task', $task], ['boxchecked', (string) count($ids)], [(string) $page->token(), '1']];

        foreach ($ids as $id) {
            $fields[] = ['cid[]', (string) $id];
        }

        return self::admin()->post(self::ADMIN . '&view=venues', $fields);
    }

    private function upload(string $json, string $name): string
    {
        $page = self::admin()->get(self::ADMIN . '&view=transfer');
        $response = self::admin()->post(
            'administrator/index.php?option=com_dinkycal&task=transfer.upload',
            [[(string) $page->token(), '1']],
            ['archive' => ['name' => $name, 'type' => 'application/json', 'content' => $json]]
        );

        $this->assertSame(1, preg_match('/name="file" value="([^"]*' . preg_quote(pathinfo($name, PATHINFO_FILENAME), '/') . '[^"]*)"/', $response->body, $m), 'the upload is not listed: ' . json_encode($response->messages()));

        return $m[1];
    }

    private function runImport(string $file, string $task): Response
    {
        $page = self::admin()->get(self::ADMIN . '&view=transfer');

        return self::admin()->post('administrator/index.php?option=com_dinkycal&task=transfer.' . $task, [['file', $file], [(string) $page->token(), '1']]);
    }

    /** The counters of an import report: label => number. */
    private function report(Response $page): array
    {
        $rows = [];

        preg_match_all('#<th[^>]*scope="row"[^>]*>\s*([^<]+?)\s*</th>\s*<td[^>]*>\s*(\d+)\s*</td>#', $page->body, $m, PREG_SET_ORDER);

        foreach ($m as $row) {
            $rows[html_entity_decode($row[1])] = (int) $row[2];
        }

        return $rows;
    }

    public function testDeletingAVenueLeavesItsNameAndAddressOnTheEvents(): void
    {
        $category = $this->createCategory(self::unique('Kat Ort'));
        $venueName = self::unique('Halle');
        $venue = $this->createVenue($venueName, 'Teststraße 1, 44787 Bochum');
        $title = self::unique('Termin in der Halle');

        $this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[venue_id]' => (string) $venue]);

        $event = $this->exportedEvent($title);
        $this->assertSame($venue, $event['venue_id']);

        $this->venueAction('venues.trash', [$venue]);
        $deleted = $this->venueAction('venues.delete', [$venue]);

        $this->assertSame([], $deleted->phpErrors());
        $this->assertTrue(
            $deleted->hasMessage('info', 'free text') || $deleted->hasMessage('notice', 'free text'),
            'the message says how many events kept the place as text: ' . json_encode($deleted->messages())
        );

        $after = $this->exportedEvent($title);

        $this->assertNull($after['venue_id']);
        $this->assertSame($venueName, $after['location']);
        $this->assertSame('Teststraße 1, 44787 Bochum', $after['address']);
    }

    public function testMergingMovesTheEventsAndDeletesTheOthers(): void
    {
        $category = $this->createCategory(self::unique('Kat Merge'));
        $keepName = self::unique('Bleibt Halle');
        $dropName = self::unique('Weg Halle');
        $keep = $this->createVenue($keepName, 'Gleiche Straße 9');
        $drop = $this->createVenue($dropName, 'Gleiche Straße 9');
        $title = self::unique('Termin im doppelten Ort');

        $this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[venue_id]' => (string) $drop]);

        $page = $this->venueAction('venues.mergeForm', [$keep, $drop]);
        $this->assertSame([], $page->phpErrors());

        $merged = self::admin()->submitForm(
            self::ADMIN . '&view=venues&layout=merge',
            'adminForm',
            'administrator/index.php?option=com_dinkycal&view=venues',
            ['keep' => (string) $keep],
            ['task' => 'venues.merge']
        );

        $this->assertSame([], $merged->phpErrors());

        $export = $this->export();
        $names = array_column($export['venues'], 'title');

        $this->assertContains($keepName, $names);
        $this->assertNotContains($dropName, $names);

        $event = $this->exportedEvent($title, $export);
        $venueOfEvent = null;

        foreach ($export['venues'] as $venue) {
            if ($venue['id'] === $event['venue_id']) {
                $venueOfEvent = $venue['title'];
            }
        }

        $this->assertSame($keepName, $venueOfEvent);
    }

    public function testTheExportCarriesTheHeaderTheFormatPromises(): void
    {
        $export = $this->export();

        $this->assertSame('dinkycal-export', $export['format']);
        $this->assertSame(1, $export['format_version']);
        $this->assertSame('dinkycal-joomla', $export['generator']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $export['exported_at']);

        foreach (['categories', 'venues', 'tags', 'events'] as $section) {
            $this->assertIsArray($export[$section]);
        }
    }

    public function testImportingYourOwnExportAddsNothing(): void
    {
        $category = $this->createCategory(self::unique('Kat Roundtrip'));
        $tag = $this->createTag(self::unique('Roundtrip Tag'));
        $this->saveEvent(['jform[title]' => self::unique('Roundtrip'), 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]]);

        $file = $this->upload(json_encode($this->export()), 'roundtrip.json');
        $report = $this->runImport($file, 'analyze');

        $this->assertSame([], $report->phpErrors());

        $counters = $this->report($report);

        $this->assertNotEmpty($counters, 'the report has counters');
        $this->assertSame(0, $counters['Events added (or to be added)'] ?? -1, 'nothing is new');
        $this->assertSame(0, $counters['Tags added'] ?? -1);
    }

    public function testAnExportOfAnotherProgramIsImported(): void
    {
        $title = self::unique('Aus WordPress');
        $tagTitle = self::unique('Fremdtag');
        $document = [
            'format'         => 'dinkycal-export',
            'format_version' => 1,
            'generator'      => 'dinkycal-wp',
            'categories'     => [['id' => 1, 'title' => self::unique('WP Kategorie'), 'alias' => '', 'description' => '', 'published' => 1, 'ordering' => 1]],
            'venues'         => [['id' => 1, 'title' => self::unique('WP Ort'), 'alias' => '', 'address' => 'Fremdweg 2', 'description' => '', 'published' => 1, 'ordering' => 1]],
            'tags'           => [['id' => 7, 'title' => $tagTitle, 'alias' => '', 'description' => 'Eine Beschreibung']],
            'events'         => [[
                'id' => 1, 'title' => $title, 'alias' => '', 'category_id' => 1, 'venue_id' => 1,
                'date_from' => date('Y-m-d', strtotime('+40 days')), 'date_to' => date('Y-m-d', strtotime('+40 days')),
                'time_from' => '19:30', 'time_to' => null, 'description' => '<p>Text</p>', 'image' => '', 'location' => '', 'address' => '',
                'link' => 'https://example.org/', 'notice' => '', 'tour' => 'AbC123xyz', 'published' => 0, 'ordering' => 0,
                'tag_ids' => [7, 99],
                'ext' => ['performers' => 'Irgendwer', 'price' => '15 €'],
            ]],
        ];

        $file = $this->upload(json_encode($document), 'wpstyle.json');
        $dry = $this->runImport($file, 'analyze');

        $this->assertSame([], $dry->phpErrors());
        $this->assertNull($this->exportedEvent($title), 'the analysis writes nothing');

        $done = $this->runImport($file, 'import');

        $this->assertSame([], $done->phpErrors());
        $export = $this->export();
        $event = $this->exportedEvent($title, $export);

        $this->assertNotNull($event, 'the event was imported');
        $this->assertSame('AbC123xyz', $event['tour'], 'a mixed case tour key survives');
        $this->assertSame('19:30:00', $event['time_from']);
        $this->assertCount(1, $event['tag_ids'], 'the unknown tag reference 99 is left out');
        $this->assertSame(['fremdtag'], array_map(static fn (string $a): string => preg_replace('/^it[0-9a-f]{6}-/', '', $a), $this->tagAliasesOf($event, $export)));

        // The same file again adds nothing.
        $again = $this->report($this->runImport($file, 'import'));
        $this->assertSame(0, $again['Events added (or to be added)'] ?? -1);

        // Clean up what the import made (it is not in the registry of the test case).
        foreach ($export['tags'] as $tag) {
            if ($tag['title'] === $tagTitle) {
                $this->remember('tags', (int) $tag['id']);
            }
        }

        foreach ($export['venues'] as $venue) {
            if (str_contains($venue['title'], 'WP Ort')) {
                $this->remember('venues', (int) $venue['id']);
            }
        }

        foreach ($export['categories'] as $category) {
            if (str_contains($category['title'], 'WP Kategorie')) {
                $this->remember('categories', (int) $category['id']);
            }
        }

        $this->remember('events', (int) $event['id']);
    }
}
