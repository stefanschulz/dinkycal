<?php

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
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
        <li class="dinkycal-event<?php echo $item->cancelled ? ' dinkycal-event-cancelled' : ''; ?>" data-date="<?php echo htmlspecialchars($item->date_from, ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($item->cancelled) : ?>
                <div class="dinkycal-event-status"><span class="dinkycal-badge dinkycal-badge-cancelled"><?php echo $item->cancelled_label !== '' ? htmlspecialchars($item->cancelled_label, ENT_QUOTES, 'UTF-8') : Text::_('COM_DINKYCAL_EVENT_CANCELLED'); ?></span></div>
            <?php endif; ?>
            <?php if ($showDate) : ?>
                <div class="dinkycal-event-date">
                    <?php // $tz=false: date_from/date_to are calendar dates without a time component, not UTC instants. ?>
                    <?php echo HTMLHelper::_('date', $item->date_from, $dateFormat, false); ?>
                    <?php if ($item->date_to && $item->date_to !== $item->date_from) : ?>
                        &ndash; <?php echo HTMLHelper::_('date', $item->date_to, $dateFormat, false); ?>
                    <?php endif; ?>
                    <?php if ($item->time_from) : ?>
                        , <?php echo substr($item->time_from, 0, 5); ?><?php echo $item->time_to ? '-' . substr($item->time_to, 0, 5) : ''; ?>
                    <?php endif; ?>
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
        </li>
    <?php endforeach; ?>
</ul>
