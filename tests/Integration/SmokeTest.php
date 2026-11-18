<?php

namespace Dinkycal\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every page of the component loads without a PHP error. The test instance prints warnings and deprecations
 * into the page (display_errors) with the highest error reporting, so a missing "use" statement or a null
 * passed to a string function shows up here at once.
 */
final class SmokeTest extends DinkycalTestCase
{
    /** @return iterable<string, array{string}> */
    public static function backendPages(): iterable
    {
        foreach (['events', 'categories', 'venues', 'tags', 'transfer'] as $view) {
            yield 'list ' . $view => ['administrator/index.php?option=com_dinkycal&view=' . $view];
        }

        yield 'filtered events' => ['administrator/index.php?option=com_dinkycal&view=events&filter[tag]=none&filter[published]=*&filter[search]=x'];
        yield 'venue duplicates' => ['administrator/index.php?option=com_dinkycal&view=venues&filter[check]=duplicates'];
        yield 'new event' => ['administrator/index.php?option=com_dinkycal&task=event.add'];
        yield 'new category' => ['administrator/index.php?option=com_dinkycal&task=category.add'];
        yield 'new venue' => ['administrator/index.php?option=com_dinkycal&task=venue.add'];
        yield 'new tag' => ['administrator/index.php?option=com_dinkycal&task=tag.add'];
        yield 'options' => ['administrator/index.php?option=com_config&view=component&component=com_dinkycal'];
    }

    /** @return iterable<string, array{string}> */
    public static function frontendPages(): iterable
    {
        yield 'event list' => ['index.php?option=com_dinkycal&view=events'];
        yield 'past events' => ['index.php?option=com_dinkycal&view=events&time_scope=past'];
        yield 'search' => ['index.php?option=com_dinkycal&view=events&q=test&from=2026-01-01&to=2030-12-31'];
        yield 'unknown tag' => ['index.php?option=com_dinkycal&view=events&tag=does-not-exist'];
        yield 'home' => ['index.php'];
    }

    #[DataProvider('backendPages')]
    public function testBackendPageLoads(string $path): void
    {
        $page = self::admin()->get($path);

        $this->assertSame(200, $page->status, $path);
        $this->assertSame([], $page->phpErrors(), $path);
        $this->assertStringNotContainsString('COM_DINKYCAL_', $page->text(), 'an untranslated language key is visible on ' . $path);

        // A form that was opened stays checked out: leave it again.
        if (str_contains($path, '.add')) {
            self::admin()->get('administrator/index.php?option=com_dinkycal&view=' . preg_replace('/^.*task=(\w+)\.add.*$/', '$1', $path) . 's');
        }
    }

    #[DataProvider('frontendPages')]
    public function testFrontendPageLoads(string $path): void
    {
        $page = self::visitor()->get($path);

        $this->assertSame(200, $page->status, $path);
        $this->assertSame([], $page->phpErrors(), $path);
    }

    public function testTheNewEventFormOffersTheTagsField(): void
    {
        $page = self::admin()->get('administrator/index.php?option=com_dinkycal&task=event.add');

        $this->assertStringContainsString('name="jform[tag_ids][]"', $page->body);
    }

    public function testAnEventThatDoesNotExistAnswers404(): void
    {
        $page = self::visitor()->get('index.php?option=com_dinkycal&view=event&id=99999999');

        $this->assertSame(404, $page->status);
    }
}
