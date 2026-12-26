<?php

namespace Dinkycal\Tests\Integration;

/** The event page shows the venue's map picture and a link; opening it makes the visitor ask no third party. */
final class EventMapTest extends DinkycalTestCase
{
    private function page(array $fields): string
    {
        $category = $this->createCategory(self::unique('Kartenrubrik ' . bin2hex(random_bytes(3))));
        $id = $this->eventIdOf($this->saveEvent($fields + [
            'jform[title]' => self::unique('Kartentermin ' . bin2hex(random_bytes(3))), 'jform[category_id]' => (string) $category,
        ]));
        $page = self::visitor()->get('index.php?option=com_dinkycal&view=event&id=' . $id);

        $this->assertSame(200, $page->status);
        $this->assertSame([], $page->phpErrors());

        foreach (['cdnjs.', 'leaflet', 'nominatim', 'tile.openstreetmap', 'event-map.js'] as $thirdParty) {
            $this->assertStringNotContainsString($thirdParty, $page->body);
        }

        // Templates style this class for the former embedded map (fixed height), which would cut off the block.
        $this->assertStringNotContainsString('dinkycal-event-map', $page->body);

        return html_entity_decode($page->body);
    }

    public function testAVenueWithAPictureShowsItAndLinksToTheMarker(): void
    {
        $venue = $this->createVenue(self::unique('Kartenort'), 'Kartenweg 1');
        $picture = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents(__DIR__ . '/fixtures/red.jpg'));
        self::admin()->submitForm(
            self::ADMIN . '&task=venue.edit&id=' . $venue,
            'venue-form',
            'administrator/index.php?option=com_dinkycal&layout=edit&id=' . $venue,
            ['jform[lat]' => '51.481500', 'jform[lon]' => '7.216200', 'jform[map_zoom]' => '17', 'jform[map_picture]' => $picture],
            ['task' => 'venue.apply']
        );

        $body = $this->page(['jform[venue_id]' => (string) $venue]);

        $this->assertMatchesRegularExpression('#<img[^>]+images/dinkycal/maps/venue-' . $venue . '-[0-9a-f]{8}\.jpg#', $body);
        $this->assertStringContainsString('https://www.openstreetmap.org/?mlat=51.481500&mlon=7.216200#map=17/51.481500/7.216200', $body);
        $this->assertStringContainsString('https://www.openstreetmap.org/copyright', $body);
    }

    public function testAFreeAddressGetsOnlyTheSearchLink(): void
    {
        $body = $this->page(['jform[address]' => 'Freie Straße 5']);

        $this->assertStringContainsString('https://www.openstreetmap.org/search?query=Freie%20Stra%C3%9Fe%205', $body);
        $this->assertStringNotContainsString('images/dinkycal/maps/', $body);
    }
}
