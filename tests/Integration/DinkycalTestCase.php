<?php

namespace Dinkycal\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Base of the integration tests: a logged-in backend session, an anonymous visitor, and the operations the tests
 * need (create a category, venue, tag or event through the real forms, read what the export says, clean up).
 * Test data carries a prefix that is unique per test class, and is deleted again in tearDownAfterClass().
 */
abstract class DinkycalTestCase extends TestCase
{
    protected const ADMIN = 'administrator/index.php?option=com_dinkycal';

    private static ?JoomlaClient $admin = null;

    /** @var array<string, list<int>> ids of what the class created, by entity (events, venues, tags, categories) */
    private static array $created = [];

    protected static function baseUrl(): string
    {
        return getenv('DINKYCAL_IT_URL') ?: 'http://localhost:18080/';
    }

    protected static function admin(): JoomlaClient
    {
        if (self::$admin === null) {
            self::$admin = new JoomlaClient(self::baseUrl());
            self::$admin->loginAsAdmin(getenv('DINKYCAL_IT_USER') ?: 'admin', getenv('DINKYCAL_IT_PASSWORD') ?: 'admin12345678');
        }

        return self::$admin;
    }

    /** A visitor without a session. */
    protected static function visitor(): JoomlaClient
    {
        return new JoomlaClient(self::baseUrl());
    }

    protected static function unique(string $name): string
    {
        static $run = null;

        $run ??= strtoupper(bin2hex(random_bytes(3)));

        return 'IT' . $run . ' ' . $name;
    }

    public static function tearDownAfterClass(): void
    {
        $admin = self::admin();

        foreach (['events' => 'events', 'venues' => 'venues', 'tags' => 'tags', 'categories' => 'categories'] as $entity => $view) {
            $ids = array_values(array_unique(self::$created[$entity] ?? []));

            if ($ids === []) {
                continue;
            }

            foreach (['trash', 'delete'] as $task) {
                $page = $admin->get(self::ADMIN . '&view=' . $view . '&filter[published]=*');
                $fields = [['task', $view . '.' . $task], ['boxchecked', (string) count($ids)]];

                foreach ($ids as $id) {
                    $fields[] = ['cid[]', (string) $id];
                }

                $token = $page->token();

                if ($token !== null) {
                    $fields[] = [$token, '1'];
                }

                $admin->post(self::ADMIN . '&view=' . $view, $fields);
            }
        }

        self::$created = [];
    }

    // --- creating through the forms ---------------------------------------------------------------

    protected function createCategory(string $title): int
    {
        $this->saveItem('category', 'category-form', ['jform[title]' => $title, 'jform[published]' => '1']);

        return $this->remember('categories', $this->find('categories', 'title', $title)['id']);
    }

    protected function createVenue(string $title, string $address = ''): int
    {
        $this->saveItem('venue', 'venue-form', ['jform[title]' => $title, 'jform[address]' => $address, 'jform[published]' => '1']);

        return $this->remember('venues', $this->find('venues', 'title', $title)['id']);
    }

    protected function createTag(string $title, int $published = 1): int
    {
        $this->saveItem('tag', 'tag-form', ['jform[title]' => $title, 'jform[published]' => (string) $published]);

        return $this->remember('tags', $this->find('tags', 'title', $title)['id']);
    }

    /**
     * Saves an event through its form ("Save" - the form stays open on the saved event, so the id is in the URL).
     *
     * @param array<string, string|list<string>> $fields form fields as in the HTML, e.g. 'jform[title]', 'jform[tag_ids][]'
     */
    protected function saveEvent(array $fields, ?int $id = null, string $task = 'event.apply'): Response
    {
        $defaults = [
            'jform[published]' => '1',
            'jform[date_from]' => date('Y-m-d', strtotime('+30 days')),
        ];

        $fields += $defaults;
        $fields += ['jform[date_to]' => $fields['jform[date_from]']];

        $page = $id === null ? self::ADMIN . '&task=event.add' : self::ADMIN . '&task=event.edit&id=' . $id;
        $response = self::admin()->submitForm($page, 'event-form', 'administrator/index.php?option=com_dinkycal&layout=edit&id=' . (int) $id, $fields, ['task' => $task]);

        if (preg_match('/[?&]id=(\d+)/', $response->url, $m)) {
            $this->remember('events', (int) $m[1]);
        }

        return $response;
    }

    protected function eventIdOf(Response $saved): int
    {
        $this->assertSame(1, preg_match('/[?&]id=(\d+)/', $saved->url, $m), 'the saved event form should stay open (URL ' . $saved->url . ', messages ' . json_encode($saved->messages()) . ')');

        return (int) $m[1];
    }

    /** @param array<string, string|list<string>> $fields */
    private function saveItem(string $entity, string $formId, array $fields): Response
    {
        $response = self::admin()->submitForm(
            self::ADMIN . '&task=' . $entity . '.add',
            $formId,
            'administrator/index.php?option=com_dinkycal&layout=edit&id=0',
            $fields,
            ['task' => $entity . '.save']
        );

        $this->assertSame([], $response->phpErrors());
        $this->assertTrue($response->hasMessage('success', 'saved') || $response->hasMessage('success', 'gespeichert'), $entity . ' was not saved: ' . json_encode($response->messages()));

        return $response;
    }

    protected function remember(string $entity, int $id): int
    {
        self::$created[$entity][] = $id;

        return $id;
    }

    /** For what a test deletes itself: cleanup stops at a record that is already gone. */
    protected function forget(string $entity, int $id): void
    {
        self::$created[$entity] = array_values(array_diff(self::$created[$entity] ?? [], [$id]));
    }

    // --- reading ---------------------------------------------------------------------------------

    /**
     * The row of a backend list whose column equals the value, read from the HTML list (id and title).
     *
     * @return array{id: int}
     */
    private function find(string $view, string $column, string $value): array
    {
        $page = self::admin()->get(self::ADMIN . '&view=' . $view . '&filter[search]=' . rawurlencode($value) . '&filter[published]=*&list[limit]=100');

        $this->assertSame(200, $page->status);
        $this->assertSame(1, preg_match_all('/name="cid\[\]" value="(\d+)"/', $page->body, $m), 'expected exactly one ' . $view . ' row for "' . $value . '"');

        return ['id' => (int) $m[1][0]];
    }

    /**
     * The whole content as the export writes it - the oracle for what is in the database.
     *
     * @return array<string, mixed>
     */
    protected function export(): array
    {
        $admin = self::admin();
        $page = $admin->get(self::ADMIN . '&view=transfer');
        $token = $page->token();

        $this->assertNotNull($token);

        $response = $admin->post('administrator/index.php?option=com_dinkycal&task=transfer.export', [
            'format'   => 'archive',
            'delivery' => 'download',
            $token     => '1',
        ]);

        $data = json_decode($response->body, true);

        $this->assertIsArray($data, 'the export is not JSON: ' . substr($response->body, 0, 200));

        return $data;
    }

    /** @return array<string, mixed>|null the exported event with this title */
    protected function exportedEvent(string $title, ?array $export = null): ?array
    {
        foreach (($export ?? $this->export())['events'] as $event) {
            if ($event['title'] === $title) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @return list<string> the aliases of the tags of an event in the export
     */
    protected function tagAliasesOf(array $event, array $export): array
    {
        $byId = [];

        foreach ($export['tags'] as $tag) {
            $byId[$tag['id']] = $tag['alias'];
        }

        $aliases = array_map(static fn (int $id): string => $byId[$id] ?? '?' . $id, $event['tag_ids']);
        sort($aliases);

        return $aliases;
    }

    /** @return list<string> the titles of the events in the main list of a page (not of a module on it) */
    protected function titles(Response $page): array
    {
        $document = new \DOMDocument();

        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $page->body);
        libxml_clear_errors();

        $titles = [];

        foreach ((new \DOMXPath($document))->query('//div[contains(concat(" ", normalize-space(@class), " "), " dinkycal-events ")]//div[contains(@class, "dinkycal-event-title")]/a') as $link) {
            $titles[] = trim(preg_replace('/\s+/', ' ', $link->textContent));
        }

        return $titles;
    }
}
