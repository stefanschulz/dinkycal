<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Events\HtmlView;
use Joomla\CMS\Language\Text;

/** @var HtmlView $this */
?>
<div class="p-3">
    <div class="row">
        <div class="form-group col-md-12">
            <label for="batch-category-id"><?php echo Text::_('COM_DINKYCAL_FIELD_CATEGORY_LABEL'); ?></label>
            <select class="form-select" name="batch[category_id]" id="batch-category-id">
                <option value=""><?php echo Text::_('COM_DINKYCAL_BATCH_SELECT_CATEGORY'); ?></option>
                <?php foreach ($this->categories as $id => $title) : ?>
                    <option value="<?php echo (int) $id; ?>"><?php echo $this->escape($title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="row mt-3">
        <div class="form-group col-md-12">
            <label for="batch-tour"><?php echo Text::_('COM_DINKYCAL_BATCH_TOUR_LABEL'); ?></label>
            <select class="form-select" name="batch[tour]" id="batch-tour">
                <option value=""><?php echo Text::_('COM_DINKYCAL_BATCH_TOUR_NONE'); ?></option>
                <option value="group"><?php echo Text::_('COM_DINKYCAL_BATCH_TOUR_GROUP'); ?></option>
                <option value="ungroup"><?php echo Text::_('COM_DINKYCAL_BATCH_TOUR_UNGROUP'); ?></option>
            </select>
        </div>
    </div>
</div>
<div class="btn-toolbar p-3">
    <joomla-toolbar-button task="event.batch" class="ms-auto">
        <button type="button" class="btn btn-success"><?php echo Text::_('JGLOBAL_BATCH_PROCESS'); ?></button>
    </joomla-toolbar-button>
</div>
