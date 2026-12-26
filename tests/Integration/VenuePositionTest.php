<?php

namespace Dinkycal\Tests\Integration;

/** The marker's position is kept at the venue; the edit form carries it and the address of the search service. */
final class VenuePositionTest extends DinkycalTestCase
{
    private function edit(int $id): Response
    {
        return self::admin()->get(self::ADMIN . '&task=venue.edit&id=' . $id);
    }

    private function save(int $id, string $lat, string $lon, string $zoom): Response
    {
        return self::admin()->submitForm(
            self::ADMIN . '&task=venue.edit&id=' . $id,
            'venue-form',
            'administrator/index.php?option=com_dinkycal&layout=edit&id=' . $id,
            ['jform[lat]' => $lat, 'jform[lon]' => $lon, 'jform[map_zoom]' => $zoom],
            ['task' => 'venue.apply']
        );
    }

    /** @return array<string, string> the three hidden values of the form */
    private function position(int $id): array
    {
        $body = $this->edit($id)->body;
        $values = [];

        foreach (['lat', 'lon', 'map_zoom'] as $name) {
            $this->assertSame(1, preg_match('/name="jform\[' . $name . '\]"[^>]*?value="([^"]*)"/', $body, $m), $name);
            $values[$name] = $m[1];
        }

        return $values;
    }

    public function testLeafletComesFromThisSite(): void
    {
        foreach (['venue', 'event'] as $view) {
            $body = self::admin()->get(self::ADMIN . '&task=' . $view . '.add')->body;
            $this->assertStringNotContainsString('cdnjs.', $body);

            foreach (['js', 'css'] as $type) {
                $this->assertMatchesRegularExpression('#media/com_dinkycal/vendor/leaflet/leaflet\.min\.' . $type . '#', $body);
                $this->assertSame(200, self::visitor()->get('media/com_dinkycal/vendor/leaflet/leaflet.min.' . $type)->status);
            }
        }

        $this->assertSame(200, self::visitor()->get('media/com_dinkycal/vendor/leaflet/images/marker-icon.png')->status);
    }

    public function testThePositionIsStoredRefusedWhenImpossibleAndCanBeCleared(): void
    {
        $id = $this->createVenue(self::unique('Positionsort'));

        $this->assertStringContainsString('nominatim.openstreetmap.org', str_replace('\\/', '/', $this->edit($id)->body));

        $this->assertSame([], $this->save($id, '51.481500', '7.216200', '17')->phpErrors());
        $this->assertSame(['lat' => '51.481500', 'lon' => '7.216200', 'map_zoom' => '17'], $this->position($id));

        foreach ([['91', '7', '17'], ['51', '181', '17'], ['abc', '7', '17'], ['51', '', '17'], ['51', '7', '30']] as [$lat, $lon, $zoom]) {
            $this->assertSame([], $this->save($id, $lat, $lon, $zoom)->phpErrors());
        }

        // Each refused save leaves what was typed in the session; cancel to read the stored values again.
        self::admin()->submitForm(self::ADMIN . '&task=venue.edit&id=' . $id, 'venue-form', 'administrator/index.php?option=com_dinkycal&layout=edit&id=' . $id, [], ['task' => 'venue.cancel']);
        $this->assertSame(['lat' => '51.481500', 'lon' => '7.216200', 'map_zoom' => '17'], $this->position($id));

        $this->save($id, '', '', '');
        $this->assertSame(['lat' => '', 'lon' => '', 'map_zoom' => ''], $this->position($id));
    }
}
