<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/** @var HtmlView $this */

$imageCount   = \count($this->images['files']);
$missingCount = \count($this->images['missing']);
$skippedCount = \count($this->images['skipped']);
$referenced   = $imageCount + $missingCount;
$token        = Session::getFormToken();
?>
<p><?php echo Text::_('COM_DINKYCAL_TRANSFER_EXPORT_INTRO'); ?></p>

<form action="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.export'); ?>" method="post" class="mb-4">
    <div class="form-check mb-1">
        <input class="form-check-input" type="checkbox" name="with_images" id="dinkycal-with-images" value="1"
            <?php echo $this->zipAvailable && $imageCount > 0 ? '' : 'disabled'; ?>>
        <label class="form-check-label" for="dinkycal-with-images"><?php echo Text::_('COM_DINKYCAL_TRANSFER_WITH_IMAGES'); ?></label>
    </div>
    <p class="small text-muted ms-4">
        <?php if (!$this->zipAvailable) : ?>
            <?php echo Text::_('COM_DINKYCAL_TRANSFER_ZIP_MISSING'); ?>
        <?php elseif ($referenced === 0) : ?>
            <?php echo Text::_('COM_DINKYCAL_TRANSFER_IMAGES_NO_EVENT'); ?>
        <?php elseif ($imageCount === 0) : ?>
            <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_IMAGES_NONE_FOUND', $referenced); ?>
        <?php else : ?>
            <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_IMAGES_INFO', $referenced, $imageCount, $this->formatSize($this->images['size'])); ?>
            <?php if ($missingCount > 0) : ?>
                <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_IMAGES_MISSING', $missingCount); ?>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($skippedCount > 0) : ?>
            <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_IMAGES_SKIPPED', $skippedCount); ?>
        <?php endif; ?>
    </p>

    <fieldset class="mb-3">
        <legend class="h6"><?php echo Text::_('COM_DINKYCAL_TRANSFER_DELIVERY'); ?></legend>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="delivery" id="dinkycal-delivery-download" value="download" checked>
            <label class="form-check-label" for="dinkycal-delivery-download"><?php echo Text::_('COM_DINKYCAL_TRANSFER_DELIVERY_DOWNLOAD'); ?></label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="delivery" id="dinkycal-delivery-server" value="server"
                <?php echo $this->storageError === null ? '' : 'disabled'; ?>>
            <label class="form-check-label" for="dinkycal-delivery-server"><?php echo Text::_('COM_DINKYCAL_TRANSFER_DELIVERY_SERVER'); ?></label>
        </div>
    </fieldset>

    <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_DINKYCAL_TRANSFER_EXPORT_BUTTON'); ?></button>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<h2 class="h4"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILES_HEADING'); ?></h2>
<p class="small text-muted">
    <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_STORAGE', '<code>' . $this->escape($this->storage->directory()) . '</code>'); ?>
    <?php echo Text::_('COM_DINKYCAL_TRANSFER_STORAGE_DESC'); ?>
</p>

<?php if ($this->storageError !== null) : ?>
    <div class="alert alert-warning"><?php echo $this->escape($this->storageError); ?></div>
<?php endif; ?>

<?php if (empty($this->files)) : ?>
    <p><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILES_NONE'); ?></p>
<?php else : ?>
    <table class="table table-sm w-auto">
        <thead>
            <tr>
                <th scope="col"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_NAME'); ?></th>
                <th scope="col" class="text-end"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_SIZE'); ?></th>
                <th scope="col"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_DATE'); ?></th>
                <th scope="col"><span class="visually-hidden"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FILE_ACTIONS'); ?></span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->files as $file) : ?>
                <tr>
                    <th scope="row" class="fw-normal"><?php echo $this->escape($file['name']); ?></th>
                    <td class="text-end"><?php echo $this->formatSize($file['size']); ?></td>
                    <td><?php echo HTMLHelper::_('date', $file['mtime'], Text::_('DATE_FORMAT_LC5')); ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-secondary"
                            href="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.download&file=' . rawurlencode($file['name']) . '&' . $token . '=1'); ?>">
                            <?php echo Text::_('COM_DINKYCAL_TRANSFER_DOWNLOAD'); ?>
                        </a>
                        <form action="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.delete'); ?>" method="post" class="d-inline">
                            <input type="hidden" name="file" value="<?php echo $this->escape($file['name']); ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_DINKYCAL_TRANSFER_DELETE_CONFIRM'))); ?>);">
                                <?php echo Text::_('COM_DINKYCAL_TRANSFER_DELETE'); ?>
                            </button>
                            <?php echo HTMLHelper::_('form.token'); ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
