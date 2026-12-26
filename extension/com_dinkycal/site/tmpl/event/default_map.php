<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\View\Event\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var HtmlView $this */

// Nothing is loaded from third parties: the picture is a file of this site (taken in the venue form), and
// OpenStreetMap is only asked once the visitor follows the link.
$item = $this->item;

if ($item->lat !== null && $item->lon !== null) {
    $zoom = (int) ($item->map_zoom ?: 16);
    $url  = 'https://www.openstreetmap.org/?mlat=' . $item->lat . '&mlon=' . $item->lon . '#map=' . $zoom . '/' . $item->lat . '/' . $item->lon;
} else {
    $url = 'https://www.openstreetmap.org/search?query=' . rawurlencode((string) $item->address);
}

$picture = (string) ($item->map_image ?? '');
$picture = $picture !== '' && is_file(JPATH_ROOT . '/' . $picture) ? Uri::root(true) . '/' . $picture : '';
?>
<div class="dinkycal-location-map">
    <?php if ($picture !== '') : ?>
        <a href="<?php echo $this->escape($url); ?>" target="_blank" rel="noopener noreferrer">
            <img src="<?php echo $this->escape($picture); ?>" alt="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_MAP_PICTURE_ALT', $item->location ?: $item->address)); ?>" loading="lazy">
        </a>
        <p class="dinkycal-map-credit small">
            <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">&copy; OpenStreetMap</a>
        </p>
    <?php endif; ?>
    <p class="dinkycal-map-link">
        <a href="<?php echo $this->escape($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo Text::_('COM_DINKYCAL_MAP_OPEN'); ?></a>
    </p>
    <p class="dinkycal-map-privacy-notice small"><?php echo Text::_('COM_DINKYCAL_MAP_PRIVACY_NOTICE'); ?></p>
</div>
