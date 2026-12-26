<?php

namespace Dinkycal\Tests\Integration;

/** Events with the same date and time have a fixed order, so paging neither repeats nor loses one. */
final class SortOrderTest extends DinkycalTestCase
{
    private const LIST = 'index.php?option=com_dinkycal&view=events';

    /** @return array{category: int, stem: string, ids: list<int>, titles: list<string>} four events at the same moment, oldest id first */
    private function twins(string $name, string $when): array
    {
        $category = $this->createCategory(self::unique('Gleichstand ' . $name));
        $stem = self::unique('Zeitgleich ' . $name);
        $date = date('Y-m-d', strtotime($when));
        $ids = $titles = [];

        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $titles[] = $title = $stem . ' ' . $letter;
            $ids[] = $this->eventIdOf($this->saveEvent([
                'jform[title]' => $title, 'jform[category_id]' => (string) $category, 'jform[date_from]' => $date, 'jform[time_from]' => '20:00',
            ]));
        }

        return ['category' => $category, 'stem' => $stem, 'ids' => $ids, 'titles' => $titles];
    }

    /** @return list<string> the pages of two, one after the other */
    private function pages(string $path): array
    {
        $visitor = self::visitor();

        return array_merge($this->titles($visitor->get($path . '&limit=2')), $this->titles($visitor->get($path . '&limit=2&start=2')));
    }

    public function testTheUpcomingListAndTheArchiveOrderTiesById(): void
    {
        $upcoming = $this->twins('kommend', '+40 days');
        $this->assertSame($upcoming['titles'], $this->pages(self::LIST . '&category_id=' . $upcoming['category']));

        $past = $this->twins('Archiv', '-40 days');
        $this->assertSame(array_reverse($past['titles']), $this->pages(self::LIST . '&time_scope=past&category_id=' . $past['category']));
    }

    public function testTheBackendListOrdersTiesById(): void
    {
        $twins = $this->twins('Verwaltung', '+41 days');
        $orders = [];

        foreach (['ASC', 'DESC'] as $direction) {
            $page = self::admin()->get(self::ADMIN . '&view=events&filter[search]=' . rawurlencode($twins['stem']) . '&list[fullordering]=' . rawurlencode('a.date_from ' . $direction));
            preg_match_all('/name="cid\[\]" value="(\d+)"/', $page->body, $m);
            $orders[$direction] = array_map('intval', $m[1]);
        }

        // The list remembers search and order: the other tests get it back as it was.
        self::admin()->get(self::ADMIN . '&view=events&filter[search]=&list[fullordering]=' . rawurlencode('a.id DESC'));

        $this->assertSame(['ASC' => $twins['ids'], 'DESC' => array_reverse($twins['ids'])], $orders);
    }
}
