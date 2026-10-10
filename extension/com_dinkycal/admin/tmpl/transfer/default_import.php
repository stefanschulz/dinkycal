<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

// Warns before a too large file is sent (the server would drop the whole request).
$this->getDocument()->getWebAssetManager()->registerAndUseScript('com_dinkycal.transfer', 'com_dinkycal/transfer.js', [], ['defer' => true]);
?>
<p><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_INTRO'); ?></p>
<ul>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_ADD'); ?></li>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_MATCH'); ?></li>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_IMAGES'); ?></li>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_FILTER'); ?></li>
</ul>

<h2 class="h4"><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_FILE_HEADING'); ?></h2>

<form action="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.upload'); ?>" method="post" enctype="multipart/form-data" class="mb-3">
    <label for="dinkycal-upload" class="form-label"><?php echo Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_LABEL'); ?></label>
    <div class="input-group w-auto">
        <input class="form-control" type="file" name="archive" id="dinkycal-upload" accept=".json,.zip,application/json,application/zip" required
            data-max-bytes="<?php echo (int) $this->uploadLimit; ?>"
            data-too-big="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_TOO_BIG', $this->formatSize($this->uploadLimit))); ?>">
        <button type="submit" class="btn btn-secondary"><?php echo Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_BUTTON'); ?></button>
    </div>
    <div class="form-text">
        <?php if ($this->uploadLimit > 0) : ?>
            <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_LIMIT', $this->formatSize($this->uploadLimit)); ?>
        <?php endif; ?>
        <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_HINT', '<code>' . $this->escape($this->storage->directory()) . '</code>'); ?>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<p><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_NEXT'); ?></p>
