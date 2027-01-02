<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\NoticeHelper;
use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Dinkycal\Component\Dinkycal\Site\Model\EventsModel;
use Dinkycal\Component\Dinkycal\Site\View\Events\HtmlView;
use Dinkycal\Component\Dinkycal\Site\Helper\ThumbnailHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var HtmlView $this */

$dateFormat = Text::_(ComponentHelper::getParams('com_dinkycal')->get('date_format', 'DATE_FORMAT_LC3'));
$isPast     = EventsModel::resolveTimeScope((string) $this->state->get('filter.time_scope')) === 'past';

$this->getDocument()->getWebAssetManager()->registerAndUseStyle('com_dinkycal.style', 'com_dinkycal/style.css');
?>
<div class="dinkycal-events">
    <?php if ($this->showPageHeading) : ?>
        <h1><?php echo $this->escape($this->pageHeading); ?></h1>
    <?php endif; ?>

    <?php if ($this->tag) : ?>
        <div class="dinkycal-tag-intro">
            <p class="dinkycal-tag-current"><?php echo Text::_('COM_DINKYCAL_TAG_CURRENT'); ?> <span class="dinkycal-tag"><?php echo $this->escape($this->tag->title); ?></span></p>
            <?php if (trim((string) $this->tag->description) !== '') : ?>
                <p class="dinkycal-tag-description"><?php echo nl2br($this->escape($this->tag->description)); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($this->showFilter) : ?>
        <?php // include, not loadTemplate(): the category layout reuses this file and has no filter partial of its own. ?>
        <?php include __DIR__ . '/default_filter.php'; ?>
    <?php endif; ?>

    <?php if (empty($this->items)) : ?>
        <?php if ($this->filterActive) : ?>
            <p><?php echo Text::_('COM_DINKYCAL_NO_EVENTS_MATCH'); ?></p>
        <?php else : ?>
            <p><?php echo Text::_($isPast ? 'COM_DINKYCAL_NO_PAST_EVENTS_FOUND' : 'COM_DINKYCAL_NO_EVENTS_FOUND'); ?></p>
        <?php endif; ?>
    <?php else : ?>
        <?php foreach ($this->groups as $group) : ?>
            <section class="dinkycal-month-group">
                <?php if ($this->groupByMonth) : ?>
                    <?php // The month a multi-day event starts in; $tz=false as for every calendar date here. ?>
                    <h2 class="dinkycal-month-heading"><?php echo HTMLHelper::_('date', $group['date'], Text::_('COM_DINKYCAL_MONTH_HEADING_FORMAT'), false); ?></h2>
                <?php endif; ?>
                <ul class="dinkycal-event-list">
                    <?php foreach ($group['items'] as $item) : ?>
                        <li class="dinkycal-event" data-date="<?php echo $this->escape($item->date_from); ?>">
                            <?php if ($notice = NoticeHelper::get($item)) : ?>
                                <div class="dinkycal-event-status"><span class="dinkycal-badge dinkycal-badge-<?php echo $notice['type']; ?>"><?php echo $this->escape($notice['text']); ?></span></div>
                            <?php endif; ?>
                            <?php // Day/month/year as separate elements for templates that want a date badge; hidden by default (style.css), the full date below stays the readable one. ?>
                            <div class="dinkycal-event-datebox" aria-hidden="true">
                                <span class="dinkycal-event-day"><?php echo HTMLHelper::_('date', $item->date_from, 'j', false); ?></span>
                                <span class="dinkycal-event-month"><?php echo HTMLHelper::_('date', $item->date_from, 'M', false); ?></span>
                                <span class="dinkycal-event-year"><?php echo HTMLHelper::_('date', $item->date_from, 'Y', false); ?></span>
                            </div>
                            <?php if ($this->showImage) : ?>
                                <?php $thumb = ThumbnailHelper::forImage((string) $item->image); ?>
                                <a class="<?php echo $thumb['class']; ?>" href="<?php echo Route::_(RouteHelper::event((int) $item->id, (string) $item->alias)); ?>" tabindex="-1" aria-hidden="true">
                                    <img src="<?php echo $this->escape($thumb['src']); ?>" alt="" loading="lazy">
                                </a>
                            <?php endif; ?>
                            <div class="dinkycal-event-date">
                                <?php
                                // $tz=false: date_from/date_to are calendar dates without a time component, not UTC instants.
                                // Written in one piece: template whitespace would end up as a blank before the comma.
                                echo HTMLHelper::_('date', $item->date_from, $dateFormat, false);

                                if ($item->date_to && $item->date_to !== $item->date_from) {
                                    echo ' &ndash; ' . HTMLHelper::_('date', $item->date_to, $dateFormat, false);
                                }

                                if ($item->time_from) {
                                    echo ', ' . substr($item->time_from, 0, 5) . ($item->time_to ? '-' . substr($item->time_to, 0, 5) : '');
                                }
                                ?>
                            </div>
                            <div class="dinkycal-event-title">
                                <a href="<?php echo Route::_(RouteHelper::event((int) $item->id, (string) $item->alias)); ?>">
                                    <?php echo $this->escape($item->title); ?>
                                </a>
                            </div>
                            <?php if ($item->category_title) : ?>
                                <div class="dinkycal-event-category"><?php echo $this->escape($item->category_title); ?></div>
                            <?php endif; ?>
                            <?php if ($item->location) : ?>
                                <div class="dinkycal-event-location"><?php echo $this->escape($item->location); ?></div>
                            <?php endif; ?>
                            <?php if ($this->showTags && !empty($item->tags)) : ?>
                                <ul class="dinkycal-event-tags">
                                    <?php foreach ($item->tags as $tag) : ?>
                                        <li><a class="dinkycal-tag" href="<?php echo Route::_(RouteHelper::tag($tag->alias, (string) $item->date_to)); ?>"><?php echo $this->escape($tag->title); ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <?php if ($this->showDetails) : ?>
                                <div class="dinkycal-event-more">
                                    <a class="dinkycal-event-details" href="<?php echo Route::_(RouteHelper::event((int) $item->id, (string) $item->alias)); ?>"
                                        aria-label="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_EVENT_DETAILS_OF', $item->title)); ?>"><?php echo Text::_('COM_DINKYCAL_EVENT_DETAILS'); ?></a>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>

        <?php if ($this->showPagination) : ?>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
