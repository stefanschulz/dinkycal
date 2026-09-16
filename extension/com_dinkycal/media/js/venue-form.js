/**
 * Wires the shared address-map.js live map/suggestions module (see that file) up to the venue
 * edit form's own address field - no venue-dropdown switching needed here (unlike
 * event-venue-map.js), since this form's address field always is the location.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const address = document.getElementById('jform_address');
        const mapEl = document.getElementById('dinkycal-admin-venue-form-map');

        if (!address || !mapEl || !window.DinkycalAddressMap) {
            return;
        }

        window.DinkycalAddressMap.init(address, mapEl);
    });
})();
