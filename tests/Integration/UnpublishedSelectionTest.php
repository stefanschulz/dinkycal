<?php

namespace Dinkycal\Tests\Integration;

/** Saving an event must not drop its venue or category just because that entry is no longer published. */
final class UnpublishedSelectionTest extends DinkycalTestCase
{
    private function unpublish(string $view, int $id): void
    {
        $page = self::admin()->get(self::ADMIN . '&view=' . $view . '&filter[published]=*');

        self::admin()->post(self::ADMIN . '&view=' . $view, [['task', $view . '.unpublish'], ['boxchecked', '1'], ['cid[]', (string) $id], [(string) $page->token(), '1']]);
    }

    private function optionValues(Response $page, string $field): array
    {
        $values = [];

        foreach ($page->formFields('event-form') as [$name, $value]) {
            if ($name === $field) {
                $values[] = $value;
            }
        }

        return $values;
    }

    private function offers(Response $page, string $selectId, int $id): bool
    {
        $this->assertSame(1, preg_match('#<select[^>]*id="' . $selectId . '".*?</select>#s', $page->body, $m), 'no select ' . $selectId);

        return (bool) preg_match('#<option value="' . $id . '"#', $m[0]);
    }

    public function testAnUnpublishedVenueStaysAssignedOnSave(): void
    {
        $category = $this->createCategory(self::unique('Kat U-Ort'));
        $venue = $this->createVenue(self::unique('Stille Halle'), 'Stillweg 3, 44787 Bochum');
        $other = $this->createVenue(self::unique('Andere Halle'), 'Anderweg 4');
        $title = self::unique('Termin mit stillem Ort');
        $id = $this->eventIdOf($this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[venue_id]' => (string) $venue]));

        $this->unpublish('venues', $venue);
        $this->unpublish('venues', $other);

        $edit = self::admin()->get(self::ADMIN . '&task=event.edit&id=' . $id);

        $this->assertSame([(string) $venue], $this->optionValues($edit, 'jform[venue_id]'), 'the assigned venue is still selected');
        $this->assertFalse($this->offers($edit, 'jform_venue_id', $other), 'other unpublished venues are not offered');
        $this->assertStringContainsString('Stillweg 3', $edit->body, 'the map knows the address');

        $this->saveEvent(['jform[title]' => $title . ' neu'], $id);
        $export = $this->export();
        $event = $this->exportedEvent($title . ' neu', $export);

        $this->assertSame($venue, $event['venue_id']);

        $new = self::admin()->get(self::ADMIN . '&task=event.add');
        $this->assertFalse($this->offers($new, 'jform_venue_id', $venue), 'a new event is not offered it');
    }

    public function testAnUnpublishedCategoryStaysAssignedOnSave(): void
    {
        $category = $this->createCategory(self::unique('Stille Kategorie'));
        $other = $this->createCategory(self::unique('Andere Kategorie'));
        $title = self::unique('Termin mit stiller Kategorie');
        $id = $this->eventIdOf($this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category]));

        $this->unpublish('categories', $category);
        $this->unpublish('categories', $other);

        $edit = self::admin()->get(self::ADMIN . '&task=event.edit&id=' . $id);

        $this->assertSame([(string) $category], $this->optionValues($edit, 'jform[category_id]'));
        $this->assertFalse($this->offers($edit, 'jform_category_id', $other));

        $this->saveEvent(['jform[title]' => $title . ' neu'], $id);

        $this->assertSame($category, $this->exportedEvent($title . ' neu')['category_id']);
    }
}
