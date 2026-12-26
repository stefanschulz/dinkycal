<?php

namespace Dinkycal\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

/** A tag link leads into an event list of the same time scope, whatever the order of the menu items. */
final class TagLinkTest extends DinkycalTestCase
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
    private function createMenuItem(string $alias, array $request, string $layout = ''): void
    {
        $fields = [];

        foreach ($request as $name => $value) {
            $fields['jform[request][' . $name . ']'] = $value;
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
        $this->menuItems[] = (int) $m[1];
    }

    private function tagLink(Response $page, string $alias): string
    {
        $this->assertSame(1, preg_match('#class="dinkycal-tag" href="([^"]*tag=' . preg_quote($alias, '#') . '[^"]*)"#', $page->body, $m), 'no tag link on ' . $page->url);

        return html_entity_decode($m[1]);
    }

    /** @return iterable<string, array{bool}> */
    public static function orders(): iterable
    {
        yield 'archive first' => [true];
        yield 'upcoming first' => [false];
    }

    #[DataProvider('orders')]
    public function testTagLinksStayInTheirTimeScope(bool $archiveFirst): void
    {
        $suffix = bin2hex(random_bytes(3));
        $lists = ['archiv-' . $suffix => 'past', 'termine-' . $suffix => 'upcoming'];

        foreach ($archiveFirst ? $lists : array_reverse($lists, true) as $alias => $scope) {
            $this->createMenuItem($alias, ['time_scope' => $scope]);
        }

        $category = $this->createCategory(self::unique('Kat Link ' . $suffix));
        $tagTitle = self::unique('Linktag ' . $suffix);
        $tag = $this->createTag($tagTitle);
        $tagAlias = strtolower(str_replace(' ', '-', $tagTitle));
        $future = self::unique('Kommend ' . $suffix);
        $past = self::unique('Vorbei ' . $suffix);
        $common = ['jform[category_id]' => (string) $category, 'jform[tag_ids][]' => [(string) $tag]];
        $futureId = $this->eventIdOf($this->saveEvent(['jform[title]' => $future] + $common));
        $this->saveEvent(['jform[title]' => $past, 'jform[date_from]' => date('Y-m-d', strtotime('-30 days'))] + $common);

        $visitor = self::visitor();

        foreach (['termine-' . $suffix => [$future, $past], 'archiv-' . $suffix => [$past, $future]] as $list => [$shown, $hidden]) {
            $link = $this->tagLink($visitor->get('index.php/' . $list), $tagAlias);
            $this->assertStringContainsString('/' . $list . '?', $link);

            $titles = $this->titles($visitor->get($link));
            $this->assertContains($shown, $titles);
            $this->assertNotContains($hidden, $titles);
        }

        // From an event page the link leads to the list the event belongs to.
        $link = $this->tagLink($visitor->get('index.php?option=com_dinkycal&view=event&id=' . $futureId), $tagAlias);
        $this->assertContains($future, $this->titles($visitor->get($link)));

        // A tag menu item is never the target, and links on it lead to a general list.
        $this->createMenuItem('nurtag-' . $suffix, ['tag_id' => (string) $tag], 'tag');
        $link = $this->tagLink($visitor->get('index.php/nurtag-' . $suffix), $tagAlias);
        $this->assertStringContainsString('/termine-' . $suffix . '?', $link);
    }
}
