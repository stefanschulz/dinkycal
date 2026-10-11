<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View\Transfer;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Controller\MigrationController;
use Dinkycal\Component\Dinkycal\Administrator\Controller\TransferController;
use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaPlanner;
use Dinkycal\Component\Dinkycal\Administrator\Migration\IcagendaRedirects;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\Exporter;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\TransferStorage;
use Dinkycal\Component\Dinkycal\Administrator\View\BrandTitleTrait;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Joomla\Database\DatabaseInterface;

/**
 * The "Export / Import" screen: export (this tab), and the one-off iCagenda migration while
 * iCagenda's tables still exist.
 */
class HtmlView extends BaseHtmlView
{
    use BrandTitleTrait;

    /** True while iCagenda's tables exist, i.e. the migration tab is offered. */
    public bool $available = false;

    /** @var array<string, mixed>|null Report of the last iCagenda analysis/import. */
    public ?array $report = null;

    /** @var array<string, mixed>|null Report of the last redirect analysis/run. */
    public ?array $redirectReport = null;

    /** Old URL menu paths for the redirect form, one per line. */
    public string $redirectPrefixes = '';

    /** @var array<int, string> DinkyCal list menu items to forward old list URLs to */
    public array $redirectListItems = [];

    public int $redirectListItem = 0;

    public bool $redirectPluginEnabled = true;

    public bool $redirectsReady = false;

    public TransferStorage $storage;

    public ?string $storageError = null;

    /** @var list<array{name: string, size: int, mtime: int}> */
    public array $files = [];

    /** @var array{files: array<string, array{abs: string, size: int}>, missing: list<string>, skipped: list<string>, size: int} */
    public array $images = ['files' => [], 'missing' => [], 'skipped' => [], 'size' => 0];

    public bool $zipAvailable = false;

    /** @var array<int, string> category titles keyed by id, for the calendar export's category filter */
    public array $categories = [];

    /** Tab to switch to on load ('' = stay on the remembered one). */
    public string $openTab = '';

    /** @var array{file: string, result: array<string, mixed>}|null Report of the last import analysis/run. */
    public ?array $importReport = null;

    /** Largest upload the server accepts, in bytes (0 = unknown/unlimited). */
    public int $uploadLimit = 0;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        if (!$app->getIdentity()?->authorise('core.admin', 'com_dinkycal')) {
            throw new RouteNotFoundException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $this->available    = (new IcagendaPlanner($db))->isAvailable();
        $this->report       = $app instanceof CMSWebApplicationInterface ? $app->getUserState(MigrationController::STATE_KEY) : null;
        $this->zipAvailable = class_exists(\ZipArchive::class);

        if ($this->available) {
            $redirects = new IcagendaRedirects($db);

            $this->redirectReport        = $app instanceof CMSWebApplicationInterface ? $app->getUserState(MigrationController::REDIRECT_STATE_KEY) : null;
            $this->redirectPrefixes      = $this->redirectReport['prefixes'] ?? implode("
", array_map(static fn (string $p): string => $p === '' ? '/' : $p, $redirects->detectPrefixes()));
            $this->redirectListItems     = $redirects->listMenuItems();
            $this->redirectListItem      = $this->redirectReport['list_item'] ?? (int) array_key_first($this->redirectListItems);
            $this->redirectPluginEnabled = PluginHelper::isEnabled('system', 'redirect');
            $this->redirectsReady        = $redirects->migratedEvents() > 0;
        }

        $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('id'), $db->quoteName('title')])
                ->from($db->quoteName('#__dinkycal_categories'))
                ->where($db->quoteName('published') . ' <> -2')
                ->order($db->quoteName('title') . ' ASC')
        );
        $this->categories = $db->loadAssocList('id', 'title') ?: [];
        $this->importReport = $app instanceof CMSWebApplicationInterface ? $app->getUserState(TransferController::IMPORT_STATE_KEY) : null;
        $this->uploadLimit  = TransferController::uploadLimit();

        // One-shot: the action that just ran asked for a tab, it must not stick on later visits.
        if ($app instanceof CMSWebApplicationInterface) {
            $requested = (string) $app->getUserState(TransferController::TAB_STATE_KEY, '');
            $app->setUserState(TransferController::TAB_STATE_KEY, null);

            $this->openTab = \in_array($requested, ['export', 'import', 'files', 'migration'], true) ? $requested : '';
        }
        $this->images       = (new Exporter($db, ''))->inventory();
        $this->storage      = TransferController::storage((string) $app->get('tmp_path'));

        // The folder is created on first use; listing an absent one is simply "no files yet".
        $this->files = $this->storage->files();

        if (!$this->storage->isWritable()) {
            $this->storageError = Text::sprintf('COM_DINKYCAL_TRANSFER_STORAGE_NOT_WRITABLE', $this->storage->directory());
        }

        $this->brandTitle(Text::_('COM_DINKYCAL_TRANSFER_TITLE'));
        $this->getDocument()->getToolbar()->preferences('com_dinkycal');

        parent::display($tpl);
    }

    public function formatSize(int $bytes): string
    {
        return TransferStorage::formatSize($bytes);
    }
}
