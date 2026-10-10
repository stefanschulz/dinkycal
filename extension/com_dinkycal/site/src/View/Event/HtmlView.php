<?php

namespace Dinkycal\Component\Dinkycal\Site\View\Event;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Model\EventModel;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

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

        parent::display($tpl);
    }
}
