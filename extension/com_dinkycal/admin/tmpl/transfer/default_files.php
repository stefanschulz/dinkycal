<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/** @var HtmlView $this */

$token      = Session::getFormToken();
$activeFile = $this->importReport['file'] ?? '';
?>
<p class="small text-muted">
    <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_STORAGE', '<code>' . $this->escape($this->storage->directory()) . '</code>'); ?>
    <?php echo Text::_('COM_DINKYCAL_TRANSFER_STORAGE_DESC'); ?>
</p>

<?php if ($this->storageError !== null) : ?>
    <div class="alert alert-warning"><?php echo $this->escape($this->storageError); ?></div>
<?php endif; ?>

<?php if (empty($this->files)) : ?>
    <div class="alert alert-info">
        <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
        <?php echo Text::_('COM_DINKYCAL_TRANSFER_FILES_NONE'); ?>
    </div>
<?php else : ?>
    <form action="<?php echo Route::_('index.php?option=com_dinkycal&view=transfer'); ?>" method="post" name="dinkycalFilesForm" id="dinkycal-files-form">
        <table class="table" id="dinkycalFileList">
            <caption class="visually-hidden"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILES_CAPTION'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_NAME'); ?></th>
                    <th scope="col" class="w-10 d-none d-md-table-cell"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_TYPE'); ?></th>
                    <th scope="col" class="w-10 text-end"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_SIZE'); ?></th>
                    <th scope="col" class="w-15 d-none d-md-table-cell"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_DATE'); ?></th>
                    <th scope="col" class="w-1 text-nowrap"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_ACTIONS'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->files as $i => $file) : ?>
                    <?php
                    $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $canImport = $ext !== 'ics';
                    $name      = $this->escape($file['name']);
                    ?>
                    <tr class="row<?php echo $i % 2; ?><?php echo $file['name'] === $activeFile ? ' table-active' : ''; ?>">
                        <th scope="row"><?php echo $name; ?></th>
                        <td class="small d-none d-md-table-cell"><?php echo Text::_('COM_DINKYCAL_TRANSFER_TYPE_' . strtoupper($ext)); ?></td>
                        <td class="small text-end"><?php echo $this->formatSize($file['size']); ?></td>
                        <td class="small d-none d-md-table-cell"><?php echo HTMLHelper::_('date', $file['mtime'], Text::_('DATE_FORMAT_LC5')); ?></td>
                        <td class="text-nowrap">
                            <?php if ($canImport) : ?>
                                <button type="submit" name="file" value="<?php echo $name; ?>" class="btn btn-sm btn-secondary"
                                    title="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TRANSFER_ROW_ANALYZE_TITLE', $file['name'])); ?>"
                                    formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.analyze'); ?>">
                                    <span class="icon-search" aria-hidden="true"></span> <?php echo Text::_('COM_DINKYCAL_TRANSFER_ROW_ANALYZE'); ?>
                                </button>
                                <button type="submit" name="file" value="<?php echo $name; ?>" class="btn btn-sm btn-primary"
                                    title="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TRANSFER_ROW_IMPORT_TITLE', $file['name'])); ?>"
                                    onclick="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_DINKYCAL_TRANSFER_IMPORT_CONFIRM'))); ?>);"
                                    formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.import'); ?>">
                                    <span class="icon-upload" aria-hidden="true"></span> <?php echo Text::_('COM_DINKYCAL_TRANSFER_ROW_IMPORT'); ?>
                                </button>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-outline-secondary"
                                title="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TRANSFER_ROW_DOWNLOAD_TITLE', $file['name'])); ?>"
                                href="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.download&file=' . rawurlencode($file['name']) . '&' . $token . '=1'); ?>">
                                <span class="icon-download" aria-hidden="true"></span> <?php echo Text::_('COM_DINKYCAL_TRANSFER_DOWNLOAD'); ?>
                            </a>
                            <button type="submit" name="file" value="<?php echo $name; ?>" class="btn btn-sm btn-outline-danger"
                                title="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TRANSFER_ROW_DELETE_TITLE', $file['name'])); ?>"
                                onclick="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_DINKYCAL_TRANSFER_DELETE_CONFIRM'))); ?>);"
                                formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.delete'); ?>">
                                <span class="icon-trash" aria-hidden="true"></span> <?php echo Text::_('COM_DINKYCAL_TRANSFER_DELETE'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
<?php endif; ?>

<?php echo $this->loadTemplate('report'); ?>
