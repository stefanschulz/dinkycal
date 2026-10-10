<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaImporter;
use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaPlanner;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "migration.*" task, not referenced
 * directly anywhere in this codebase. Both tasks plan the iCagenda migration from scratch and
 * leave a compact report in the user state for the "migration" view to show after the redirect.
 */
class MigrationController extends BaseController
{
    public const STATE_KEY = 'com_dinkycal.migration.report';

    /** Dry run: show what an import would do, write nothing. */
    public function analyze(): void
    {
        $this->process(true);
    }

    public function run(): void
    {
        $this->process(false);
    }

    private function process(bool $dryRun): void
    {
        $this->checkToken();

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));

        if (!$this->app->getIdentity()?->authorise('core.admin', 'com_dinkycal')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $planner = new IcagendaPlanner($db);

        if (!$planner->isAvailable()) {
            $this->setMessage(Text::_('COM_DINKYCAL_MIGRATION_NOT_AVAILABLE'), 'warning');

            return;
        }

        // A big import can legitimately run longer than the default limit.
        if (!$dryRun) {
            @set_time_limit(300);
        }

        $plan   = $planner->plan();
        $result = (new IcagendaImporter($db, $this->factory))->apply($plan, $dryRun);

        $warningsByCode = [];

        foreach ($plan['warnings'] as $warning) {
            $warningsByCode[$warning['code']][] = $warning;
        }

        TransferController::openTab($this->app, 'migration');

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->setUserState(self::STATE_KEY, [
                'dry_run'  => $dryRun,
                'stats'    => $plan['stats'],
                'venues'   => \count($plan['venues']),
                'result'   => $result,
                'warnings' => $warningsByCode,
            ]);
        }
    }
}
