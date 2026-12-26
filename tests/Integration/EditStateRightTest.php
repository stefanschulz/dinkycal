<?php

namespace Dinkycal\Tests\Integration;

/**
 * A user who may create and edit but not change the status ("core.edit.state") must not be able to publish
 * through the edit forms either, even when the request says so.
 */
final class EditStateRightTest extends DinkycalTestCase
{
    private const MANAGER_GROUP = '6';

    private static ?JoomlaClient $restricted = null;

    private static int $userId = 0;

    public static function setUpBeforeClass(): void
    {
        // Managers may use DinkyCal, but may not change the status of its items.
        self::setRule('core.manage', '1');
        self::setRule('core.edit.state', '0');

        $login = 'it' . bin2hex(random_bytes(4));
        $password = 'It-' . bin2hex(random_bytes(12));
        $saved = self::admin()->submitForm(
            'administrator/index.php?option=com_users&task=user.add',
            'user-form',
            'administrator/index.php?option=com_users&layout=edit&id=0',
            [
                'jform[name]' => $login, 'jform[username]' => $login, 'jform[email]' => $login . '@example.org',
                'jform[password]' => $password, 'jform[password2]' => $password, 'jform[groups][]' => [self::MANAGER_GROUP],
            ],
            ['task' => 'user.apply']
        );

        self::assertSame(1, preg_match('/[?&]id=(\d+)/', $saved->url, $m), 'the test user was not created: ' . json_encode($saved->messages()));
        self::$userId = (int) $m[1];

        self::$restricted = new JoomlaClient(self::baseUrl());
        self::$restricted->loginAsAdmin($login, $password);
    }

    public static function tearDownAfterClass(): void
    {
        self::setRule('core.manage', '');
        self::setRule('core.edit.state', '');

        if (self::$userId > 0) {
            $page = self::admin()->get('administrator/index.php?option=com_users&view=users');
            $token = (string) $page->token();

            self::admin()->post('administrator/index.php?option=com_users&view=users', [
                ['task', 'users.delete'], ['boxchecked', '1'], ['cid[]', (string) self::$userId], [$token, '1'],
            ]);
        }

        parent::tearDownAfterClass();
    }

    private static function setRule(string $action, string $value): void
    {
        $token = (string) self::admin()->get('administrator/index.php?option=com_config&view=component&component=com_dinkycal')->token();
        $response = self::admin()->postJson('administrator/index.php?option=com_config&task=application.store&format=json&' . $token . '=1', [
            'comp' => 'com_dinkycal', 'action' => $action, 'rule' => self::MANAGER_GROUP, 'value' => $value, 'title' => 'com_dinkycal',
        ]);

        self::assertStringContainsString('"result":true', str_replace(' ', '', $response->body), 'permission not stored: ' . substr($response->body, 0, 300));
    }

    private function saveRestricted(string $entity, ?int $id, array $fields): Response
    {
        $page = self::ADMIN . '&task=' . $entity . ($id === null ? '.add' : '.edit&id=' . $id);

        $response = self::$restricted->submitForm(
            $page,
            $entity . '-form',
            'administrator/index.php?option=com_dinkycal&layout=edit&id=' . (int) $id,
            $fields,
            ['task' => $entity . '.apply']
        );

        $this->assertSame([], $response->phpErrors());

        if (preg_match('/[?&]id=(\d+)/', $response->url, $m)) {
            $this->remember(['event' => 'events', 'category' => 'categories', 'venue' => 'venues', 'tag' => 'tags'][$entity], (int) $m[1]);
        }

        return $response;
    }

    private function entry(string $section, string $title): array
    {
        foreach ($this->export()[$section] as $row) {
            if ($row['title'] === $title) {
                return $row;
            }
        }

        $this->fail($title . ' is not among the ' . $section);
    }

    public function testNewItemsAreUnpublished(): void
    {
        $date = date('Y-m-d', strtotime('+30 days'));
        // With a category, so that a save cannot fail on the category rule instead of showing the status.
        $cat = (string) $this->createCategory(self::unique('Recht Vorhanden'));
        $titles = ['event' => self::unique('Recht Termin'), 'category' => self::unique('Recht Kat'), 'venue' => self::unique('Recht Ort')];

        $this->saveRestricted('event', null, ['jform[title]' => $titles['event'], 'jform[category_id]' => $cat, 'jform[date_from]' => $date, 'jform[date_to]' => $date, 'jform[published]' => '1']);
        $this->saveRestricted('category', null, ['jform[title]' => $titles['category'], 'jform[published]' => '1']);
        $this->saveRestricted('venue', null, ['jform[title]' => $titles['venue'], 'jform[published]' => '1']);

        $this->assertSame(0, $this->entry('events', $titles['event'])['published']);
        $this->assertSame(0, $this->entry('categories', $titles['category'])['published']);
        $this->assertSame(0, $this->entry('venues', $titles['venue'])['published']);

        // Tags are not in the export with their status: ask the backend list.
        $tag = self::unique('Recht Tag');
        $this->saveRestricted('tag', null, ['jform[title]' => $tag, 'jform[published]' => '1']);
        $typed = self::unique('Recht getippt');
        $this->saveRestricted('event', null, ['jform[title]' => self::unique('Recht Tagtermin'), 'jform[date_from]' => $date, 'jform[date_to]' => $date, 'jform[tag_ids][]' => ['#new#' . $typed]]);

        foreach ([$tag, $typed] as $title) {
            $this->assertStringContainsString($title, self::admin()->get(self::ADMIN . '&view=tags&filter[published]=0&list[limit]=100')->body, $title . ' is unpublished');
            $this->remember('tags', (int) $this->entry('tags', $title)['id']);
        }

        // "Save as venue" in the event form.
        $quick = self::unique('Recht Schnellort');
        $token = (string) self::$restricted->get(self::ADMIN . '&view=events')->token();
        self::$restricted->post(self::ADMIN . '&task=venue.quickCreate', ['title' => $quick, 'address' => '', $token => '1']);
        $venue = $this->entry('venues', $quick);
        $this->remember('venues', (int) $venue['id']);
        $this->assertSame(0, $venue['published']);
    }

    public function testTheStatusOfExistingItemsStays(): void
    {
        $category = $this->createCategory(self::unique('Status Kat'));
        $draft = self::unique('Status Entwurf');
        $live = self::unique('Status Live');
        $draftId = $this->eventIdOf($this->saveEvent(['jform[title]' => $draft, 'jform[category_id]' => (string) $category, 'jform[published]' => '0']));
        $liveId = $this->eventIdOf($this->saveEvent(['jform[title]' => $live, 'jform[category_id]' => (string) $category]));

        $this->saveRestricted('event', $draftId, ['jform[title]' => $draft . ' neu', 'jform[published]' => '1']);
        $this->saveRestricted('event', $liveId, ['jform[title]' => $live . ' neu', 'jform[published]' => '-2']);

        $this->assertSame(0, $this->entry('events', $draft . ' neu')['published']);
        $this->assertSame(1, $this->entry('events', $live . ' neu')['published']);

        // A published event still needs its category, although the status is not part of the request.
        $this->saveRestricted('event', $liveId, ['jform[title]' => $live . ' ohne', 'jform[category_id]' => '']);
        $this->assertSame($category, $this->entry('events', $live . ' neu')['category_id']);
    }
}
