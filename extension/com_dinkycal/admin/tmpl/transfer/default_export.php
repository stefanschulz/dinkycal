<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

$imageCount   = \count($this->images['files']);
$missingCount = \count($this->images['missing']);
$skippedCount = \count($this->images['skipped']);
$referenced   = $imageCount + $missingCount;
?>
<p><?php echo Text::_('COM_DINKYCAL_TRANSFER_EXPORT_INTRO'); ?></p>

<form action="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.export'); ?>" method="post" class="mb-4">
    <fieldset class="mb-3">
        <legend class="h6"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FORMAT'); ?></legend>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="format" id="dinkycal-format-archive" value="archive" checked>
            <label class="form-check-label" for="dinkycal-format-archive"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FORMAT_ARCHIVE'); ?></label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="format" id="dinkycal-format-ics" value="ics">
            <label class="form-check-label" for="dinkycal-format-ics"><?php echo Text::_('COM_DINKYCAL_TRANSFER_FORMAT_ICS'); ?></label>
        </div>
    </fieldset>

    <div data-format-panel="archive">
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
    </div>

    <div class="mb-3" data-format-panel="ics" hidden>
        <p class="small text-muted"><?php echo Text::_('COM_DINKYCAL_TRANSFER_ICS_INTRO'); ?></p>

        <fieldset class="mb-2">
            <legend class="h6"><?php echo Text::_('COM_DINKYCAL_TRANSFER_ICS_SCOPE'); ?></legend>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="ics_scope" id="dinkycal-ics-upcoming" value="upcoming" checked>
                <label class="form-check-label" for="dinkycal-ics-upcoming"><?php echo Text::_('COM_DINKYCAL_TRANSFER_ICS_SCOPE_UPCOMING'); ?></label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="ics_scope" id="dinkycal-ics-all" value="all">
                <label class="form-check-label" for="dinkycal-ics-all"><?php echo Text::_('COM_DINKYCAL_TRANSFER_ICS_SCOPE_ALL'); ?></label>
            </div>
        </fieldset>

        <label for="dinkycal-ics-category" class="form-label"><?php echo Text::_('COM_DINKYCAL_TRANSFER_ICS_CATEGORY'); ?></label>
        <select name="ics_category" id="dinkycal-ics-category" class="form-select w-auto">
            <option value="0"><?php echo Text::_('COM_DINKYCAL_TRANSFER_ICS_CATEGORY_ALL'); ?></option>
            <?php foreach ($this->categories as $categoryId => $categoryTitle) : ?>
                <option value="<?php echo (int) $categoryId; ?>"><?php echo $this->escape($categoryTitle); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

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
