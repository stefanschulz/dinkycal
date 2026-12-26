<?php

namespace Dinkycal\Plugin\Content\Dinkycal\Extension;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\NoticeHelper;
use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Dinkycal\Component\Dinkycal\Site\Model\EventModel;
use Dinkycal\Component\Dinkycal\Site\Model\EventsModel;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\Event\SubscriberInterface;

/**
 * Parses {dinkycal id=..} (single event) and {dinkycal category=.. tag=.. limit=.. scope=..}
 * (mini list; tag is the alias of a tag) tags in article text, similar in spirit to core's {loadmodule ..} plugin.
 * scope is 'upcoming' or 'past' (an archive); omitted/anything else falls back to the
 * component's own global "Default time scope" option.
 */
final class Dinkycal extends CMSPlugin implements SubscriberInterface
{
    private const TAG_REGEX = '/{dinkycal\s+([^}]*)}/i';

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'onContentPrepare',
        ];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!\is_object($item) || !property_exists($item, 'text') || $item->text === null) {
            return;
        }

        if (!str_contains($item->text, '{dinkycal')) {
            return;
        }

        // Don't bake today's dynamic event list/snippet permanently into the search index -
        // same reasoning as core's {loadmodule} plugin, which strips its own tags here too.
        if ($event->getContext() === 'com_finder.indexer') {
            $item->text = preg_replace(self::TAG_REGEX, '', $item->text);

            return;
        }

        $item->text = preg_replace_callback(
            self::TAG_REGEX,
            fn (array $match): string => $this->renderTag($this->parseAttributes($match[1])),
            $item->text
        );
    }

    private function parseAttributes(string $attributeString): array
    {
        $attributes = [];

        if (preg_match_all('/(\w+)\s*=\s*"?([^"\s]+)"?/', $attributeString, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $attributes[strtolower($match[1])] = $match[2];
            }
        }

        return $attributes;
    }

    private function renderTag(array $attributes): string
    {
        $app = $this->getApplication();

        if ($app === null) {
            return '';
        }

        // getDocument() is only on the narrower CMSWebApplicationInterface, not the broad
        // CMSApplicationInterface getApplication() itself returns - guard rather than assume.
        if ($app instanceof CMSWebApplicationInterface) {
            $app->getDocument()->getWebAssetManager()->registerAndUseStyle('com_dinkycal.style', 'com_dinkycal/style.css');
        }

        // The "Cancelled" badge text lives in the component's language file.
        $app->getLanguage()->load('com_dinkycal', JPATH_SITE);

        $component = $app->bootComponent('com_dinkycal');

        if (!$component instanceof MVCFactoryServiceInterface) {
            return '';
        }

        try {
            $factory = $component->getMVCFactory();
        } catch (\UnexpectedValueException) {
            return '';
        }

        if (isset($attributes['id'])) {
            return $this->renderSingle($factory, (int) $attributes['id']);
        }

        $categoryId = isset($attributes['category']) ? (int) $attributes['category'] : 0;
        $tagAlias   = (string) ($attributes['tag'] ?? '');
        $limit      = isset($attributes['limit']) ? max(1, (int) $attributes['limit']) : 5;
        $timeScope  = EventsModel::resolveTimeScope((string) ($attributes['scope'] ?? ''));

        return $this->renderList($factory, $categoryId, $tagAlias, $limit, $timeScope);
    }

    private function renderSingle(MVCFactoryInterface $factory, int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        /** @var EventModel $model */
        $model = $factory->createModel('Event', 'Site', ['ignore_request' => true]);

        try {
            $item = $model->getItem($id);
        } catch (\Exception) {
            // Not found / unpublished - silently drop the tag, same as {loadmodule} does
            // for a module that doesn't exist.
            return '';
        }

        return '<div class="dinkycal-content dinkycal-content-single">' . $this->renderEvent($item) . '</div>';
    }

    private function renderList(MVCFactoryInterface $factory, int $categoryId, string $tagAlias, int $limit, string $timeScope): string
    {
        /** @var EventsModel $model */
        $model = $factory->createModel('Events', 'Site', ['ignore_request' => true]);

        $model->setState('list.start', 0);
        $model->setState('list.limit', $limit);
        $model->setState('filter.category_id', $categoryId);
        $model->setState('filter.time_scope', $timeScope);

        // A tag that does not exist (or is unpublished) matches nothing, it must not widen the list to all events.
        if ($tagAlias !== '') {
            $model->setState('filter.tag_id', \Dinkycal\Component\Dinkycal\Site\Helper\TagHelper::idByAlias(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class), $tagAlias) ?: -1);
        }

        $items = $model->getItems();

        if (!$items) {
            return '';
        }

        $html = '<ul class="dinkycal-content dinkycal-content-list">';

        foreach ($items as $item) {
            $html .= '<li>' . $this->renderEvent($item) . '</li>';
        }

        $html .= '</ul>';

        return $html;
    }

    private function renderEvent(object $item): string
    {
        $link = Route::_(RouteHelper::event((int) $item->id, (string) $item->alias));

        $html = '<div class="dinkycal-event" data-date="' . htmlspecialchars((string) $item->date_from, ENT_QUOTES, 'UTF-8') . '">';

        if ($notice = NoticeHelper::get($item)) {
            $html .= '<div class="dinkycal-event-status"><span class="dinkycal-badge dinkycal-badge-' . $notice['type'] . '">'
                . htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8')
                . '</span></div>';
        }

        $dateFormat = Text::_(ComponentHelper::getParams('com_dinkycal')->get('date_format', 'DATE_FORMAT_LC3'));

        $html .= '<div class="dinkycal-event-date">';
        // $tz=false: date_from/date_to are calendar dates without a time component, not UTC instants.
        $html .= HTMLHelper::_('date', $item->date_from, $dateFormat, false);

        if ($item->date_to && $item->date_to !== $item->date_from) {
            $html .= ' &ndash; ' . HTMLHelper::_('date', $item->date_to, $dateFormat, false);
        }

        $html .= '</div>';

        // Route::_() already returns HTML-escaped output (same as everywhere else this
        // component builds a link), so $link itself must not be escaped again here.
        $html .= '<div class="dinkycal-event-title">'
            . '<a href="' . $link . '">'
            . htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8')
            . '</a></div>';

        if (!empty($item->category_title)) {
            $html .= '<div class="dinkycal-event-category">' . htmlspecialchars($item->category_title, ENT_QUOTES, 'UTF-8') . '</div>';
        }

        if (!empty($item->location)) {
            $html .= '<div class="dinkycal-event-location">' . htmlspecialchars($item->location, ENT_QUOTES, 'UTF-8') . '</div>';
        }

        if (!empty($item->tags)) {
            $html .= '<ul class="dinkycal-event-tags">';

            foreach ($item->tags as $tag) {
                // Route::_() already returns HTML-escaped output, see the title link above.
                $html .= '<li><a class="dinkycal-tag" href="' . Route::_(RouteHelper::tag($tag->alias, (string) $item->date_to)) . '">'
                    . htmlspecialchars($tag->title, ENT_QUOTES, 'UTF-8') . '</a></li>';
            }

            $html .= '</ul>';
        }

        $html .= '</div>';

        return $html;
    }
}
