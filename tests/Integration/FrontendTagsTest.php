<?php

namespace Dinkycal\Tests\Integration;

/** What visitors see of tags: the filter, the marks on lists and pages, and that unpublished things stay hidden. */
final class FrontendTagsTest extends DinkycalTestCase
{
    private const LIST = 'index.php?option=com_dinkycal&view=events';

    /** @return list<string> the titles of the events in the main list of a page (not of a module on it) */
    private function titles(Response $page): array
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

    public function testTheTagFilterShowsOnlyTheEventsWithTheTag(): void
    {
        $category = $this->createCategory(self::unique('Kat Front'));
        $jazz = $this->createTag(self::unique('Jazz'));
        $rock = $this->createTag(self::unique('Rock'));
        $alias = strtolower(str_replace(' ', '-', self::unique('Jazz')));
        $jazzEvent = self::unique('Jazznacht');
        $rockEvent = self::unique('Rocknacht');
        $bareEvent = self::unique('Ohne Tags');

        $this->saveEvent(['jform[title]' => $jazzEvent, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $jazz]]);
        $this->saveEvent(['jform[title]' => $rockEvent, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $rock]]);
        $this->saveEvent(['jform[title]' => $bareEvent, 'jform[category_id]' => (string) $category]);

        $visitor = self::visitor();
        $filtered = $visitor->get(self::LIST . '&tag=' . $alias . '&limit=100');

        $this->assertSame(200, $filtered->status);
        $this->assertSame([], $filtered->phpErrors());
        $this->assertContains($jazzEvent, $this->titles($filtered));
        $this->assertNotContains($rockEvent, $this->titles($filtered));
        $this->assertNotContains($bareEvent, $this->titles($filtered));

        $all = $this->titles($visitor->get(self::LIST . '&limit=100'));
        $this->assertContains($rockEvent, $all);
        $this->assertContains($bareEvent, $all);

        // The alias is not case sensitive.
        $this->assertContains($jazzEvent, $this->titles($visitor->get(self::LIST . '&tag=' . strtoupper($alias) . '&limit=100')));

        // The list shows the tag as a link to its own filter.
        $this->assertStringContainsString('tag=' . $alias, $visitor->get(self::LIST . '&limit=100')->body);
    }

    public function testANameThatNoTagHasShowsNothingNotEverything(): void
    {
        $this->saveEvent(['jform[title]' => self::unique('Irgendein Termin'), 'jform[category_id]' => (string) $this->createCategory(self::unique('Kat Nichts'))]);

        $page = self::visitor()->get(self::LIST . '&tag=gibt-es-nicht&limit=100');

        $this->assertSame(200, $page->status);
        $this->assertSame([], $this->titles($page));
    }

    public function testAnUnpublishedTagIsInvisibleOnTheFrontend(): void
    {
        $category = $this->createCategory(self::unique('Kat Versteckt'));
        $tag = $this->createTag(self::unique('Versteckt'), 0);
        $alias = strtolower(str_replace(' ', '-', self::unique('Versteckt')));
        $title = self::unique('Mit verstecktem Tag');

        $saved = $this->saveEvent(['jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]]);
        $id = $this->eventIdOf($saved);

        $visitor = self::visitor();

        $this->assertSame([], $this->titles($visitor->get(self::LIST . '&tag=' . $alias . '&limit=100')), 'no filter by an unpublished tag');
        $this->assertContains($title, $this->titles($visitor->get(self::LIST . '&limit=100')), 'the event itself stays visible');
        $this->assertStringNotContainsString('tag=' . $alias, $visitor->get(self::LIST . '&limit=100')->body, 'no link');
        $this->assertStringNotContainsString('tag=' . $alias, $visitor->get('index.php?option=com_dinkycal&view=event&id=' . $id)->body, 'no link on the event page');
    }

    public function testTheEventPageLinksItsTags(): void
    {
        $category = $this->createCategory(self::unique('Kat Seite'));
        $tag = $this->createTag(self::unique('Seitentag'));
        $alias = strtolower(str_replace(' ', '-', self::unique('Seitentag')));
        $id = $this->eventIdOf($this->saveEvent([
            'jform[title]' => self::unique('Seite mit Tag'), 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag],
        ]));

        $page = self::visitor()->get('index.php?option=com_dinkycal&view=event&id=' . $id);

        $this->assertSame(200, $page->status);
        $this->assertSame([], $page->phpErrors());
        $this->assertStringContainsString('tag=' . $alias, $page->body);
    }

    public function testAnUnpublishedEventNeverShowsAndAnUnknownIdIs404(): void
    {
        $title = self::unique('Entwurf');
        $id = $this->eventIdOf($this->saveEvent(['jform[title]' => $title, 'jform[published]' => '0']));

        $this->assertSame(404, self::visitor()->get('index.php?option=com_dinkycal&view=event&id=' . $id)->status);
        $this->assertNotContains($title, $this->titles(self::visitor()->get(self::LIST . '&limit=100')));
    }

    public function testTheTagMenuItemLayoutFixesTheTag(): void
    {
        $category = $this->createCategory(self::unique('Kat Layout'));
        $tag = $this->createTag(self::unique('Layouttag'));
        $inside = self::unique('Im Layout');
        $outside = self::unique('Außerhalb');

        $this->saveEvent(['jform[title]' => $inside, 'jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]]);
        $this->saveEvent(['jform[title]' => $outside, 'jform[category_id]' => (string) $category]);

        $page = self::visitor()->get(self::LIST . '&layout=tag&tag_id=' . $tag . '&limit=100');

        $this->assertContains($inside, $this->titles($page));
        $this->assertNotContains($outside, $this->titles($page));
        $this->assertSame([], $page->phpErrors());
    }
}
