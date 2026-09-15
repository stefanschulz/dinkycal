/**
 * Geocodes an event's address client-side (Nominatim's public search endpoint, no API key)
 * and renders it on a Leaflet/OpenStreetMap map. Only runs against elements the template
 * actually put on the page (event detail view, only when the event has an address).
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.dinkycal-event-map[data-address]').forEach(function (mapEl) {
            const address = mapEl.dataset.address;

            // Fire-and-forget on purpose: nothing needs to await this render, and both the
            // success and failure paths are handled below (the final .catch()), so there is
            // no missing error handling here despite the promise chain not being returned.
            fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(address))
                .then(function (response) {
                    return response.json();
                })
                .then(function (results) {
                    if (!results.length) {
                        mapEl.textContent = mapEl.dataset.notFoundMessage;
                        return;
                    }

                    const lat = parseFloat(results[0].lat);
                    const lon = parseFloat(results[0].lon);

                    // `L` is the global exposed by leaflet.js. It is not imported here because
                    // it is loaded as a plain script (not a module) - default_map.php registers
                    // it as a WebAssetManager dependency of this very script, so by the time
                    // this file runs, `L` is guaranteed to already exist.
                    const map = L.map(mapEl).setView([lat, lon], 15);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                        maxZoom: 19
                    }).addTo(map);

                    L.marker([lat, lon]).addTo(map);
                })
                .catch(function () {
                    mapEl.textContent = mapEl.dataset.loadErrorMessage;
                });
        });
    });
})();
