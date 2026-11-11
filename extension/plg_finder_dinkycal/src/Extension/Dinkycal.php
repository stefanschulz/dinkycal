<?php

namespace Dinkycal\Plugin\Finder\Dinkycal\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Finder as FinderEvent;
use Joomla\CMS\Log\Log;
use Joomla\Component\Finder\Administrator\Indexer\Adapter;
use Joomla\Component\Finder\Administrator\Indexer\Indexer;
use Joomla\Component\Finder\Administrator\Indexer\Result;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\QueryInterface;
use Joomla\Event\SubscriberInterface;

/**
 * Smart Search adapter for DinkyCal events. Events have no access-level or per-category
 * publish-gating concept anywhere else in this component (see EventsModel and friends),
 * so this adapter is deliberately simpler than core's own content/contacts adapters: no
 * access-change tracking, no category-state relay - just reindex on save, remove on
 * delete, and update the index when the admin list's publish/unpublish/trash actions
 * fire onFinderChangeState (see that handler's own docblock for a caveat there).
 */
final class Dinkycal extends Adapter implements SubscriberInterface
{
    use DatabaseAwareTrait;

    // Left untyped like the parent Adapter's own declarations (@var string docblocks
    // there, not real type hints) - PHP forbids a child class adding a type to a property
    // the parent declared without one, so `protected string $context = ...` here would be
    // a fatal "must not be defined" compile error, not just a style nicety.

    /** @var string */
    protected $context = 'Events';

    /** @var string */
    protected $extension = 'com_dinkycal';

    /** @var string */
    protected $layout = 'event';

    /** @var string */
    protected $type_title = 'DinkyCal Event';

    /** @var string */
    protected $table = '#__dinkycal_events';

    /** @var string */
    protected $state_field = 'published';

    /** @var bool */
    protected $autoloadLanguage = true;

    /**
     * @noinspection PhpUnused Called by Joomla's event dispatcher via SubscriberInterface,
     *     never directly from this codebase.
     */
    public static function getSubscribedEvents(): array
    {
        return array_merge(parent::getSubscribedEvents(), [
            'onFinderAfterDelete' => 'onFinderAfterDelete',
            'onFinderAfterSave'   => 'onFinderAfterSave',
            'onFinderChangeState' => 'onFinderChangeState',
        ]);
    }

    /**
     * @noinspection PhpUnused Invoked by Joomla's event dispatcher via the string name in
     *     getSubscribedEvents(), never directly from this codebase.
     */
    public function onFinderAfterDelete(FinderEvent\AfterDeleteEvent $event): void
    {
        $context = $event->getContext();
        $table   = $event->getItem();

        if ($context === 'com_dinkycal.event') {
            $id = $table->id;
        } elseif ($context === 'com_finder.index') {
            $id = $table->link_id;
        } else {
            return;
        }

        // remove() is documented as "@throws \Exception on database error" - a search-index
        // hiccup must never turn into a fatal error on top of an already-successful delete.
        try {
            $this->remove($id);
        } catch (\Exception $e) {
            $this->logIndexFailure('remove event #' . (int) $id, $e);
        }
    }

    /**
     * @noinspection PhpUnused Invoked by Joomla's event dispatcher via the string name in
     *     getSubscribedEvents(), never directly from this codebase.
     */
    public function onFinderAfterSave(FinderEvent\AfterSaveEvent $event): void
    {
        if ($event->getContext() !== 'com_dinkycal.event') {
            return;
        }

        $id = $event->getItem()->id;

        // reindex() (and the index() it calls) can throw on a database error - same
        // reasoning as onFinderAfterDelete() above: this must not turn the user's actual
        // "save the event" action into a fatal error.
        try {
            $this->reindex($id);
        } catch (\Exception $e) {
            $this->logIndexFailure('reindex event #' . (int) $id, $e);
        }
    }

    /**
     * Wired identically to core's own finder adapters (see plg_finder_contacts), but note:
     * publishing/unpublishing/trashing from the admin LIST view was found, in this dev
     * environment, not to reach this handler live even for core Articles - only a full
     * edit+save (-> onFinderAfterSave) or a "finder:index" rebuild picks up a state change
     * reliably. Not something to work around here since it isn't specific to this adapter.
     *
     * @noinspection PhpUnused Invoked by Joomla's event dispatcher via the string name in
     *     getSubscribedEvents(), never directly from this codebase.
     */
    public function onFinderChangeState(FinderEvent\AfterChangeStateEvent $event): void
    {
        $context = $event->getContext();

        // itemStateChange()/pluginDisable() both touch the database per pk and are
        // documented as throwing on error - same reasoning as the two handlers above.
        try {
            if ($context === 'com_dinkycal.event') {
                $this->itemStateChange($event->getPks(), $event->getValue());
            }

            // Remove everything this plugin indexed if it gets disabled itself.
            if ($context === 'com_plugins.plugin' && $event->getValue() === 0) {
                $this->pluginDisable($event->getPks());
            }
        } catch (\Exception $e) {
            $this->logIndexFailure('change state for context ' . $context, $e);
        }
    }

    private function logIndexFailure(string $action, \Exception $e): void
    {
        Log::add(
            \sprintf('DinkyCal Finder: failed to %s: %s', $action, $e->getMessage()),
            Log::WARNING,
            'com_dinkycal'
        );
    }

    /**
     * @noinspection PhpUnused Overrides Adapter's abstract method, called internally by
     *     the Adapter/Indexer machinery (e.g. reindex()), never directly from this codebase.
     */
    protected function index(Result $item)
    {
        if (ComponentHelper::isEnabled($this->extension) === false) {
            return;
        }

        // Several of the calls below (getItemMenuTitle(), $this->indexer->index()) are
        // documented as throwing \Exception on a database error. index() also runs inside
        // onBuildIndex()'s batch loop (core Adapter code, not ours) with no try/catch there
        // either, so one bad event would otherwise abort indexing of every event after it in
        // the same batch - catch here so a single failure only skips that one event.
        try {
            $item->setLanguage();

            // Create a URL as identifier to recognise items again. "route" is a raw component
            // query string, not a resolved SEF path - the search results template itself calls
            // Route::_() on it at display time (see com_finder's default_result.php), and doing
            // that here instead breaks index rebuilds run from the CLI (no active site router
            // to resolve against, so Route::_() throws and the column is left out of the INSERT).
            $item->url   = $this->getUrl($item->id, $this->extension, $this->layout);
            $item->route = 'index.php?option=com_dinkycal&view=event&id=' . (int) $item->id . ((string) $item->alias !== '' ? ':' . $item->alias : '');

            // A venue's own name supersedes the event's free-text location - the same rule
            // applied everywhere else this component renders location data.
            if (!empty($item->venue_title)) {
                $item->location = $item->venue_title;
            }

            // Get the menu title if some menu item happens to link directly at this event.
            $title = $this->getItemMenuTitle($item->url);

            if (!empty($title)) {
                $item->title = $title;
            }

            if ($item->image) {
                $item->imageUrl = $item->image;
                $item->imageAlt = $item->title;
            }

            if (!empty($item->location)) {
                $item->addInstruction(Indexer::META_CONTEXT, 'location');
            }

            // The published tags of the event: searchable text, and a "Tag" facet in the search filters.
            $tags = $this->getTagTitles((int) $item->id);

            if ($tags !== []) {
                $item->tags = implode(' ', $tags);
                $item->addInstruction(Indexer::META_CONTEXT, 'tags');
            }

            // No category-level publish gating in this component (a category is just a label
            // here, not a visibility gate - see EventsModel::getListQuery()), so translate the
            // event's own state without a category factor.
            $item->state  = $this->translateState($item->state);
            $item->access = 1;

            $item->addTaxonomy('Type', $this->type_title);

            if (!empty($item->category)) {
                $item->addTaxonomy('Category', $item->category, $item->state);
            }

            foreach ($tags as $tag) {
                $item->addTaxonomy('Tag', $tag, $item->state);
            }

            $this->indexer->index($item);
        } catch (\Exception $e) {
            $this->logIndexFailure('index event #' . (int) $item->id, $e);
        }
    }

    /** @return string[] titles of the published tags of an event */
    private function getTagTitles(int $eventId): array
    {
        $db = $this->getDatabase();

        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('t.title'))
                ->from($db->quoteName('#__dinkycal_event_tag_map', 'm'))
                ->join('INNER', $db->quoteName('#__dinkycal_tags', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.tag_id'))
                ->where($db->quoteName('m.event_id') . ' = :id')
                ->where($db->quoteName('t.published') . ' = 1')
                ->order($db->quoteName('t.title') . ' ASC')
                ->bind(':id', $eventId, \Joomla\Database\ParameterType::INTEGER)
        );

        return array_map('strval', $db->loadColumn() ?: []);
    }

    /**
     * @noinspection PhpUnused Overrides Adapter's abstract method, called internally by
     *     the Adapter/Indexer machinery, never directly from this codebase.
     */
    protected function setup()
    {
        return true;
    }

    /**
     * @noinspection PhpUnused Overrides Adapter's own getListQuery(), called internally by
     *     it (e.g. getContentCount(), getItems()), never directly from this codebase.
     */
    protected function getListQuery($query = null)
    {
        $db = $this->getDatabase();

        $query = $query instanceof QueryInterface ? $query : $db->createQuery()
            ->select('a.id, a.title, a.alias, a.description AS summary')
            ->select('a.published AS state, a.category_id, a.venue_id, a.location, a.address, a.image')
            // start_date/end_date are display-only metadata (when the event happens) -
            // deliberately NOT publish_start_date/publish_end_date, which Finder treats as a
            // search-visibility embargo. A future event must stay searchable right now (that
            // is the whole point of searching for one), so leave those two columns unmapped.
            ->select('a.date_from AS start_date, a.date_to AS end_date')
            ->select('a.created, a.created_by, a.modified, a.modified_by, a.ordering')
            ->select('c.title AS category')
            ->select('v.title AS venue_title')
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'));

        return $query;
    }

    /**
     * The base implementation joins #__categories on a.catid - neither of which exist in
     * this component's own schema (categories are #__dinkycal_categories, the FK column is
     * category_id), so itemStateChange()/pluginDisable() need this override to work at all.
     *
     * @noinspection PhpUnused Overrides Adapter's own getStateQuery(), called internally by
     *     itemStateChange()/pluginDisable(), never directly from this codebase.
     */
    protected function getStateQuery()
    {
        $query = $this->getDatabase()->createQuery();
        $query->select('a.id')
            ->select('a.' . $this->state_field . ' AS state, 1 AS cat_state')
            ->from($this->getDatabase()->quoteName($this->table, 'a'));

        return $query;
    }
}
