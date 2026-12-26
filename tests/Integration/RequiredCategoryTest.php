<?php

namespace Dinkycal\Tests\Integration;

/** A published event needs a category: saving and publishing from the list both say so instead of failing. */
final class RequiredCategoryTest extends DinkycalTestCase
{
    public function testSavingWithoutACategoryKeepsTheFormAndSaysWhy(): void
    {
        $title = self::unique('Ohne Rubrik');
        $response = $this->saveEvent(['jform[title]' => $title]);

        $this->assertSame(200, $response->status);
        $this->assertSame([], $response->phpErrors());
        $this->assertStringContainsString('category', strtolower((string) json_encode($response->messages())));
        $this->assertStringContainsString($title, $response->body, 'what was typed is still in the form');
    }

    public function testPublishingFromTheListLeavesOutEventsWithoutACategory(): void
    {
        $category = $this->createCategory(self::unique('Pflichtrubrik'));
        $with = self::unique('Mit Rubrik');
        $without = self::unique('Rubriklos');
        $ids = [
            $this->eventIdOf($this->saveEvent(['jform[title]' => $with, 'jform[published]' => '0', 'jform[category_id]' => (string) $category])),
            $this->eventIdOf($this->saveEvent(['jform[title]' => $without, 'jform[published]' => '0'])),
        ];

        $token = (string) self::admin()->get(self::ADMIN . '&view=events')->token();
        $response = self::admin()->post(self::ADMIN . '&view=events', [
            ['task', 'events.publish'], ['boxchecked', '2'], ['cid[]', (string) $ids[0]], ['cid[]', (string) $ids[1]], [$token, '1'],
        ]);

        $this->assertSame([], $response->phpErrors());
        $messages = (string) json_encode($response->messages());
        $this->assertStringContainsString('1 event was not published', $messages);
        $this->assertStringContainsString('1 event published', $messages);

        $export = $this->export();
        $this->assertSame(1, (int) $this->exportedEvent($with, $export)['published']);
        $this->assertSame(0, (int) $this->exportedEvent($without, $export)['published']);
    }
}
