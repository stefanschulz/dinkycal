<?php

namespace Dinkycal\Tests\Integration;

/** Deleting a category takes it off its events instead of leaving a reference to nothing. */
final class DeletedCategoryTest extends DinkycalTestCase
{
    private function categoryAction(string $task, int $id): Response
    {
        $token = (string) self::admin()->get(self::ADMIN . '&view=categories&filter[published]=*')->token();

        return self::admin()->post(self::ADMIN . '&view=categories', [['task', 'categories.' . $task], ['boxchecked', '1'], ['cid[]', (string) $id], [$token, '1']]);
    }

    public function testEventsOfADeletedCategoryHaveNoCategory(): void
    {
        // Cleanup stops at the already deleted one, so the one that stays is created (and removed) first.
        $stays = $this->createCategory(self::unique('Bleibende Rubrik'));
        $gone = $this->createCategory(self::unique('Entfallende Rubrik'));
        $orphan = self::unique('Verwaist');
        $other = self::unique('Unbeteiligt');
        $this->saveEvent(['jform[title]' => $orphan, 'jform[category_id]' => (string) $gone]);
        $this->saveEvent(['jform[title]' => $other, 'jform[category_id]' => (string) $stays]);

        $this->categoryAction('trash', $gone);
        $trash = self::admin()->get(self::ADMIN . '&view=categories&filter[published]=-2');
        $this->assertStringContainsString('without a category', $trash->body, 'the question before deleting says what happens');
        $this->assertStringContainsString('show no events', $trash->body, 'also for menu items, modules and shortcodes');

        $deleted = $this->categoryAction('delete', $gone);
        $this->assertSame([], $deleted->phpErrors());
        $this->assertTrue($deleted->hasMessage('info', 'category') || $deleted->hasMessage('notice', 'category'), json_encode($deleted->messages()));
        $this->assertStringContainsString('1 event', json_encode($deleted->messages()));

        $export = $this->export();
        $this->assertNull($this->exportedEvent($orphan, $export)['category_id']);
        $this->assertSame($stays, $this->exportedEvent($other, $export)['category_id']);
    }
}
