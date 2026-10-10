<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Transfer\Exporter;
use Dinkycal\Component\Dinkycal\Administrator\Transfer\TransferStorage;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

/**
 * The "transfer" tasks of the Export/Import screen: build an export (download it or keep it in the
 * server folder), download or delete a file from that folder. Like the iCagenda migration this is
 * an administrator job (core.admin): the export contains unpublished events as well.
 */
class TransferController extends BaseController
{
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

        $withImages = (bool) $this->input->getInt('with_images', 0);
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

            $db       = Factory::getContainer()->get(DatabaseInterface::class);
            $path     = $storage->newFilePath($withImages ? 'zip' : 'json');
            $summary  = (new Exporter($db, $this->componentVersion($db)))->export($path, $withImages);
        } catch (\Throwable $e) {
            if ($path !== null) {
                @unlink($path);
            }

            $this->fail(Text::sprintf('COM_DINKYCAL_TRANSFER_EXPORT_FAILED', $e->getMessage()));

            return;
        }

        if ($toServer) {
            $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=transfer', false));
            $this->setMessage(Text::sprintf(
                'COM_DINKYCAL_TRANSFER_EXPORT_SAVED',
                basename($path),
                TransferStorage::formatSize((int) filesize($path)),
                $summary['events'],
                $summary['categories'],
                $summary['venues'],
                $summary['images'],
                $summary['missing']
            ));

            return;
        }

        $this->stream($path, basename($path), true);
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

        $isZip = strtolower(pathinfo($downloadName, PATHINFO_EXTENSION)) === 'zip';

        $this->app->clearHeaders();
        $this->app->setHeader('Content-Type', $isZip ? 'application/zip' : 'application/json; charset=utf-8', true);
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
