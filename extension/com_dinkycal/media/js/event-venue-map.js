/**
 * Wires the shared address-map.js live map/suggestions module (see that file) up to the event
 * edit form's "Venue" tab, adding the one thing generic to that module: switching what the map
 * shows based on the venue dropdown. It always reflects whatever currently determines the
 * event's location - the selected venue's own address (looked up from
 * window.dinkycalVenueAddresses, embedded by event/edit.php, since the venue dropdown's own
 * <option>s carry no address data - see event.xml's sql_select) when one is picked, or the
 * free-text address field while it isn't - same precedence EventModel::getItem() already
 * applies for display.
 *
 * The map (#dinkycal-admin-venue-map) is static markup of its own rather than living inside the
 * address field's .controls, which showon="venue_id:" (event.xml) hides once a venue is
 * selected - the map must not hide along with it. address-map.js's suggestions flyout does live
 * inside that .controls (appended there since it anchors on the address input itself), which is
 * correct: it is only ever relevant to the free-text field, so hiding it along with that field
 * is the wanted behaviour.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const address = document.getElementById('jform_address');
        const venueId = document.getElementById('jform_venue_id');
        const mapEl = document.getElementById('dinkycal-admin-venue-map');

        if (!address || !venueId || !mapEl || !window.DinkycalAddressMap) {
            return;
        }

        const venueAddresses = window.dinkycalVenueAddresses || {};
        const map = window.DinkycalAddressMap.init(address, mapEl, {autoPreviewInitial: false});

        function updateForCurrentSelection() {
            map.previewAddress(venueId.value ? venueAddresses[venueId.value] : address.value);
        }

        venueId.addEventListener('change', updateForCurrentSelection);
        updateForCurrentSelection();
    });
})();
