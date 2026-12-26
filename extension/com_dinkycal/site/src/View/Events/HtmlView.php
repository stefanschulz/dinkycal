<?php

namespace Dinkycal\Component\Dinkycal\Site\View\Events;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Model\EventsModel;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\State;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Uri\Uri;

class HtmlView extends BaseHtmlView
{
    protected array $items = [];

    protected ?Pagination $pagination = null;

    protected ?State $state = null;

    protected ?object $category = null;

    /** The tag the list is filtered by (a tag menu item, or ?tag=...), with its description. */
    protected ?object $tag = null;

    /** Whether each event shows its tags (menu item option, default on). */
    protected bool $showTags = true;

    /** The tag menu item fixes the tag, so the form offers no tag dropdown there. */
    protected bool $tagFixed = false;

    /** @var array<string, string> tags (title by alias) for the form's dropdown */
    protected array $filterTags = [];

    protected string $pageHeading = '';

    /** Menu item option "Show Page Heading" (the Page Display tab): off hides the <h1>, unset keeps it. */
    protected bool $showPageHeading = true;

    /**
     * Items grouped by the month of their start date, keyed "YYYY-MM" in list order - a single
     * group with an empty key when month grouping is switched off.
     *
     * @var array<string, array{date: string, items: object[]}>
     */
    protected array $groups = [];

    protected bool $groupByMonth = true;

    /** Whether the search form is shown (menu item option, default on). */
    protected bool $showFilter = true;

    /** Whether each event shows its picture as a thumbnail (menu item option, default off). */
    protected bool $showImage = false;

    /** Whether each event gets a "Details" link of its own (menu item option, default off). */
    protected bool $showDetails = false;

    /** Whether the page links below the list are shown (menu item option, default on). */
    protected bool $showPagination = true;

    /** The category menu item fixes the category, so the form offers no category dropdown there. */
    protected bool $categoryFixed = false;

    /** @var array<int, string> categories for the form's dropdown */
    protected array $filterCategories = [];

    /** @var array{q: string, from: string, to: string, category_id: int, tag: string} what the visitor chose */
    protected array $filterValues = ['q' => '', 'from' => '', 'to' => '', 'category_id' => 0, 'tag' => ''];

    /** @var array{min: string, max: string} range of the date pickers */
    protected array $filterBounds = ['min' => '', 'max' => ''];

    protected bool $filterActive = false;

    /** Where the form submits to. */
    protected string $filterAction = '';

    /** @var array<string, string> hidden inputs a form needs when the URL does not carry the route */
    protected array $filterHidden = [];

    public function display($tpl = null): void
    {
        /** @var EventsModel $model */
        $model = $this->getModel();

        $this->applyMenuLimit($model);

        $this->items      = (array) $model->getItems();
        $this->pagination = $model->getPagination();
        $this->state      = $model->getState();
        $this->category   = $model->getCategory();
        $this->tag        = $model->getTag();

        // getErrors() is deprecated (removed in 7.0, without replacement) but is still how
        // ListModel::getItems() itself reports a failed query in Joomla 6.1 - no alternative exists yet.
        $errors = $model->getErrors();

        if (\count($errors)) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->preparePageHeading();
        $this->prepareGroups();
        $this->prepareFilter($model);

        parent::display($tpl);
    }

    /**
     * The menu item may fix the number of events per page ("list_limit", 0 = the site's list length) and
     * may switch the page links off - then only that first page is ever shown, whatever the URL says.
     */
    private function applyMenuLimit(EventsModel $model): void
    {
        $menu = $this->getOwnMenuItem();

        // Reading the state first lets the model fill it from the request before it is overridden here.
        $model->getState();

        $perPage = $menu === null ? 0 : (int) $menu->getParams()->get('list_limit', 0);

        if ($perPage > 0) {
            $perPage = min($perPage, 100);

            $model->setState('list.limit', $perPage);

            // The model rounded the requested offset down to a multiple of the limit it knew then.
            $app = Factory::getApplication();
            $start = $app->getInput()->get('limitstart', 0, 'raw');
            $start = is_scalar($start) ? max(0, (int) $start) : 0;

            $model->setState('list.start', (int) (floor($start / $perPage) * $perPage));
        }

        $this->showPagination = $menu === null || (bool) $menu->getParams()->get('show_pagination', 1);

        if (!$this->showPagination) {
            $model->setState('list.start', 0);
        }
    }

    /**
     * Month grouping is a per-menu-item option (default on). Without an active menu item - a
     * direct link or a module link - the default applies.
     */
    protected function prepareGroups(): void
    {
        $menu = $this->getOwnMenuItem();

        $this->groupByMonth = $menu === null || (bool) $menu->getParams()->get('group_by_month', 1);
        $this->showImage    = $menu !== null && (bool) $menu->getParams()->get('show_image', 0);
        $this->showDetails  = $menu !== null && (bool) $menu->getParams()->get('show_details', 0);
        $this->showTags     = $menu === null || (bool) $menu->getParams()->get('show_tags', 1);
        $this->groups       = [];

        foreach ($this->items as $item) {
            // date_from is a plain calendar date (Y-m-d); a multi-day event belongs to the month it starts in.
            $key = $this->groupByMonth ? substr((string) $item->date_from, 0, 7) : '';

            $this->groups[$key] ??= ['date' => (string) $item->date_from, 'items' => []];
            $this->groups[$key]['items'][] = $item;
        }
    }

    /**
     * The search form: what it shows, where it submits and which parameters the pagination links
     * must carry so that page 2 still shows the filtered list.
     */
    protected function prepareFilter(EventsModel $model): void
    {
        $menu = $this->getOwnMenuItem();

        $this->showFilter    = $menu === null || (bool) $menu->getParams()->get('show_filter', 1);
        $this->categoryFixed = $this->getLayout() === 'category';
        $this->tagFixed      = $this->getLayout() === 'tag';

        $this->filterValues = [
            'q'           => (string) $this->state->get('filter.search'),
            'from'        => (string) $this->state->get('filter.range_from'),
            'to'          => (string) $this->state->get('filter.range_to'),
            'category_id' => $this->categoryFixed ? 0 : (int) $this->state->get('filter.category_id'),
            // The alias the visitor chose - what the form's dropdown and the page links carry.
            'tag'         => $this->tagFixed || $this->tag === null ? '' : (string) $this->tag->alias,
        ];

        $this->filterActive = $this->filterValues['q'] !== '' || $this->filterValues['from'] !== '' || $this->filterValues['to'] !== '' || $this->filterValues['category_id'] > 0
            || $this->filterValues['tag'] !== '' || (!$this->tagFixed && (int) $this->state->get('filter.tag_id') < 0);

        foreach ($this->filterValues as $name => $value) {
            if ($value !== '' && $value !== 0) {
                $this->pagination?->setAdditionalUrlParam($name, (string) $value);
            }
        }

        // Page length and time scope given in the address, unless the menu item says the same anyway.
        $limit = (int) $this->state->get('url.limit');

        if ($limit > 0 && (int) ($menu?->getParams()->get('list_limit', 0) ?? 0) === 0) {
            $this->pagination?->setAdditionalUrlParam('limit', (string) $limit);
        }

        $scope = (string) $this->state->get('url.time_scope');

        if ($scope !== '' && $scope !== ($menu?->query['time_scope'] ?? '')) {
            $this->pagination?->setAdditionalUrlParam('time_scope', $scope);
        }

        if (!$this->showFilter) {
            return;
        }

        if (!$this->categoryFixed) {
            $this->filterCategories = $model->getCategoryOptions();
        }

        if (!$this->tagFixed) {
            $this->filterTags = $model->getTagOptions();
        }

        $this->filterBounds = $model->getDateBounds($this->categoryFixed ? (int) $this->state->get('filter.category_id') : 0);

        $this->filterAction = Uri::getInstance()->toString(['scheme', 'host', 'port', 'path']);

        // A GET form drops the query string of its action. With search-friendly URLs the menu
        // item is in the path and nothing is lost; otherwise (or without a menu item) the route
        // has to be repeated as hidden inputs.
        try {
            $sef = (bool) Factory::getApplication()->get('sef');
        } catch (\Exception) {
            $sef = false;
        }

        if (!$sef || $menu === null) {
            $this->filterHidden = ['option' => 'com_dinkycal', 'view' => 'events'];

            if ($this->categoryFixed) {
                $this->filterHidden['layout']      = 'category';
                $this->filterHidden['category_id'] = (string) (int) $this->state->get('filter.category_id');
            }

            if ($this->tagFixed) {
                $this->filterHidden['layout'] = 'tag';
                $this->filterHidden['tag_id'] = (string) (int) $this->state->get('filter.tag_id');
            }

            if ($menu !== null) {
                $this->filterHidden['Itemid'] = (string) $menu->id;
            }

            $scope = (string) $this->state->get('url.time_scope');

            if ($scope !== '') {
                $this->filterHidden['time_scope'] = $scope;
            }
        }
    }

    /**
     * The active menu item when it is one of this component's event lists. A direct link has the
     * site's home item "active" instead - its options and its URL say nothing about this view.
     */
    private function getOwnMenuItem(): ?object
    {
        $menu = $this->getActiveMenuItem();

        if ($menu === null || ($menu->query['option'] ?? '') !== 'com_dinkycal' || ($menu->query['view'] ?? '') !== 'events') {
            return null;
        }

        return $menu;
    }

    private function getActiveMenuItem(): ?object
    {
        try {
            $app = Factory::getApplication();
        } catch (\Exception) {
            $app = null;
        }

        // getMenu() is only part of CMSWebApplicationInterface, not the broader
        // CMSApplicationInterface that getApplication() itself is typed to return.
        return $app instanceof CMSWebApplicationInterface ? $app->getMenu()->getActive() : null;
    }

    /**
     * Menu items already set the browser <title> before the view runs (from the menu item's
     * own title) - only override it when there is no event-list menu item for this page, e.g. when
     * this view is reached by a direct link or a module link (where the site's home item is merely
     * "active"). Mirrors com_contact's Featured view.
     */
    protected function preparePageHeading(): void
    {
        $menu = $this->getOwnMenuItem();

        if ($menu) {
            $params = $menu->getParams();

            // The core option has "use global" as its empty value; there is no global one for this component,
            // so only an explicit "No" hides the heading (as before the option was honoured, it was always shown).
            $this->showPageHeading = (string) $params->get('show_page_heading', '') !== '0';
            $this->pageHeading     = trim((string) $params->get('page_heading', '')) !== '' ? (string) $params->get('page_heading') : $menu->title;

            return;
        }

        $this->pageHeading = $this->category->title ?? $this->tag->title ?? Text::_('COM_DINKYCAL_EVENTS_DEFAULT_PAGE_TITLE');
        $this->getDocument()->setTitle($this->pageHeading);
    }
}
