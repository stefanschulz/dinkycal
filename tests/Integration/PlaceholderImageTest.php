<?php

namespace Dinkycal\Tests\Integration;

/** Lists that show pictures give events without one a placeholder, so that the entries look alike. */
final class PlaceholderImageTest extends DinkycalTestCase
{
    /** @var list<int> */
    private array $menuItems = [];

    protected function tearDown(): void
    {
        foreach (['items.trash', 'items.delete'] as $task) {
            $page = self::admin()->get('administrator/index.php?option=com_menus&view=items&menutype=mainmenu');
            $fields = [['task', $task], ['menutype', 'mainmenu'], ['boxchecked', (string) \count($this->menuItems)], [(string) $page->token(), '1']];

            foreach ($this->menuItems as $id) {
                $fields[] = ['cid[]', (string) $id];
            }

            self::admin()->post('administrator/index.php?option=com_menus&view=items&menutype=mainmenu', $fields);
        }
    }

    /** The extension id of the component, which the menu item form otherwise gets from its type picker. */
    private function componentId(): string
    {
        $page = self::admin()->get('administrator/index.php?option=com_installer&view=manage&filter[search]=DinkyCal&filter[type]=component');
        $this->assertSame(1, preg_match('/name="cid\[\]" value="(\d+)"/', $page->body, $m), 'component not found in the extension list');

        return $m[1];
    }

    /** @param array<string, string> $request the request fields of the menu item type */
    private function createMenuItem(string $alias, array $request, string $layout = ''): int
    {
        $fields = [];

        foreach ($request as $name => $value) {
            $fields[str_starts_with($name, 'jform[') ? $name : 'jform[request][' . $name . ']'] = $value;
        }

        $saved = self::admin()->submitForm(
            'administrator/index.php?option=com_menus&task=item.add&menutype=mainmenu',
            'item-form',
            'administrator/index.php?option=com_menus&view=item&layout=edit&id=0',
            [
                'jform[title]' => $alias, 'jform[alias]' => $alias, 'jform[type]' => 'component',
                'jform[link]' => 'index.php?option=com_dinkycal&view=events' . ($layout !== '' ? '&layout=' . $layout : ''),
                'jform[component_id]' => $this->componentId(),
                'jform[menutype]' => 'mainmenu', 'jform[published]' => '1', 'jform[access]' => '1', 'jform[language]' => '*',
            ] + $fields,
            ['task' => 'item.apply']
        );

        $this->assertSame(1, preg_match('/[?&]id=(\d+)/', $saved->url, $m), 'menu item not created: ' . json_encode($saved->messages()));
        return $this->menuItems[] = (int) $m[1];
    }

    public function testAListWithPicturesShowsAPlaceholderForEventsWithoutOne(): void
    {
        $category = $this->createCategory(self::unique('Platzhalterrubrik'));
        $mark     = 'Platzhalter' . bin2hex(random_bytes(4));

        foreach (['mit' => 'images/joomla_black.png', 'ohne' => ''] as $name => $image) {
            $this->eventIdOf($this->saveEvent([
                'jform[title]' => $mark . ' ' . $name, 'jform[category_id]' => (string) $category, 'jform[image]' => $image,
                'jform[date_from]' => '2099-05-01', 'jform[date_to]' => '2099-05-01',
            ]));
        }

        $list = function (string $show) use ($mark): string {
            $item = $this->createMenuItem(strtolower($mark) . $show, ['jform[params][show_image]' => $show]);
            $page = self::visitor()->get('index.php?option=com_dinkycal&view=events&Itemid=' . $item . '&filter[search]=' . $mark);
            $this->assertSame([], $page->phpErrors());

            return $page->body;
        };

        $with = $list('1');
        $this->assertSame(2, substr_count($with, '<a class="dinkycal-event-thumb'));
        $this->assertSame(1, substr_count($with, 'dinkycal-event-thumb-placeholder'));
        $this->assertStringContainsString('media/com_dinkycal/images/placeholder.svg', $with);
        $this->assertSame(200, self::visitor()->get('media/com_dinkycal/images/placeholder.svg')->status);

        $this->assertStringNotContainsString('dinkycal-event-thumb', $list('0'));
    }
}
