<?php

namespace Dinkycal\Component\Dinkycal\Site\View\Event;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Dinkycal\Component\Dinkycal\Site\Model\EventModel;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;

class HtmlView extends BaseHtmlView
{
    protected ?object $item = null;

    /** @var object[] the other published dates of the event's tour */
    protected array $tourDates = [];

    public function display($tpl = null): void
    {
        /** @var EventModel $model */
        $model = $this->getModel();

        // getItem() throws a 404 Exception when the id is missing/unpublished - nothing to
        // check here, Joomla's default exception handler renders the error page for it.
        $this->item      = $model->getItem();
        $this->tourDates = $model->getTourDates($this->item);

        $this->getDocument()->setTitle($this->item->title);

        // The same event answers under its pretty URL, with any alias after the id and on the plain
        // `index.php?option=...&id=` address: tell search engines which one is the address.
        $this->getDocument()->addHeadLink(
            Route::_(RouteHelper::event((int) $this->item->id, (string) $this->item->alias), false, Route::TLS_IGNORE, true),
            'canonical'
        );

        parent::display($tpl);
    }
}
