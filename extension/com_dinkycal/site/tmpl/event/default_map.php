<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\View\Event\HtmlView;
use Joomla\CMS\Language\Text;

/** @var HtmlView $this */

$mapId = 'dinkycal-map-' . (int) $this->item->id;

$wa = $this->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css');
$wa->registerAndUseScript('leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', [], ['defer' => true]);
$wa->registerAndUseScript(
    'com_dinkycal.event-map',
    'com_dinkycal/event-map.js',
    [],
    ['defer' => true],
    ['leaflet']
);
?>
<div
    id="<?php echo $this->escape($mapId); ?>"
    class="dinkycal-event-map"
    style="height: 300px;"
    data-address="<?php echo $this->escape($this->item->address); ?>"
    data-not-found-message="<?php echo $this->escape(Text::_('COM_DINKYCAL_MAP_ADDRESS_NOT_FOUND')); ?>"
    data-load-error-message="<?php echo $this->escape(Text::_('COM_DINKYCAL_MAP_LOAD_ERROR')); ?>"
></div>
<p class="dinkycal-map-privacy-notice small">
    <?php echo Text::_('COM_DINKYCAL_MAP_PRIVACY_NOTICE'); ?>
</p>
