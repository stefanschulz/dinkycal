<?php

namespace Dinkycal\Tests\Integration;

/** The redirect report counts the old URLs that another DinkyCal event happens to answer itself. */
final class RedirectShadowTest extends DinkycalTestCase
{
    public function testOldUrlsTakenByAnotherPublishedEventAreCounted(): void
    {
        $view = self::admin()->get(self::ADMIN . '&view=transfer');

        if (!str_contains($view->body, 'migration.redirectsAnalyze')) {
            $this->markTestSkipped('no iCagenda tables in this instance (run.sh creates them, with the records for this test)');
        }

        $page = self::admin()->post('administrator/index.php?option=com_dinkycal&task=migration.redirectsAnalyze', [
            ['redirect_prefixes', 'kalender'], [(string) $view->token(), '1'],
        ]);

        $this->assertSame([], $page->phpErrors());
        $this->assertSame(1, preg_match('#Old events whose URL already shows[^<]*</t[hd]>\s*<td[^>]*>\s*(\d+)\s*</td>#', $page->body, $m), json_encode($page->messages()));
        $this->assertSame(1, (int) $m[1], 'the published look-alike counts, the unpublished one does not');
    }
}
