<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\NoticeHelper;
use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Dinkycal\Component\Dinkycal\Site\View\Event\HtmlView;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var HtmlView $this */

$item       = $this->item;
$dateFormat = Text::_(ComponentHelper::getParams('com_dinkycal')->get('date_format', 'DATE_FORMAT_LC3'));

$this->getDocument()->getWebAssetManager()->registerAndUseStyle('com_dinkycal.style', 'com_dinkycal/style.css');
?>
<div class="dinkycal-event">
    <h1><?php echo $this->escape($item->title); ?></h1>

    <?php if ($notice = NoticeHelper::get($item)) : ?>
        <div class="dinkycal-event-status"><span class="dinkycal-badge dinkycal-badge-<?php echo $notice['type']; ?>"><?php echo $this->escape($notice['text']); ?></span></div>
    <?php endif; ?>

    <?php if ($item->image) : ?>
        <p class="dinkycal-event-image">
            <img src="<?php echo $this->escape(Uri::root() . $item->image); ?>" alt="<?php echo $this->escape($item->title); ?>">
        </p>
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

    <?php if ($item->category_title) : ?>
        <div class="dinkycal-event-category"><?php echo $this->escape($item->category_title); ?></div>
    <?php endif; ?>

    <?php if (!empty($item->tags)) : ?>
        <ul class="dinkycal-event-tags" aria-label="<?php echo $this->escape(Text::_('COM_DINKYCAL_EVENT_TAGS')); ?>">
            <?php foreach ($item->tags as $tag) : ?>
                <li><a class="dinkycal-tag" href="<?php echo Route::_(RouteHelper::tag($tag->alias, (string) $item->date_to)); ?>"><?php echo $this->escape($tag->title); ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($item->location) : ?>
        <div class="dinkycal-event-location"><?php echo $this->escape($item->location); ?></div>
    <?php endif; ?>

    <?php if ($item->description) : ?>
        <div class="dinkycal-event-description"><?php echo $item->description; ?></div>
    <?php endif; ?>

    <?php // Belt and braces on top of the form's own url filter: only ever emit a plain http(s) link. ?>
    <?php if ($item->link && preg_match('#^https?://#i', $item->link)) : ?>
        <p class="dinkycal-event-link">
            <a href="<?php echo $this->escape($item->link); ?>" target="_blank" rel="noopener noreferrer">
                <?php echo Text::_('COM_DINKYCAL_EVENT_LINK'); ?>
            </a>
        </p>
    <?php endif; ?>

    <?php if ($this->tourDates) : ?>
        <section class="dinkycal-tour">
            <h2 class="dinkycal-tour-heading"><?php echo Text::_('COM_DINKYCAL_TOUR_HEADING'); ?></h2>
            <ul class="dinkycal-tour-list">
                <?php foreach ($this->tourDates as $date) : ?>
                    <?php $dateNotice = NoticeHelper::get($date); ?>
                    <li class="dinkycal-tour-date<?php echo $date->is_past ? ' dinkycal-tour-past' : ''; ?>">
                        <a href="<?php echo Route::_(RouteHelper::event((int) $date->id, (string) $date->alias)); ?>">
                            <?php // $tz=false: date_from/date_to are calendar dates without a time component, not UTC instants. ?>
                            <?php echo HTMLHelper::_('date', $date->date_from, $dateFormat, false); ?>
                            <?php if ($date->date_to && $date->date_to !== $date->date_from) : ?>
                                &ndash; <?php echo HTMLHelper::_('date', $date->date_to, $dateFormat, false); ?>
                            <?php endif; ?>
                        </a>
                        <?php if ($date->time_from) : ?>
                            <span class="dinkycal-tour-time"><?php echo substr($date->time_from, 0, 5); ?></span>
                        <?php endif; ?>
                        <?php if ($date->location) : ?>
                            <span class="dinkycal-tour-place"><?php echo $this->escape($date->location); ?></span>
                        <?php endif; ?>
                        <?php if ($date->title !== $item->title) : ?>
                            <span class="dinkycal-tour-title"><?php echo $this->escape($date->title); ?></span>
                        <?php endif; ?>
                        <?php if ($dateNotice) : ?>
                            <span class="dinkycal-badge dinkycal-badge-<?php echo $dateNotice['type']; ?>"><?php echo $this->escape($dateNotice['text']); ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($item->address || $item->lat !== null || $item->map_image) : ?>
        <?php echo $this->loadTemplate('map'); ?>
    <?php endif; ?>
</div>
