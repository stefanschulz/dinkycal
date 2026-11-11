<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\View\Events\HtmlView;
use Joomla\CMS\Language\Text;

/** @var HtmlView $this */

$values = $this->filterValues;
$bounds = ($this->filterBounds['min'] !== '' ? ' min="' . $this->escape($this->filterBounds['min']) . '"' : '')
    . ($this->filterBounds['max'] !== '' ? ' max="' . $this->escape($this->filterBounds['max']) . '"' : '');
?>
<form class="dinkycal-filter" action="<?php echo $this->escape($this->filterAction); ?>" method="get" role="search"
    aria-label="<?php echo $this->escape(Text::_('COM_DINKYCAL_FILTER_LABEL')); ?>">
    <?php foreach ($this->filterHidden as $name => $value) : ?>
        <input type="hidden" name="<?php echo $this->escape($name); ?>" value="<?php echo $this->escape($value); ?>">
    <?php endforeach; ?>

    <div class="dinkycal-filter-field">
        <label for="dinkycal-filter-q"><?php echo Text::_('COM_DINKYCAL_FILTER_SEARCH'); ?></label>
        <input type="search" id="dinkycal-filter-q" name="q" maxlength="100" class="form-control"
            value="<?php echo $this->escape($values['q']); ?>"
            placeholder="<?php echo $this->escape(Text::_('COM_DINKYCAL_FILTER_SEARCH_PLACEHOLDER')); ?>">
    </div>

    <?php if (!$this->categoryFixed && $this->filterCategories) : ?>
        <div class="dinkycal-filter-field">
            <label for="dinkycal-filter-category"><?php echo Text::_('COM_DINKYCAL_FILTER_CATEGORY'); ?></label>
            <select id="dinkycal-filter-category" name="category_id" class="form-select">
                <option value=""><?php echo Text::_('COM_DINKYCAL_FILTER_CATEGORY_ALL'); ?></option>
                <?php foreach ($this->filterCategories as $id => $title) : ?>
                    <option value="<?php echo (int) $id; ?>"<?php echo (int) $id === $values['category_id'] ? ' selected' : ''; ?>>
                        <?php echo $this->escape($title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <?php if (!$this->tagFixed && $this->filterTags) : ?>
        <div class="dinkycal-filter-field">
            <label for="dinkycal-filter-tag"><?php echo Text::_('COM_DINKYCAL_FILTER_TAG'); ?></label>
            <select id="dinkycal-filter-tag" name="tag" class="form-select">
                <option value=""><?php echo Text::_('COM_DINKYCAL_FILTER_TAG_ALL'); ?></option>
                <?php foreach ($this->filterTags as $alias => $title) : ?>
                    <option value="<?php echo $this->escape($alias); ?>"<?php echo (string) $alias === $values['tag'] ? ' selected' : ''; ?>>
                        <?php echo $this->escape($title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="dinkycal-filter-field">
        <label for="dinkycal-filter-from"><?php echo Text::_('COM_DINKYCAL_FILTER_FROM'); ?></label>
        <input type="date" id="dinkycal-filter-from" name="from" class="form-control"<?php echo $bounds; ?> value="<?php echo $this->escape($values['from']); ?>">
    </div>

    <div class="dinkycal-filter-field">
        <label for="dinkycal-filter-to"><?php echo Text::_('COM_DINKYCAL_FILTER_TO'); ?></label>
        <input type="date" id="dinkycal-filter-to" name="to" class="form-control"<?php echo $bounds; ?> value="<?php echo $this->escape($values['to']); ?>">
    </div>

    <div class="dinkycal-filter-actions">
        <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_DINKYCAL_FILTER_SUBMIT'); ?></button>
        <?php if ($this->filterActive) : ?>
            <a class="btn btn-secondary" href="<?php echo $this->escape($this->filterAction . ($this->filterHidden ? '?' . http_build_query($this->filterHidden) : '')); ?>">
                <?php echo Text::_('COM_DINKYCAL_FILTER_RESET'); ?>
            </a>
        <?php endif; ?>
    </div>
</form>
