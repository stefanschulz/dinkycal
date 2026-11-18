<?php

namespace Dinkycal\Tests\Integration;

/** Events with tags through the backend: the form, "Save as Copy", the batch actions, the list filter and deleting. */
final class EventTagsTest extends DinkycalTestCase
{
    private function batch(string $task, array $ids, array $options): Response
    {
        $admin = self::admin();
        $page = $admin->get(self::ADMIN . '&view=events&filter[published]=*&filter[search]=IT');
        $fields = [['task', $task], ['boxchecked', (string) count($ids)], [(string) $page->token(), '1']];

        foreach ($ids as $id) {
            $fields[] = ['cid[]', (string) $id];
        }

        foreach ($options as $name => $values) {
            foreach ((array) $values as $value) {
                $fields[] = [$name, (string) $value];
            }
        }

        return $admin->post(self::ADMIN . '&view=events', $fields);
    }

    public function testATagIsKeptAndANewOneTypedInIsCreated(): void
    {
        $category = $this->createCategory(self::unique('Kat'));
        $tag = $this->createTag(self::unique('Jazz'));
        $newTitle = self::unique('Neu getippt');
        $title = self::unique('Konzert');

        $saved = $this->saveEvent([
            'jform[title]'       => $title,
            'jform[category_id]' => (string) $category,
            'jform[tag_ids][]'   => [(string) $tag, '#new#' . $newTitle],
        ]);

        $this->assertSame([], $saved->phpErrors());
        $this->assertTrue($saved->hasMessage('success', 'saved') || $saved->hasMessage('success', 'gespeichert'), json_encode($saved->messages()));
        $this->assertNotEmpty(array_filter($saved->messages()['success'] ?? [], static fn (string $m): bool => str_contains($m, '1')), 'the message names the one new tag');

        $export = $this->export();
        $event = $this->exportedEvent($title, $export);

        $this->assertNotNull($event);
        $this->assertCount(2, $event['tag_ids']);

        $aliases = $this->tagAliasesOf($event, $export);
        $this->assertContains(strtolower(str_replace(' ', '-', self::unique('Jazz'))), $aliases);

        // The typed-in title became a real, published tag; remember it for the clean-up.
        $this->remember('tags', (int) $this->tagIdByTitle($export, $newTitle));

        // Editing shows both selected.
        $edit = self::admin()->get(self::ADMIN . '&task=event.edit&id=' . $this->eventIdOf($saved));
        $this->assertSame(2, preg_match_all('/<option value="[^"]*" selected>/', substr($edit->body, (int) strpos($edit->body, 'jform_tag_ids'), 4000)));
    }

    private function tagIdByTitle(array $export, string $title): int
    {
        foreach ($export['tags'] as $tag) {
            if ($tag['title'] === $title) {
                return (int) $tag['id'];
            }
        }

        $this->fail('The tag "' . $title . '" is not in the export');
    }

    public function testATagMayNotBeTypedInTwiceUnderADifferentSpelling(): void
    {
        $title = self::unique('Open Air');
        $first = $this->saveEvent(['jform[title]' => self::unique('Erster'), 'jform[published]' => '0', 'jform[tag_ids][]' => ['#new#' . $title]]);
        $second = $this->saveEvent(['jform[title]' => self::unique('Zweiter'), 'jform[published]' => '0', 'jform[tag_ids][]' => ['#new#' . strtoupper($title) . '!']]);

        $export = $this->export();
        $a = $this->exportedEvent(self::unique('Erster'), $export);
        $b = $this->exportedEvent(self::unique('Zweiter'), $export);

        $this->assertSame($a['tag_ids'], $b['tag_ids'], 'the same alias is the same tag');
        $this->remember('tags', $a['tag_ids'][0]);
        $this->assertSame([], $first->phpErrors() + $second->phpErrors());
    }

    public function testSaveAsCopyIsUnpublishedAndKeepsTheTags(): void
    {
        $category = $this->createCategory(self::unique('Kat Kopie'));
        $tag = $this->createTag(self::unique('Kopie Tag'));
        $title = self::unique('Original');

        $original = $this->eventIdOf($this->saveEvent([
            'jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag],
        ]));

        $copy = $this->saveEvent(['jform[title]' => $title . ' Kopie', 'jform[published]' => '1'], $original, 'event.save2copy');
        $copyId = $this->eventIdOf($copy);

        $this->assertNotSame($original, $copyId);

        $export = $this->export();
        $copied = $this->exportedEvent($title . ' Kopie', $export);

        $this->assertSame(0, $copied['published'], 'a copy is saved unpublished');
        $this->assertSame($this->exportedEvent($title, $export)['tag_ids'], $copied['tag_ids']);
    }

    public function testBatchAddsAndRemovesTagsWithoutTouchingTheOthers(): void
    {
        $category = $this->createCategory(self::unique('Kat Batch'));
        $keep = $this->createTag(self::unique('Bleibt'));
        $add = $this->createTag(self::unique('Kommt dazu'));
        $titles = [self::unique('Batch A'), self::unique('Batch B')];
        $ids = [];

        foreach ($titles as $title) {
            $ids[] = $this->eventIdOf($this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $keep]]));
        }

        $added = $this->batch('event.batch', $ids, ['batch[tags_add][]' => [(string) $add]]);
        $this->assertSame([], $added->phpErrors());

        $export = $this->export();

        foreach ($titles as $title) {
            $this->assertCount(2, $this->exportedEvent($title, $export)['tag_ids']);
        }

        $this->batch('event.batch', [$ids[0]], ['batch[tags_remove][]' => [(string) $add]]);
        $export = $this->export();

        $this->assertCount(1, $this->exportedEvent($titles[0], $export)['tag_ids'], 'removed from the first');
        $this->assertCount(2, $this->exportedEvent($titles[1], $export)['tag_ids'], 'the second keeps both');

        // An id that does not exist is ignored.
        $unknown = $this->batch('event.batch', [$ids[1]], ['batch[tags_add][]' => ['99999999']]);
        $this->assertSame([], $unknown->phpErrors());
        $this->assertCount(2, $this->exportedEvent($titles[1])['tag_ids']);
    }

    public function testTheListFilterFindsEventsByTagAndWithoutTags(): void
    {
        $category = $this->createCategory(self::unique('Kat Filter'));
        $tag = $this->createTag(self::unique('Filtertag'));
        $tagged = self::unique('Mit Tag');
        $plain = self::unique('Ohne Tag');

        $this->saveEvent(['jform[title]' => $tagged, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]]);
        $this->saveEvent(['jform[title]' => $plain, 'jform[category_id]' => (string) $category]);

        $withTag = self::admin()->get(self::ADMIN . '&view=events&filter[tag]=' . $tag . '&filter[search]=' . rawurlencode(self::unique('')) . '&filter[published]=*');
        $without = self::admin()->get(self::ADMIN . '&view=events&filter[tag]=none&filter[search]=' . rawurlencode(self::unique('')) . '&filter[published]=*');

        $this->assertStringContainsString($tagged, $withTag->body);
        $this->assertStringNotContainsString($plain, $withTag->body);
        $this->assertStringContainsString($plain, $without->body);
        $this->assertStringNotContainsString($tagged, $without->body);
    }

    public function testADeletedTagIsTakenOffItsEvents(): void
    {
        $category = $this->createCategory(self::unique('Kat Weg'));
        $tag = $this->createTag(self::unique('Wird gelöscht'));
        $title = self::unique('Hat den Tag');

        $this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]]);
        $this->assertCount(1, $this->exportedEvent($title)['tag_ids']);

        $page = self::admin()->get(self::ADMIN . '&view=tags&filter[published]=*');
        $token = (string) $page->token();

        foreach (['tags.trash', 'tags.delete'] as $task) {
            self::admin()->post(self::ADMIN . '&view=tags', [['task', $task], ['boxchecked', '1'], ['cid[]', (string) $tag], [$token, '1']]);
        }

        $this->assertSame([], $this->exportedEvent($title)['tag_ids']);
    }
}
