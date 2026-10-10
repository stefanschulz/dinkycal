<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var HtmlView $this */

$this->getDocument()->getWebAssetManager()->registerAndUseScript('com_dinkycal.transfer', 'com_dinkycal/transfer.js', [], ['defer' => true]);
?>
<?php if ($this->openTab !== '') : ?>
    <span id="dinkycal-open-tab" data-tab="<?php echo $this->escape($this->openTab); ?>" hidden></span>
<?php endif; ?>
<div class="main-card">
    <?php echo HTMLHelper::_('uitab.startTabSet', 'dinkycalTransfer', ['active' => 'export', 'recall' => true, 'breakpoint' => 768]); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'dinkycalTransfer', 'export', Text::_('COM_DINKYCAL_TRANSFER_TAB_EXPORT')); ?>
    <div class="p-3">
        <?php echo $this->loadTemplate('export'); ?>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'dinkycalTransfer', 'import', Text::_('COM_DINKYCAL_TRANSFER_TAB_IMPORT')); ?>
    <div class="p-3">
        <?php echo $this->loadTemplate('import'); ?>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'dinkycalTransfer', 'files', Text::_('COM_DINKYCAL_TRANSFER_TAB_FILES')); ?>
    <div class="p-3">
        <?php echo $this->loadTemplate('files'); ?>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php if ($this->available) : ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'dinkycalTransfer', 'migration', Text::_('COM_DINKYCAL_TRANSFER_TAB_MIGRATION')); ?>
        <div class="p-3">
            <?php echo $this->loadTemplate('migration'); ?>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
    <?php endif; ?>

    <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
</div>
