/**
 * The map of the event form's "Venue" tab (see address-map.js). A selected venue shows its stored position
 * (window.dinkycalVenuePositions, embedded by event/edit.php); the free-text address is only looked up with the
 * button, which sits in the address field's .controls and so disappears with it once a venue is selected. The
 * map is markup of its own so that it does not disappear too.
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

        const positions = window.dinkycalVenuePositions || {};
        const map = window.DinkycalAddressMap.init(address, mapEl);

        function updateForCurrentSelection() {
            if (venueId.value && positions[venueId.value]) {
                map.show(positions[venueId.value]);
            } else if (venueId.value) {
                map.clear(Joomla.Text._('COM_DINKYCAL_MAP_VENUE_WITHOUT_POSITION', 'No position is stored for this venue yet.'));
            } else {
                map.clear('');
            }
        }

        venueId.addEventListener('change', updateForCurrentSelection);
        updateForCurrentSelection();
    });
})();
