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

class HtmlView extends BaseHtmlView
{
    protected array $items = [];

    protected ?Pagination $pagination = null;

    protected ?State $state = null;

    protected ?object $category = null;

    protected string $pageHeading = '';

    /**
     * Items grouped by the month of their start date, keyed "YYYY-MM" in list order - a single
     * group with an empty key when month grouping is switched off.
     *
     * @var array<string, array{date: string, items: object[]}>
     */
    protected array $groups = [];

    protected bool $groupByMonth = true;

    public function display($tpl = null): void
    {
        /** @var EventsModel $model */
        $model = $this->getModel();

        $this->items      = (array) $model->getItems();
        $this->pagination = $model->getPagination();
        $this->state      = $model->getState();
        $this->category   = $model->getCategory();

        // getErrors() is deprecated (removed in 7.0, without replacement) but is still how
        // ListModel::getItems() itself reports a failed query in Joomla 6.1 - no alternative exists yet.
        $errors = $model->getErrors();

        if (\count($errors)) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->preparePageHeading();
        $this->prepareGroups();

        parent::display($tpl);
    }

    /**
     * Month grouping is a per-menu-item option (default on). Without an active menu item - a
     * direct link or a module link - the default applies.
     */
    protected function prepareGroups(): void
    {
        $menu = $this->getActiveMenuItem();

        $this->groupByMonth = $menu === null || (bool) $menu->getParams()->get('group_by_month', 1);
        $this->groups       = [];

        foreach ($this->items as $item) {
            // date_from is a plain calendar date (Y-m-d); a multi-day event belongs to the month it starts in.
            $key = $this->groupByMonth ? substr((string) $item->date_from, 0, 7) : '';

            $this->groups[$key] ??= ['date' => (string) $item->date_from, 'items' => []];
            $this->groups[$key]['items'][] = $item;
        }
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
     * own title) - only override it when there is no active menu item, e.g. when this view is
     * reached without one (a direct link, a module link). Mirrors com_contact's Featured view.
     */
    protected function preparePageHeading(): void
    {
        $menu = $this->getActiveMenuItem();

        if ($menu) {
            $this->pageHeading = $menu->title;

            return;
        }

        $this->pageHeading = $this->category->title ?? Text::_('COM_DINKYCAL_EVENTS_DEFAULT_PAGE_TITLE');
        $this->getDocument()->setTitle($this->pageHeading);
    }
}
