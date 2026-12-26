<?php

namespace Dinkycal\Tests\Integration;

/** Removing the only tag of an event: the browser sends nothing for an empty multiple select, the form has to say so itself. */
final class RemoveLastTagTest extends DinkycalTestCase
{
    public function testTheLastTagCanBeRemoved(): void
    {
        $category = $this->createCategory(self::unique('Kat Leeren'));
        $tag = $this->createTag(self::unique('Einziger Tag'));
        $title = self::unique('Termin mit einem Tag');
        $id = $this->eventIdOf($this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]]));

        $this->assertCount(1, $this->exportedEvent($title)['tag_ids']);

        // What a browser sends after the tag was removed: everything the form holds, minus the selected option.
        $page = self::admin()->get(self::ADMIN . '&task=event.edit&id=' . $id);
        $pairs = array_values(array_filter(
            $page->formFields('event-form'),
            static fn (array $p): bool => $p[0] !== 'task' && !($p[0] === 'jform[tag_ids][]' && $p[1] !== '')
        ));
        $pairs[] = ['task', 'event.apply'];
        $pairs[] = [(string) $page->token(), '1'];

        $saved = self::admin()->post('administrator/index.php?option=com_dinkycal&layout=edit&id=' . $id, $pairs);

        $this->assertSame([], $saved->phpErrors());
        $this->assertSame([], $this->exportedEvent($title)['tag_ids']);
    }
}
