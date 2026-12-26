/**
 * Reusable map preview (located through Nominatim) for a single address text input -
 * shared between the event edit form's Venue tab (see event-venue-map.js, which also switches
 * this between a selected venue's own address and its free-text field) and the venue edit
 * form's own address field (see venue-form.js). Uses the exact same public, key-free Nominatim
 * geocoding endpoint as the frontend detail view (site/tmpl/event/default_map.php, media/js/
 * event-map.js); a geocoding failure degrades to "no preview" rather than blocking the admin
 * from typing or saving - same reasoning as the frontend script.
 *
 * Exposes window.DinkycalAddressMap.init(addressInput, mapEl, options), returning a controller
 * whose previewAddress(text) lets a caller drive the same map from a source other than the
 * input itself.
 */
(function () {
    'use strict';

    const MIN_QUERY_LENGTH = 3;

    function init(address, mapEl, options) {
        options = options || {};

        const noAddressText = options.noAddressText
            || Joomla.Text._('COM_DINKYCAL_MAP_NO_ADDRESS', 'Enter an address to see a map preview.');
        const notFoundText = options.notFoundText
            || Joomla.Text._('COM_DINKYCAL_MAP_ADDRESS_NOT_FOUND', 'The address could not be located on the map.');
        const loadErrorText = options.loadErrorText
            || Joomla.Text._('COM_DINKYCAL_MAP_LOAD_ERROR', 'The map could not be loaded.');

        let map = null;
        let marker = null;

        function destroyMap() {
            if (map) {
                map.remove();
                map = null;
                marker = null;
            }
        }

        function showOnMap(lat, lon, label) {
            if (!map) {
                mapEl.textContent = '';
                map = L.map(mapEl).setView([lat, lon], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 19
                }).addTo(map);
                marker = L.marker([lat, lon]).addTo(map);
                // The map's tab (if any - a plain form has none) may not be the active one yet
                // when this runs, e.g. an existing record's saved address is previewed
                // immediately on page load before the admin has clicked into that tab at all. A
                // map created inside a display:none container computes the wrong internal size
                // and never recovers on its own. The joomla.tab.shown listener below re-measures
                // it once the tab (and so the container) actually becomes visible; this also
                // covers the case where it already was visible right now.
                window.requestAnimationFrame(function () {
                    map.invalidateSize();
                });
            } else {
                map.setView([lat, lon], 15);
                marker.setLatLng([lat, lon]);
            }

            if (label) {
                // The label is OpenStreetMap data anyone can edit, and Leaflet inserts a string as HTML:
                // hand it an element with the text instead.
                const popup = document.createElement('div');
                popup.textContent = label;
                marker.bindPopup(popup);
            }
        }

        // Used when there is definitively no address to show (field cleared, or - for the event
        // form's venue-aware caller - a venue without an address) - replaces whatever the map
        // was showing, since leaving a previous position on screen would misrepresent the
        // current one.
        function showPlaceholder(message) {
            destroyMap();
            mapEl.textContent = message;
        }

        // Used for a failed lookup - keeps the last successfully shown
        // position in place rather than replacing a working map with a text message, since the
        // next attempt may well resolve to the same place the admin is already looking at.
        function showTransientMessage(message) {
            if (!map) {
                mapEl.textContent = message;
            }
        }

        function search(query) {
            // Fire-and-forget by design (see module docblock): no try/catch beyond the
            // .catch() below, both the success and failure paths already degrade gracefully.
            return fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(query))
                .then(function (response) {
                    return response.json();
                });
        }

        function previewAddress(query) {
            search(query)
                .then(function (results) {
                    if (results.length) {
                        showOnMap(parseFloat(results[0].lat), parseFloat(results[0].lon), results[0].display_name);
                    } else {
                        showTransientMessage(notFoundText);
                    }
                })
                .catch(function () {
                    showTransientMessage(loadErrorText);
                });
        }

        // Only once the field is left (or Enter pressed), never while typing: Nominatim's usage policy
        // forbids search-as-you-type.
        address.addEventListener('change', function () {
            const query = address.value.trim();

            if (query.length >= MIN_QUERY_LENGTH) {
                previewAddress(query);
            }
        });

        // Re-measure the map whenever any tab on the page becomes active - see the comment in
        // showOnMap(). Harmless to listen unconditionally: a form with no tabs at all just never
        // fires this.
        document.addEventListener('joomla.tab.shown', function () {
            if (map) {
                map.invalidateSize();
            }
        });

        if (options.autoPreviewInitial !== false) {
            const initialQuery = address.value.trim();

            if (initialQuery.length >= MIN_QUERY_LENGTH) {
                previewAddress(initialQuery);
            } else {
                showPlaceholder(noAddressText);
            }
        }

        return {
            previewAddress: function (text) {
                text = (text || '').trim();

                if (text.length >= MIN_QUERY_LENGTH) {
                    previewAddress(text);
                } else {
                    showPlaceholder(noAddressText);
                }
            }
        };
    }

    window.DinkycalAddressMap = { init: init };
})();
