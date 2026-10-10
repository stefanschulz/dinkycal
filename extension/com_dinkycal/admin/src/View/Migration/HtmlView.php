<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Migration;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Controller\MigrationController;
use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaPlanner;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;

/**
 * One-off "migrate from iCagenda" screen: explains what happens, offers a dry run and the real
 * import (both are tasks on MigrationController) and shows the report of the last run.
 */
class HtmlView extends BaseHtmlView
{
    public bool $available = false;

    /** @var array<string, mixed>|null */
    public ?array $report = null;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        if (!$app->getIdentity()?->authorise('core.admin', 'com_dinkycal')) {
            throw new RouteNotFoundException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->available = (new IcagendaPlanner(Factory::getContainer()->get(DatabaseInterface::class)))->isAvailable();
        $this->report    = $app instanceof CMSWebApplicationInterface ? $app->getUserState(MigrationController::STATE_KEY) : null;

        ToolbarHelper::title(Text::_('COM_DINKYCAL_MIGRATION_TITLE'), 'download');
        $this->getDocument()->getToolbar()->back('JTOOLBAR_BACK', 'index.php?option=com_dinkycal&view=events');

        parent::display($tpl);
    }
}
