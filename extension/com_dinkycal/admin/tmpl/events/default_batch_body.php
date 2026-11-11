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
                <?php if ($this->tours) : ?>
                    <optgroup label="<?php echo $this->escape(Text::_('COM_DINKYCAL_BATCH_TOUR_JOIN_GROUP')); ?>">
                        <?php foreach ($this->tours as $key => $label) : ?>
                            <option value="<?php echo $this->escape($key); ?>"><?php echo $this->escape($label); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endif; ?>
            </select>
        </div>
    </div>
    <div class="row mt-3">
        <div class="form-group col-md-6">
            <label for="batch-tags-add"><?php echo Text::_('COM_DINKYCAL_BATCH_TAGS_ADD_LABEL'); ?></label>
            <select class="form-select" name="batch[tags_add][]" id="batch-tags-add" multiple size="5">
                <?php foreach ($this->tags as $id => $title) : ?>
                    <option value="<?php echo (int) $id; ?>"><?php echo $this->escape($title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group col-md-6">
            <label for="batch-tags-remove"><?php echo Text::_('COM_DINKYCAL_BATCH_TAGS_REMOVE_LABEL'); ?></label>
            <select class="form-select" name="batch[tags_remove][]" id="batch-tags-remove" multiple size="5">
                <?php foreach ($this->removableTags as $id => $title) : ?>
                    <option value="<?php echo (int) $id; ?>"><?php echo $this->escape($title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-text"><?php echo Text::_('COM_DINKYCAL_BATCH_TAGS_HELP'); ?></div>
    </div>
    <div class="row mt-3">
        <div class="form-group col-md-12">
            <label for="batch-venue-search"><?php echo Text::_('COM_DINKYCAL_BATCH_VENUE_LABEL'); ?></label>
            <input type="search" class="form-control mb-1" id="batch-venue-search" autocomplete="off"
                placeholder="<?php echo $this->escape(Text::_('COM_DINKYCAL_BATCH_VENUE_SEARCH')); ?>">
            <select class="form-select" name="batch[venue_id]" id="batch-venue-id" size="7">
                <option value="" selected><?php echo Text::_('COM_DINKYCAL_BATCH_VENUE_NONE'); ?></option>
                <option value="remove"><?php echo Text::_('COM_DINKYCAL_BATCH_VENUE_REMOVE'); ?></option>
                <?php foreach ($this->venues as $id => $label) : ?>
                    <option value="<?php echo (int) $id; ?>"><?php echo $this->escape($label); ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-text"><?php echo Text::_('COM_DINKYCAL_BATCH_VENUE_HELP'); ?></div>
        </div>
    </div>
</div>
<div class="btn-toolbar p-3">
    <joomla-toolbar-button task="event.batch" class="ms-auto">
        <button type="button" class="btn btn-success"><?php echo Text::_('JGLOBAL_BATCH_PROCESS'); ?></button>
    </joomla-toolbar-button>
</div>
