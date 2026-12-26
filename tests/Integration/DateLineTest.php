<?php

namespace Dinkycal\Tests\Integration;

/** The date line reads "1 January 2099, 21:00-23:00": no blank before the comma, which CSS could not remove. */
final class DateLineTest extends DinkycalTestCase
{
    public function testNoBlankBeforeTheCommaOnPageAndList(): void
    {
        $category = $this->createCategory(self::unique('Datumsrubrik'));
        $mark     = 'Datumszeile' . bin2hex(random_bytes(4));

        foreach (['2099-03-01' => 'eintaegig', '2099-03-03' => 'mehrtaegig'] as $to => $name) {
            $id = $this->eventIdOf($this->saveEvent([
                'jform[title]' => $mark . ' ' . $name, 'jform[category_id]' => (string) $category,
                'jform[date_from]' => '2099-03-01', 'jform[date_to]' => $to, 'jform[time_from]' => '21:00', 'jform[time_to]' => '23:00',
            ]));

            foreach (['view=event&id=' . $id, 'view=events&filter[search]=' . $mark] as $view) {
                preg_match_all('#<div class="dinkycal-event-date">(.*?)</div>#s', self::visitor()->get('index.php?option=com_dinkycal&' . $view)->body, $m);
                $this->assertNotEmpty($m[1]);

                foreach ($m[1] as $line) {
                    $text = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($line))));
                    $this->assertMatchesRegularExpression('/2099, 21:00-23:00$/', $text);
                }
            }
        }
    }
}
