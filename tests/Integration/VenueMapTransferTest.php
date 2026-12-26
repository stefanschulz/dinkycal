<?php

namespace Dinkycal\Tests\Integration;

/** Position and map picture of a venue travel with export and import. */
final class VenueMapTransferTest extends DinkycalTestCase
{
    private function exportFile(bool $withImages): string
    {
        $token = (string) self::admin()->get(self::ADMIN . '&view=transfer')->token();

        return self::admin()->post('administrator/index.php?option=com_dinkycal&task=transfer.export', [
            ['with_images', $withImages ? '1' : '0'], ['delivery', 'download'], ['format', 'archive'], [$token, '1'],
        ])->body;
    }

    private function venueIn(string $json, string $title): ?array
    {
        foreach (json_decode($json, true)['venues'] as $venue) {
            if ($venue['title'] === $title) {
                return $venue;
            }
        }

        return null;
    }

    private function zipEntry(string $zip, string $name): string|false
    {
        $file = tempnam(sys_get_temp_dir(), 'dc');
        file_put_contents($file, $zip);
        $archive = new \ZipArchive();
        $this->assertTrue($archive->open($file));
        $content = $archive->getFromName($name);
        $archive->close();
        unlink($file);

        return $content;
    }

    public function testPositionAndPictureSurviveDeletingAndImporting(): void
    {
        $title = self::unique('Reiseort ' . bin2hex(random_bytes(3)));
        $id = $this->createVenue($title, 'Reiseweg 1');
        self::admin()->submitForm(
            self::ADMIN . '&task=venue.edit&id=' . $id,
            'venue-form',
            'administrator/index.php?option=com_dinkycal&layout=edit&id=' . $id,
            ['jform[lat]' => '51.481500', 'jform[lon]' => '7.216200', 'jform[map_zoom]' => '17',
                'jform[map_picture]' => 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents(__DIR__ . '/fixtures/red.jpg'))],
            ['task' => 'venue.apply']
        );

        // Without images only the position travels.
        $plain = $this->venueIn($this->exportFile(false), $title);
        $this->assertEqualsWithDelta(51.4815, $plain['lat'], 0.000001);
        $this->assertSame(17, $plain['map_zoom']);
        $this->assertArrayNotHasKey('map_image', $plain);

        $zip = $this->exportFile(true);
        $venue = $this->venueIn((string) $this->zipEntry($zip, 'dinkycal.json'), $title);
        $this->assertMatchesRegularExpression('#^maps/venue-' . $id . '-[0-9a-f]{8}\.jpg$#', $venue['map_image'] ?? '');
        $this->assertNotFalse($this->zipEntry($zip, $venue['map_image']));

        foreach (['trash', 'delete'] as $task) {
            $token = (string) self::admin()->get(self::ADMIN . '&view=venues&filter[published]=*')->token();
            self::admin()->post(self::ADMIN . '&view=venues', [['task', 'venues.' . $task], ['boxchecked', '1'], ['cid[]', (string) $id], [$token, '1']]);
        }

        $this->forget('venues', $id);

        $token = (string) self::admin()->get(self::ADMIN . '&view=transfer')->token();
        $uploaded = self::admin()->post('administrator/index.php?option=com_dinkycal&task=transfer.upload', [[$token, '1']],
            ['archive' => ['name' => 'maptrip.zip', 'type' => 'application/zip', 'content' => $zip]]);
        $this->assertSame(1, preg_match('/name="file" value="([^"]*maptrip[^"]*)"/', $uploaded->body, $m));
        $token = (string) self::admin()->get(self::ADMIN . '&view=transfer')->token();
        $done = self::admin()->post('administrator/index.php?option=com_dinkycal&task=transfer.import', [['file', $m[1]], [$token, '1']]);
        $this->assertSame([], $done->phpErrors());

        $back = $this->venueIn($this->exportFile(false), $title);
        $this->assertNotNull($back);
        $this->assertEqualsWithDelta(7.2162, $back['lon'], 0.000001);
        $this->assertSame(17, $back['map_zoom']);

        preg_match('#images/dinkycal/maps/venue-' . $back['id'] . '-[0-9a-f]{8}\.jpg#', self::admin()->get(self::ADMIN . '&task=venue.edit&id=' . $back['id'])->body, $picture);
        $this->assertNotEmpty($picture, 'the picture is back under the new id');
        $this->assertSame(200, self::visitor()->get($picture[0])->status);
    }
}
