<?php

namespace Dinkycal\Tests\Integration;

/** The frontend list shows what its address says - nothing is remembered from earlier requests of the same visitor. */
final class ListStateTest extends DinkycalTestCase
{
    private const LIST = 'index.php?option=com_dinkycal&view=events';

    public static function setUpBeforeClass(): void
    {
        // More events than one page of the site's default list length (20).
        $test = new self('setup');
        $category = $test->createCategory(self::unique('Kat Liste'));

        for ($i = 1; $i <= 22; $i++) {
            $test->saveEvent(['jform[title]' => self::unique(\sprintf('Liste %02d', $i)), 'jform[category_id]' => (string) $category]);
        }
    }

    /** What a visitor who has never been here sees. */
    private function fresh(string $path = self::LIST): array
    {
        return $this->titles(self::visitor()->get($path));
    }

    public function testThePageAndSearchAreNotRemembered(): void
    {
        $visitor = self::visitor();
        $visitor->get(self::LIST . '&limit=2&start=2');
        $this->assertSame($this->fresh(), $this->titles($visitor->get(self::LIST)), 'back on the first page');

        $visitor->get(self::LIST . '&q=Liste%2001');
        $this->assertSame($this->fresh(), $this->titles($visitor->get(self::LIST)), 'no search left over');
    }

    public function testListStateCannotBeSetThroughJoomlasFilterParameters(): void
    {
        $visitor = self::visitor();

        $this->assertSame($this->fresh(), $this->titles($visitor->get(self::LIST . '&filter[time_scope]=past')));
        $this->assertSame($this->fresh(), $this->titles($visitor->get(self::LIST)));
    }

    public function testThePageLengthStaysWithinBounds(): void
    {
        $this->assertCount(20, $this->fresh(self::LIST . '&limit=0'), 'no "show all"');
        $this->assertLessThanOrEqual(100, \count($this->fresh(self::LIST . '&limit=100000')));
    }

    public function testArraysInTheAddressCauseNoWarning(): void
    {
        foreach (['&filter[search][]=x', '&q[]=x', '&tag[]=x', '&from[]=x', '&limit[]=5', '&time_scope[]=past'] as $query) {
            $page = self::visitor()->get(self::LIST . $query);

            $this->assertSame(200, $page->status, $query);
            $this->assertSame([], $page->phpErrors(), $query);
        }
    }

    public function testThePageLinksKeepSearchAndPageLength(): void
    {
        $visitor = self::visitor();
        $first = $visitor->get(self::LIST . '&limit=2&q=' . rawurlencode(self::unique('Liste')));

        $this->assertSame(1, preg_match('#<a[^>]*href="([^"]*start=2[^"]*)"#', $first->body, $m), 'there is a link to page 2');

        $second = $this->titles(self::visitor()->get(html_entity_decode($m[1])));

        $this->assertCount(2, $second);
        $this->assertSame([], array_intersect($this->titles($first), $second));
        $this->assertStringContainsString(self::unique('Liste'), $second[0]);
    }
}
