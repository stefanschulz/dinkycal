<?php

namespace Dinkycal\Tests\Integration;

/** A tour key from an import file (any 1-32 letters and digits) works like one DinkyCal made itself. */
final class ImportedTourTest extends DinkycalTestCase
{
    private function import(array $events): void
    {
        $token = (string) self::admin()->get(self::ADMIN . '&view=transfer')->token();
        $document = ['format' => 'dinkycal-export', 'format_version' => 1, 'categories' => [], 'venues' => [], 'events' => $events];
        $uploaded = self::admin()->post('administrator/index.php?option=com_dinkycal&task=transfer.upload', [[$token, '1']], [
            'archive' => ['name' => 'tour.json', 'type' => 'application/json', 'content' => (string) json_encode($document)],
        ]);

        $this->assertSame(1, preg_match('/name="file" value="([^"]*tour[^"]*\.json)"/', $uploaded->body, $m));
        self::admin()->post('administrator/index.php?option=com_dinkycal&task=transfer.import', [['file', $m[1]], [(string) $uploaded->token(), '1']]);
    }

    private function batch(array $ids, string $value): void
    {
        $token = (string) self::admin()->get(self::ADMIN . '&view=events')->token();
        $fields = [['task', 'event.batch'], ['boxchecked', (string) \count($ids)], ['batch[tour]', $value], [$token, '1']];

        foreach ($ids as $id) {
            $fields[] = ['cid[]', (string) $id];
        }

        $this->assertSame([], self::admin()->post(self::ADMIN . '&view=events', $fields)->phpErrors());
    }

    private function tourOf(string $title): string
    {
        return (string) $this->exportedEvent($title)['tour'];
    }

    public function testAnImportedTourCanBeExtendedGroupedAndDissolved(): void
    {
        $key = 'AbC' . bin2hex(random_bytes(3));
        $date = date('Y-m-d', strtotime('+50 days'));
        $titles = [self::unique('Tour eins'), self::unique('Tour zwei')];
        $this->import(array_map(static fn (string $t): array => ['id' => crc32($t), 'title' => $t, 'date_from' => $date, 'tour' => $key], $titles));

        $ids = [];

        foreach ($titles as $title) {
            $ids[] = $this->remember('events', (int) $this->exportedEvent($title)['id']);
        }

        // Join by batch.
        $byBatch = self::unique('Tour per Stapel');
        $batchId = $this->eventIdOf($this->saveEvent(['jform[title]' => $byBatch, 'jform[published]' => '0']));
        $this->batch([$batchId], $key);
        $this->assertSame($key, $this->tourOf($byBatch));

        // Join through the form.
        $byForm = self::unique('Tour per Formular');
        $this->saveEvent(['jform[title]' => $byForm, 'jform[published]' => '0', 'jform[join_tour]' => $key]);
        $this->assertSame($key, $this->tourOf($byForm));

        // "Form a tour" takes the key one of them has; "leave the tour" releases them.
        $loose = self::unique('Tour lose');
        $looseId = $this->eventIdOf($this->saveEvent(['jform[title]' => $loose, 'jform[published]' => '0']));
        $this->batch([$ids[0], $looseId], 'group');
        $this->assertSame($key, $this->tourOf($loose));

        $this->batch([$looseId], 'ungroup');
        $this->assertSame('', $this->tourOf($loose));
    }
}
