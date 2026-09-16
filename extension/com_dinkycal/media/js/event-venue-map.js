/**
 * Live OpenStreetMap/Leaflet preview and Nominatim address-suggestion flyout for the event
 * edit form's "Venue" tab, using the exact same public, key-free Nominatim geocoding endpoint
 * as the frontend detail view (see site/tmpl/event/default_map.php and media/js/event-map.js).
 * A geocoding failure degrades to "no preview" rather than blocking the admin from typing or
 * saving - same reasoning as the frontend script.
 *
 * The map always reflects whatever is currently the event's location: the selected venue's own
 * address (looked up from window.dinkycalVenueAddresses, embedded by event/edit.php - the venue
 * dropdown's own <option>s carry no address data) when one is picked, or the free-text address
 * field while it isn't. It therefore lives as static markup of its own (#dinkycal-admin-venue-
 * map) rather than inside the address field's .controls, which showon="venue_id:" (event.xml)
 * hides once a venue is selected - the map must not hide along with it. The suggestions flyout
 * is a different matter: it is only ever relevant to the free-text field itself, so it still
 * gets appended into that .controls and hides/reappears with it via Joomla's own showon.js.
 */
(function () {
    'use strict';

    const DEBOUNCE_MS = 500;
    const MIN_QUERY_LENGTH = 3;

    document.addEventListener('DOMContentLoaded', function () {
        const address = document.getElementById('jform_address');
        const venueId = document.getElementById('jform_venue_id');
        const mapEl = document.getElementById('dinkycal-admin-venue-map');
        const controls = address ? address.closest('.controls') : null;

        if (!address || !venueId || !mapEl || !controls) {
            return;
        }

        const venueAddresses = window.dinkycalVenueAddresses || {};
        const noAddressText = Joomla.Text._('COM_DINKYCAL_EVENT_MAP_NO_ADDRESS', 'Enter an address to see a map preview.');
        const notFoundText = Joomla.Text._('COM_DINKYCAL_EVENT_MAP_ADDRESS_NOT_FOUND', 'The address could not be located on the map.');
        const loadErrorText = Joomla.Text._('COM_DINKYCAL_EVENT_MAP_LOAD_ERROR', 'The map could not be loaded.');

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

        let map = null;
        let marker = null;
        let debounceTimer = null;
        let lastTypedQuery = '';

        function hideSuggestions() {
            suggestions.hidden = true;
            suggestions.innerHTML = '';
        }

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
                // The "Venue" tab may not be the active one yet when this runs (an existing
                // event's saved venue/address is previewed immediately on load, before the
                // admin has clicked into the tab at all) - a Leaflet map created inside a
                // display:none container computes the wrong size and only ever renders a
                // corner of itself. The joomla.tab.shown listener below re-measures it once the
                // tab (and so the container) actually becomes visible, but also cover the case
                // where it already was visible right now.
                window.requestAnimationFrame(function () {
                    map.invalidateSize();
                });
            } else {
                map.setView([lat, lon], 15);
                marker.setLatLng([lat, lon]);
            }

            if (label) {
                marker.bindPopup(label);
            }
        }

        // Used when there is definitively no address to show (field cleared, venue without an
        // address) - replaces whatever the map was showing, since leaving a previous venue's
        // position on screen would misrepresent the current one.
        function showPlaceholder(message) {
            destroyMap();
            mapEl.textContent = message;
        }

        // Used for a transient lookup failure while typing - keeps the last successfully shown
        // position in place rather than replacing a working map with a text message, since the
        // next keystroke may well resolve to the same place the admin is already looking at.
        function showTransientMessage(message) {
            if (!map) {
                mapEl.textContent = message;
            }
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

        function previewAddress(query, withSuggestions) {
            search(query)
                .then(function (results) {
                    if (withSuggestions) {
                        renderSuggestions(results);
                    }

                    if (results.length) {
                        showOnMap(parseFloat(results[0].lat), parseFloat(results[0].lon), results[0].display_name);
                    } else {
                        showTransientMessage(notFoundText);
                    }
                })
                .catch(function () {
                    if (withSuggestions) {
                        hideSuggestions();
                    }

                    showTransientMessage(loadErrorText);
                });
        }

        // Reflects whatever currently determines the event's location: the selected venue's own
        // address if one is picked, otherwise the free-text field - same precedence the rest of
        // the component already applies (see EventModel::getItem()). Drives the map on load and
        // whenever the venue dropdown changes; the free-text field's own live-typing preview is
        // handled separately below, since only that path also needs the suggestions flyout.
        function updateForCurrentSelection() {
            if (venueId.value) {
                const venueAddress = venueAddresses[venueId.value];

                if (venueAddress) {
                    previewAddress(venueAddress, false);
                } else {
                    showPlaceholder(noAddressText);
                }

                return;
            }

            const query = address.value.trim();

            if (query.length >= MIN_QUERY_LENGTH) {
                previewAddress(query, false);
            } else {
                showPlaceholder(noAddressText);
            }
        }

        address.addEventListener('input', function () {
            const query = address.value.trim();

            window.clearTimeout(debounceTimer);

            if (query.length < MIN_QUERY_LENGTH) {
                hideSuggestions();
                return;
            }

            debounceTimer = window.setTimeout(function () {
                if (query !== lastTypedQuery) {
                    lastTypedQuery = query;
                    previewAddress(query, true);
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

        venueId.addEventListener('change', updateForCurrentSelection);

        // Re-measure the map whenever this tab (or any tab, harmless either way - there is only
        // one tab set on this page) becomes the active one - see the comment in showOnMap().
        document.addEventListener('joomla.tab.shown', function () {
            if (map) {
                map.invalidateSize();
            }
        });

        updateForCurrentSelection();
    });
})();
