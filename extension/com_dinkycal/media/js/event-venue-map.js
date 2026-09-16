/**
 * Live OpenStreetMap/Leaflet preview and Nominatim address-suggestion flyout for the event
 * edit form's "Venue" tab - reacts to the free-text address field instead of a fixed address
 * resolved once at page load, but otherwise uses the exact same public, key-free Nominatim
 * geocoding endpoint as the frontend detail view (see site/tmpl/event/default_map.php and
 * media/js/event-map.js). A geocoding failure degrades to "no preview" rather than blocking
 * the admin from typing or saving - same reasoning as the frontend script.
 *
 * Both the suggestions flyout and the map are appended into the address field's own .controls
 * (the same element event-form.js appends its "Save as venue" button into), not as separate
 * static markup - that .controls sits inside a .control-group carrying
 * showon="venue_id:" (see event.xml), so everything here automatically hides/reappears
 * together with the free-text address field via Joomla's own showon.js, with no extra
 * visibility wiring needed here for that.
 */
(function () {
    'use strict';

    const DEBOUNCE_MS = 500;
    const MIN_QUERY_LENGTH = 3;

    document.addEventListener('DOMContentLoaded', function () {
        const address = document.getElementById('jform_address');
        const controls = address ? address.closest('.controls') : null;

        if (!address || !controls) {
            return;
        }

        controls.style.position = 'relative';

        const suggestions = document.createElement('div');
        suggestions.className = 'dinkycal-address-suggestions';
        suggestions.style.position = 'absolute';
        suggestions.style.zIndex = '1000';
        suggestions.style.insetInlineStart = '0';
        suggestions.style.insetInlineEnd = '0';
        // Not using Bootstrap's .list-group here: in the admin's dark theme its item
        // background is only ~10% opaque (meant for use inside an already-opaque card, not
        // floating over other content), which left the address description, the "Save as
        // venue" button and the map all showing through underneath it. .dropdown-menu's own
        // background/border tokens are the ones actually meant for a floating popover.
        suggestions.style.backgroundColor = 'var(--body-bg)';
        suggestions.style.border = '1px solid var(--border-color-translucent)';
        suggestions.style.borderRadius = 'var(--border-radius)';
        suggestions.style.boxShadow = 'var(--atum-box-shadow)';
        suggestions.style.maxHeight = '16rem';
        suggestions.style.overflowY = 'auto';
        suggestions.hidden = true;
        address.insertAdjacentElement('afterend', suggestions);

        const mapEl = document.createElement('div');
        mapEl.className = 'dinkycal-event-map mt-2';
        mapEl.style.height = '300px';
        mapEl.textContent = Joomla.Text._('COM_DINKYCAL_EVENT_MAP_NO_ADDRESS', 'Enter an address to see a map preview.');
        controls.appendChild(mapEl);

        let map = null;
        let marker = null;
        let debounceTimer = null;
        let lastQuery = '';

        function hideSuggestions() {
            suggestions.hidden = true;
            suggestions.innerHTML = '';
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
            } else {
                map.setView([lat, lon], 15);
                marker.setLatLng([lat, lon]);
            }

            if (label) {
                marker.bindPopup(label);
            }
        }

        function showMessage(message) {
            if (map) {
                // Leave the last successfully shown position in place rather than replacing a
                // working map with a text message - a transient lookup failure (or a query
                // that still matches the same place under a slightly different string) is less
                // jarring this way than the preview disappearing on every keystroke.
                return;
            }

            mapEl.textContent = message;
        }

        function search(query) {
            // Fire-and-forget by design (see module docblock): no try/catch beyond the
            // .catch() below, both the success and failure paths already degrade gracefully.
            return fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' + encodeURIComponent(query))
                .then(function (response) {
                    return response.json();
                });
        }

        function renderSuggestions(results) {
            suggestions.innerHTML = '';

            if (!results.length) {
                hideSuggestions();
                return;
            }

            results.forEach(function (result) {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'dropdown-item';
                item.textContent = result.display_name;
                // mousedown (not click) fires before the address field's blur handler hides
                // the flyout, so the selection still registers.
                item.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    address.value = result.display_name;
                    hideSuggestions();
                    showOnMap(parseFloat(result.lat), parseFloat(result.lon), result.display_name);
                });
                suggestions.appendChild(item);
            });

            suggestions.hidden = false;
        }

        function runSearch(query) {
            lastQuery = query;

            search(query)
                .then(function (results) {
                    renderSuggestions(results);

                    if (results.length) {
                        showOnMap(parseFloat(results[0].lat), parseFloat(results[0].lon), results[0].display_name);
                    } else {
                        showMessage(Joomla.Text._('COM_DINKYCAL_EVENT_MAP_ADDRESS_NOT_FOUND', 'The address could not be located on the map.'));
                    }
                })
                .catch(function () {
                    hideSuggestions();
                    showMessage(Joomla.Text._('COM_DINKYCAL_EVENT_MAP_LOAD_ERROR', 'The map could not be loaded.'));
                });
        }

        address.addEventListener('input', function () {
            const query = address.value.trim();

            window.clearTimeout(debounceTimer);

            if (query.length < MIN_QUERY_LENGTH) {
                hideSuggestions();
                return;
            }

            debounceTimer = window.setTimeout(function () {
                if (query !== lastQuery) {
                    runSearch(query);
                }
            }, DEBOUNCE_MS);
        });

        address.addEventListener('blur', function () {
            // Give a suggestion's mousedown handler (above) a chance to run first.
            window.setTimeout(hideSuggestions, 150);
        });

        document.addEventListener('click', function (event) {
            if (event.target !== address && !suggestions.contains(event.target)) {
                hideSuggestions();
            }
        });

        // An existing event already has an address on load - preview it immediately rather
        // than waiting for the admin to touch the field, matching the frontend detail view's
        // own always-on behaviour for a saved address.
        const initialQuery = address.value.trim();

        if (initialQuery.length >= MIN_QUERY_LENGTH) {
            runSearch(initialQuery);
        }
    });
})();
