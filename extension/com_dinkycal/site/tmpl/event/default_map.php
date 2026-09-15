<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Site\View\Event\HtmlView;
use Joomla\CMS\Language\Text;

/** @var HtmlView $this */

$mapId = 'dinkycal-map-' . (int) $this->item->id;

$doc = $this->getDocument();
$doc->addStyleSheet('https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css');
$doc->addScript('https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', [], ['defer' => 'defer']);

// Pre-encode everything that goes into the inline script: heredocs only interpolate plain
// variables, not expressions, so this can't happen inline in the JS below.
$mapIdJson     = json_encode($mapId);
$addressJson   = json_encode($this->item->address);
$notFoundJson  = json_encode(Text::_('COM_DINKYCAL_MAP_ADDRESS_NOT_FOUND'));
$loadErrorJson = json_encode(Text::_('COM_DINKYCAL_MAP_LOAD_ERROR'));

// Leaflet.js is loaded with `defer`, so it is guaranteed to have run by the time
// DOMContentLoaded fires - regardless of where this inline script sits in the document.
$doc->addScriptDeclaration(<<<JS
    document.addEventListener('DOMContentLoaded', function () {
        var mapEl = document.getElementById({$mapIdJson});
        if (!mapEl) {
            return;
        }

        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent({$addressJson}))
            .then(function (response) { return response.json(); })
            .then(function (results) {
                if (!results.length) {
                    mapEl.textContent = {$notFoundJson};
                    return;
                }

                var lat = parseFloat(results[0].lat);
                var lon = parseFloat(results[0].lon);
                var map = L.map(mapEl).setView([lat, lon], 15);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 19
                }).addTo(map);

                L.marker([lat, lon]).addTo(map);
            })
            .catch(function () {
                mapEl.textContent = {$loadErrorJson};
            });
    });
    JS);
?>
<div id="<?php echo $this->escape($mapId); ?>" class="dinkycal-event-map" style="height: 300px;"></div>
