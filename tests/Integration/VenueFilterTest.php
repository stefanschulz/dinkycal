<?php

namespace Dinkycal\Tests\Integration;

/** The venue list can be narrowed down by map picture and by the events of a venue, and shows who has a picture. */
final class VenueFilterTest extends DinkycalTestCase
{
    public function testFiltersByPictureAndEvents(): void
    {
        $mark     = 'Ortsfilter' . bin2hex(random_bytes(4));
        $category = $this->createCategory(self::unique('Filterrubrik'));
        $venues   = [];

        foreach (['kommend', 'vorbei', 'leer'] as $name) {
            $venues[$name] = $this->createVenue($mark . ' ' . $name);
        }

        foreach (['kommend' => ['2020-01-01', '2099-01-01'], 'vorbei' => ['2020-01-01']] as $name => $dates) {
            foreach ($dates as $date) {
                $this->eventIdOf($this->saveEvent([
                    'jform[title]' => $mark . ' Termin ' . $name . ' ' . $date, 'jform[category_id]' => (string) $category,
                    'jform[venue_id]' => (string) $venues[$name], 'jform[date_from]' => $date, 'jform[date_to]' => $date,
                ]));
            }
        }

        self::admin()->submitForm(
            self::ADMIN . '&task=venue.edit&id=' . $venues['vorbei'],
            'venue-form',
            'administrator/index.php?option=com_dinkycal&layout=edit&id=' . $venues['vorbei'],
            ['jform[map_picture]' => 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents(__DIR__ . '/fixtures/red.jpg'))],
            ['task' => 'venue.apply']
        );

        $list = function (string $events, string $picture) use ($mark): array {
            $page = self::admin()->get(self::ADMIN . '&view=venues&filter[published]=*&filter[check]=&filter[search]=' . $mark
                . '&filter[events]=' . $events . '&filter[picture]=' . $picture);
            $this->assertSame([], $page->phpErrors());

            return array_values(array_filter(['kommend', 'vorbei', 'leer'], static fn (string $n): bool => str_contains($page->body, $mark . ' ' . $n)));
        };

        try {
            $this->assertSame(['kommend', 'vorbei', 'leer'], $list('', ''));
            $this->assertSame(['kommend'], $list('upcoming', ''));
            $this->assertSame(['vorbei'], $list('past', ''));
            $this->assertSame(['leer'], $list('none', ''));
            $this->assertSame(['vorbei'], $list('', 'with'));
            $this->assertSame(['kommend', 'leer'], $list('', 'without'));
            $this->assertSame(['kommend'], $list('upcoming', 'without'));

            $body = self::admin()->get(self::ADMIN . '&view=venues&filter[search]=' . $mark . '&filter[events]=&filter[picture]=')->body;
            $this->assertSame(1, substr_count($body, 'dinkycal-has-picture'));
        } finally {
            // The list remembers its filters in the session.
            self::admin()->get(self::ADMIN . '&view=venues&filter[search]=&filter[events]=&filter[picture]=&filter[published]=');
        }
    }
}
