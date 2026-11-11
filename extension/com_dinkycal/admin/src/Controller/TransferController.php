<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Transfer\ArchiveReader;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\Exporter;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\IcalExporter;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\Importer;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\TransferStorage;
use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

/**
 * The "transfer" tasks of the Export/Import screen: build an export (download it or keep it in the
 * server folder), download or delete a file from that folder. Like the iCagenda migration this is
 * an administrator job (core.admin): the archive export contains unpublished events as well.
 */
class TransferController extends BaseController
{
    /** User state key of the report of the last import analysis/run. */
    public const IMPORT_STATE_KEY = 'com_dinkycal.transfer.import_report';

    /** User state key: the tab the Export / Import screen should open once (see openTab()). */
    public const TAB_STATE_KEY = 'com_dinkycal.transfer.open_tab';

    /** Longest warning/error list kept in the session per code. */
    private const REPORT_LIST_LIMIT = 300;

    public static function storage(string $tmpPath): TransferStorage
    {
        return TransferStorage::fromConfig($tmpPath, (string) ComponentHelper::getParams('com_dinkycal')->get('transfer_path', ''));
    }

    public function export(): void
    {
        $this->checkToken();

        if (!$this->allowed()) {
            return;
        }

        $isIcal     = $this->input->getCmd('format', 'archive') === 'ics';
        $withImages = !$isIcal && (bool) $this->input->getInt('with_images', 0);
        $toServer   = $this->input->getCmd('delivery', 'download') === 'server';
        $storage    = self::storage((string) $this->app->get('tmp_path'));

        if ($withImages && !class_exists(\ZipArchive::class)) {
            $this->fail(Text::sprintf('COM_DINKYCAL_TRANSFER_EXPORT_FAILED', Text::_('COM_DINKYCAL_TRANSFER_ZIP_MISSING')));

            return;
        }

        // Many large images can take a while to pack.
        @set_time_limit(600);

        $path = null;

        try {
            $storage->ensure();

            $db      = Factory::getContainer()->get(DatabaseInterface::class);
            $version = $this->componentVersion($db);

            if ($isIcal) {
                $path    = $storage->newFilePath('ics');
                $summary = (new IcalExporter(
                    $db,
                    (string) $this->app->get('sitename'),
                    Uri::getInstance()->getHost(),
                    $version,
                    static fn (int $id, string $alias): string => Route::link('site', RouteHelper::event($id, $alias), false, Route::TLS_IGNORE, true)
                ))->export($path, $this->input->getCmd('ics_scope', 'upcoming') !== 'all', $this->input->getInt('ics_category', 0));
            } else {
                $path    = $storage->newFilePath($withImages ? 'zip' : 'json');
                $summary = (new Exporter($db, $version))->export($path, $withImages);
            }
        } catch (\Throwable $e) {
            if ($path !== null) {
                @unlink($path);
            }

            $this->fail(Text::sprintf('COM_DINKYCAL_TRANSFER_EXPORT_FAILED', $e->getMessage()));

            return;
        }

        if ($toServer) {
            self::openTab($this->app, 'files');
            $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));
            $this->setMessage($isIcal
                ? Text::sprintf('COM_DINKYCAL_TRANSFER_ICAL_SAVED', basename($path), TransferStorage::formatSize((int) filesize($path)), $summary['events'])
                : Text::sprintf(
                    'COM_DINKYCAL_TRANSFER_EXPORT_SAVED',
                    basename($path),
                    TransferStorage::formatSize((int) filesize($path)),
                    $summary['events'],
                    $summary['categories'],
                    $summary['venues'],
                    $summary['images'],
                    $summary['missing'],
                    $summary['tags']
                ));

            return;
        }

        $this->stream($path, basename($path), true);
    }

    /** Moves an uploaded export into the server folder, from where it is analysed and imported. */
    public function upload(): void
    {
        // A body larger than post_max_size is discarded by PHP as a whole - form fields and token
        // included - which would surface as a baffling "security token did not match". Recognise
        // that case first and say what is really wrong.
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));
            $this->setMessage(Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_TOO_BIG', TransferStorage::formatSize(self::uploadLimit())), 'error');

            return;
        }

        $this->checkToken();

        if (!$this->allowed()) {
            return;
        }

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));

        $file = $this->input->files->get('archive', [], 'array');
        $name = (string) ($file['name'] ?? '');
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $code = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            $this->setMessage(Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_TOO_BIG', TransferStorage::formatSize(self::uploadLimit())), 'error');

            return;
        }

        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            $this->setMessage(Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_FAILED'), 'error');

            return;
        }

        $head  = (string) @file_get_contents($file['tmp_name'], false, null, 0, 16);
        $isZip  = str_starts_with($head, "PK\x03\x04");
        $isJson = str_starts_with(ltrim(str_starts_with($head, "\xEF\xBB\xBF") ? substr($head, 3) : $head), '{');

        // The content has to match the claimed type: a ".zip" that is not a ZIP is refused.
        if (!\in_array($ext, TransferStorage::ARCHIVE_EXTENSIONS, true) || ($ext === 'zip' ? !$isZip : !$isJson)) {
            $this->setMessage(Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_TYPE'), 'error');

            return;
        }

        try {
            $storage = self::storage((string) $this->app->get('tmp_path'));
            $storage->ensure();
            $target = $storage->newUploadPath($name, $ext);
        } catch (\Throwable $e) {
            $this->setMessage(Text::sprintf('COM_DINKYCAL_TRANSFER_EXPORT_FAILED', $e->getMessage()), 'error');

            return;
        }

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            $this->setMessage(Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_FAILED'), 'error');

            return;
        }

        self::openTab($this->app, 'files');
        $this->setMessage(Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOADED', basename($target)));
    }

    /** Dry run: check the chosen file and report what an import would do, write nothing. */
    public function analyze(): void
    {
        $this->processImport(true);
    }

    public function import(): void
    {
        $this->processImport(false);
    }

    /** The largest upload the server accepts (smaller of upload_max_filesize and post_max_size). */
    public static function uploadLimit(): int
    {
        $limits = array_filter([self::iniBytes((string) ini_get('upload_max_filesize')), self::iniBytes((string) ini_get('post_max_size'))]);

        return $limits === [] ? 0 : min($limits);
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        $bytes = (int) $value;

        switch (strtolower(substr($value, -1))) {
            case 'g':
                $bytes *= 1024;
                // no break
            case 'm':
                $bytes *= 1024;
                // no break
            case 'k':
                $bytes *= 1024;
        }

        return $bytes;
    }

    private function processImport(bool $dryRun): void
    {
        $this->checkToken();

        if (!$this->allowed()) {
            return;
        }

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));

        $storage = self::storage((string) $this->app->get('tmp_path'));
        $name    = $this->input->getString('file', '');
        $path    = $storage->resolve($name);

        if ($path === null || !\in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), TransferStorage::ARCHIVE_EXTENSIONS, true)) {
            $this->setMessage(Text::_('COM_DINKYCAL_TRANSFER_IMPORT_NO_FILE'), 'error');

            return;
        }

        // Large archives with many images take a while to verify and copy.
        @set_time_limit(900);

        $archive = new ArchiveReader($path);

        try {
            $storage->ensure();
            $archive->open();

            $result = (new Importer(
                Factory::getContainer()->get(DatabaseInterface::class),
                $this->factory,
                $storage->directory()
            ))->apply($archive, $dryRun);
        } catch (\Throwable $e) {
            $this->setMessage(Text::sprintf('COM_DINKYCAL_TRANSFER_IMPORT_FAILED', $e->getMessage()), 'error');

            return;
        } finally {
            $archive->close();
        }

        // Keep the session small: the lists can hold hundreds of entries.
        foreach ($result['warnings'] as $code => $entries) {
            $result['warning_counts'][$code] = \count($entries);
            $result['warnings'][$code]       = \array_slice($entries, 0, self::REPORT_LIST_LIMIT);
        }

        $result['error_count'] = \count($result['errors']);
        $result['errors']      = \array_slice($result['errors'], 0, self::REPORT_LIST_LIMIT);

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->setUserState(self::IMPORT_STATE_KEY, ['file' => basename($path), 'result' => $result]);
        }

        self::openTab($this->app, 'files');
    }

    public function download(): void
    {
        $this->checkToken('get');

        if (!$this->allowed()) {
            return;
        }

        $storage = self::storage((string) $this->app->get('tmp_path'));
        $path    = $storage->resolve($this->input->getString('file', ''));

        if ($path === null) {
            $this->fail(Text::_('COM_DINKYCAL_TRANSFER_FILE_NOT_FOUND'));

            return;
        }

        $this->stream($path, basename($path), false);
    }

    public function delete(): void
    {
        $this->checkToken();

        if (!$this->allowed()) {
            return;
        }

        $storage = self::storage((string) $this->app->get('tmp_path'));

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));

        if ($storage->delete($this->input->getString('file', ''))) {
            $this->setMessage(Text::_('COM_DINKYCAL_TRANSFER_DELETED'));
        } else {
            $this->setMessage(Text::_('COM_DINKYCAL_TRANSFER_FILE_NOT_FOUND'), 'error');
        }
    }

    private function componentVersion(DatabaseInterface $db): string
    {
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('manifest_cache'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_dinkycal'))
        );

        $manifest = json_decode((string) $db->loadResult(), true);

        return \is_array($manifest) ? (string) ($manifest['version'] ?? '') : '';
    }

    /**
     * Asks the Export / Import screen to switch to a tab on its next display - used after an action
     * whose result lives in another tab than the one it was started from.
     */
    public static function openTab(object $app, string $tab): void
    {
        if ($app instanceof CMSWebApplicationInterface) {
            $app->setUserState(self::TAB_STATE_KEY, $tab);
        }
    }

    private function allowed(): bool
    {
        if ($this->app->getIdentity()?->authorise('core.admin', 'com_dinkycal')) {
            return true;
        }

        $this->fail(Text::_('JERROR_ALERTNOAUTHOR'));

        return false;
    }

    private function fail(string $message): void
    {
        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));
        $this->setMessage($message, 'error');
    }

    /** Sends a file to the browser in chunks (archives can be far bigger than the PHP memory limit). */
    private function stream(string $path, string $downloadName, bool $deleteAfter): void
    {
        if (!$this->app instanceof CMSWebApplicationInterface) {
            $this->fail(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'));

            return;
        }

        // A browser that gives up mid-download must not leave a temporary export behind.
        ignore_user_abort(true);
        @set_time_limit(0);

        $mime = [
            'zip' => 'application/zip',
            'ics' => 'text/calendar; charset=utf-8',
        ][strtolower(pathinfo($downloadName, PATHINFO_EXTENSION))] ?? 'application/json; charset=utf-8';

        $this->app->clearHeaders();
        $this->app->setHeader('Content-Type', $mime, true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="' . $downloadName . '"', true);
        $this->app->setHeader('Content-Length', (string) filesize($path), true);
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        $this->app->sendHeaders();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $handle = fopen($path, 'rb');

        if ($handle !== false) {
            while (!feof($handle)) {
                echo fread($handle, 1048576);
                flush();
            }

            fclose($handle);
        }

        if ($deleteAfter) {
            @unlink($path);
        }

        $this->app->close();
    }
}
