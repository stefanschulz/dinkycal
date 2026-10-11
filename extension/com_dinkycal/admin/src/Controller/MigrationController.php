<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaImporter;
use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaPlanner;
use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaRedirects;
use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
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

    public const REDIRECT_STATE_KEY = 'com_dinkycal.migration.redirects';

    /** Dry run: show what an import would do, write nothing. */
    public function analyze(): void
    {
        $this->process(true);
    }

    public function run(): void
    {
        $this->process(false);
    }

    /** Dry run of the redirect step: what rows would be written. */
    public function redirectsAnalyze(): void
    {
        $this->redirects(true);
    }

    public function redirectsRun(): void
    {
        $this->redirects(false);
    }

    /**
     * Forwards the old iCagenda event URLs (menu paths from the form) to the DinkyCal pages, through the
     * redirect component. Needs the migrated events and the DinkyCal menu items, so it runs after both.
     */
    private function redirects(bool $dryRun): void
    {
        $this->checkToken();

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));

        if (!$this->app->getIdentity()?->authorise('core.admin', 'com_dinkycal')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);

        if (!(new IcagendaPlanner($db))->isAvailable()) {
            $this->setMessage(Text::_('COM_DINKYCAL_MIGRATION_NOT_AVAILABLE'), 'warning');

            return;
        }

        $redirects = new IcagendaRedirects($db);

        TransferController::openTab($this->app, 'migration');

        if ($redirects->migratedEvents() === 0) {
            $this->setMessage(Text::_('COM_DINKYCAL_REDIRECTS_NOT_MIGRATED'), 'warning');

            return;
        }

        $text       = $this->input->post->getString('redirect_prefixes', '');
        $prefixes   = IcagendaRedirects::parsePrefixes($text);
        $listItemId = $this->input->post->getInt('redirect_list_item', 0);

        if ($prefixes === []) {
            $this->setMessage(Text::_('COM_DINKYCAL_REDIRECTS_NO_PREFIX'), 'warning');

            return;
        }

        @set_time_limit(300);

        $listUrl = $listItemId > 0
            ? Route::link('site', 'index.php?option=com_dinkycal&view=events&Itemid=' . $listItemId, false, Route::TLS_IGNORE, true)
            : null;

        $plan = $redirects->plan(
            $prefixes,
            static fn (int $id, string $alias): string => Route::link('site', RouteHelper::event($id, $alias), false, Route::TLS_IGNORE, true),
            $listUrl,
            Factory::getDate()->format('Y-m-d'),
            $this->app->get('sef_rewrite') ? '' : '/index.php'
        );

        $result = $redirects->apply($plan['rows'], $dryRun);

        $examples = [];

        foreach ($plan['rows'] as $row) {
            if (\count($examples[$row['kind']] ?? []) < 2) {
                $examples[$row['kind']][] = $row;
            }
        }

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->setUserState(self::REDIRECT_STATE_KEY, [
                'dry_run'   => $dryRun,
                'prefixes'  => $text,
                'list_item' => $listItemId,
                'stats'     => $plan['stats'],
                'result'    => $result,
                'examples'  => $examples,
            ]);
        }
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
