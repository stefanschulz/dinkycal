<?php

namespace Dinkycal\Tests\Integration;

/** The map picture taken in the venue form is stored as a file, replaced, and removed with its venue. */
final class VenuePictureTest extends DinkycalTestCase
{
    private function save(int $id, string $picture): Response
    {
        return self::admin()->submitForm(
            self::ADMIN . '&task=venue.edit&id=' . $id,
            'venue-form',
            'administrator/index.php?option=com_dinkycal&layout=edit&id=' . $id,
            ['jform[map_picture]' => $picture],
            ['task' => 'venue.apply']
        );
    }

    private function jpeg(string $name): string
    {
        return 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents(__DIR__ . '/fixtures/' . $name . '.jpg'));
    }

    /** The picture's path as the edit form shows it, '' without one. */
    private function picture(int $id): string
    {
        preg_match('#images/dinkycal/maps/venue-' . $id . '-[0-9a-f]{8}\.jpg#', self::admin()->get(self::ADMIN . '&task=venue.edit&id=' . $id)->body, $m);

        return $m[0] ?? '';
    }

    public function testThePictureIsStoredReplacedAndRemovedWithTheVenue(): void
    {
        $id = $this->createVenue(self::unique('Bildort'));

        $this->assertSame([], $this->save($id, $this->jpeg('red'))->phpErrors());
        $first = $this->picture($id);
        $this->assertNotSame('', $first);
        $this->assertSame(200, self::visitor()->get($first)->status);

        // Anything that is not a JPEG is refused.
        foreach (['data:image/jpeg;base64,' . base64_encode('<?php echo 1;'), 'data:text/html;base64,PGI+', 'nonsense'] as $bad) {
            $this->assertSame([], $this->save($id, $bad)->phpErrors());
            $this->assertSame($first, $this->picture($id));
        }

        $this->save($id, $this->jpeg('blue'));
        $second = $this->picture($id);
        $this->assertNotSame($first, $second);
        $this->assertSame(404, self::visitor()->get($first)->status, 'the old file is gone');

        // Saving without a new picture keeps it.
        $this->save($id, '');
        $this->assertSame($second, $this->picture($id));

        foreach (['trash', 'delete'] as $task) {
            $token = (string) self::admin()->get(self::ADMIN . '&view=venues&filter[published]=*')->token();
            self::admin()->post(self::ADMIN . '&view=venues', [['task', 'venues.' . $task], ['boxchecked', '1'], ['cid[]', (string) $id], [$token, '1']]);
        }

        $this->forget('venues', $id);
        $this->assertSame(404, self::visitor()->get($second)->status, 'removed with its venue');
    }
}
