<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\Helper\NoticeHelper;
use Dinkycal\Component\Dinkycal\Site\Helper\RouteHelper;
use Dinkycal\Component\Dinkycal\Site\Helper\ThumbnailHelper;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/**
 * @var \stdClass                       $module
 * @var Registry                        $params
 * @var array                           $items
 * @var \Joomla\CMS\Application\CMSApplicationInterface $app
 */

if (!$items) {
    return;
}

$moduleClassSfx = htmlspecialchars($params->get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');
$showDate       = (bool) $params->get('show_date', 1);
$showCategory   = (bool) $params->get('show_category', 1);
$showLocation   = (bool) $params->get('show_location', 1);
$showTags       = (bool) $params->get('show_tags', 1);
$showImage      = (bool) $params->get('show_image', 0);
$showDetails    = (bool) $params->get('show_details', 0);
$dateFormat     = Text::_(ComponentHelper::getParams('com_dinkycal')->get('date_format', 'DATE_FORMAT_LC3'));

// getDocument() is only on the narrower CMSWebApplicationInterface, not the broad
// CMSApplicationInterface $app is typed as - guard rather than assume, same discipline as
// elsewhere in this codebase (see feedback_factory_getapplication_pattern memory).
if ($app instanceof CMSWebApplicationInterface) {
    $app->getDocument()->getWebAssetManager()->registerAndUseStyle('com_dinkycal.style', 'com_dinkycal/style.css');
}
?>
<ul class="dinkycal-module<?php echo $moduleClassSfx; ?>">
    <?php foreach ($items as $item) : ?>
        <li class="dinkycal-event" data-date="<?php echo htmlspecialchars($item->date_from, ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($notice = NoticeHelper::get($item)) : ?>
                <div class="dinkycal-event-status"><span class="dinkycal-badge dinkycal-badge-<?php echo $notice['type']; ?>"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></span></div>
            <?php endif; ?>
            <?php if ($showDate) : ?>
                <?php // Day/month/year as separate elements for templates that want a date badge; hidden by default (style.css). ?>
                <div class="dinkycal-event-datebox" aria-hidden="true">
                    <span class="dinkycal-event-day"><?php echo HTMLHelper::_('date', $item->date_from, 'j', false); ?></span>
                    <span class="dinkycal-event-month"><?php echo HTMLHelper::_('date', $item->date_from, 'M', false); ?></span>
                    <span class="dinkycal-event-year"><?php echo HTMLHelper::_('date', $item->date_from, 'Y', false); ?></span>
                </div>
            <?php endif; ?>
            <?php if ($showImage) : ?>
                <?php $thumb = ThumbnailHelper::forImage((string) $item->image); ?>
                <a class="<?php echo $thumb['class']; ?>" href="<?php echo $item->link; ?>" tabindex="-1" aria-hidden="true">
                    <img src="<?php echo htmlspecialchars($thumb['src'], ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy">
                </a>
            <?php endif; ?>
            <?php if ($showDate) : ?>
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
            <?php endif; ?>
            <div class="dinkycal-event-title">
                <a href="<?php echo $item->link; ?>"><?php echo htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8'); ?></a>
            </div>
            <?php if ($showCategory && $item->category_title) : ?>
                <div class="dinkycal-event-category"><?php echo htmlspecialchars($item->category_title, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($showLocation && $item->location) : ?>
                <div class="dinkycal-event-location"><?php echo htmlspecialchars($item->location, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($showTags && !empty($item->tags)) : ?>
                <ul class="dinkycal-event-tags">
                    <?php foreach ($item->tags as $tag) : ?>
                        <li><a class="dinkycal-tag" href="<?php echo Route::_(RouteHelper::tag($tag->alias, (string) $item->date_to)); ?>"><?php echo htmlspecialchars($tag->title, ENT_QUOTES, 'UTF-8'); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($showDetails) : ?>
                <div class="dinkycal-event-more">
                    <a class="dinkycal-event-details" href="<?php echo $item->link; ?>"
                        aria-label="<?php echo htmlspecialchars(Text::sprintf('COM_DINKYCAL_EVENT_DETAILS_OF', $item->title), ENT_QUOTES, 'UTF-8'); ?>"><?php echo Text::_('COM_DINKYCAL_EVENT_DETAILS'); ?></a>
                </div>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
