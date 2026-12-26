/**
 * Wires the shared address-map.js map preview module (see that file) up to the venue
 * edit form's own address field - no venue-dropdown switching needed here (unlike
 * event-venue-map.js), since this form's address field always is the location.
 *
 * The map is created here (rather than as static markup like the event form's) and appended
 * into the address field's own .controls, the same element address-map.js already appends its
 * search button into - unlike the event form's Venue tab, there is no showon toggle here
 * that could ever hide it, so nothing forces it to live outside that element. Appending it there
 * keeps it aligned under the input rather than spanning the full row including the label column
 * (.control-group lays .control-label/.controls out as side-by-side columns), and gives it the
 * same spacing before the next field that every other field already gets for free.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const address = document.getElementById('jform_address');
        const controls = address ? address.closest('.controls') : null;

        if (!address || !controls || !window.DinkycalAddressMap) {
            return;
        }

        const mapEl = document.createElement('div');
        mapEl.id = 'dinkycal-admin-venue-form-map';
        mapEl.className = 'dinkycal-event-map mt-2';
        // Height follows the width, so the picture keeps its shape in a narrow window.
        mapEl.style.aspectRatio = '16 / 9';
        // The size of the picture taken from it.
        mapEl.style.maxWidth = '800px';
        controls.appendChild(mapEl);

        const fields = {
            lat: document.getElementById('jform_lat'),
            lon: document.getElementById('jform_lon'),
            zoom: document.getElementById('jform_map_zoom')
        };
        const hidden = document.getElementById('jform_map_picture');
        const text = function (key, fallback) {
            return Joomla.Text._('COM_DINKYCAL_MAP_' + key, fallback);
        };
        const take = document.createElement('button');
        take.type = 'button';
        take.className = 'btn btn-secondary btn-sm mt-2';
        take.textContent = text('TAKE_PICTURE', 'Use as map picture');
        const note = document.createElement('div');
        note.className = 'form-text';
        note.setAttribute('role', 'status');
        controls.append(take, note);

        const map = window.DinkycalAddressMap.init(address, mapEl, {
            fields: fields,
            onMove: function () {
                if (hidden.value !== '') {
                    hidden.value = '';
                    note.textContent = text('PICTURE_OUTDATED', 'The marker has moved: take the picture again.');
                }
            }
        });

        take.addEventListener('click', function () {
            const picture = map.picture();
            hidden.value = picture || '';
            note.textContent = picture
                ? text('PICTURE_TAKEN', 'Picture taken. It is stored when you save.')
                : text('PICTURE_NEEDS_MARKER', 'Set the marker inside the visible map and wait until the map has loaded.');
        });

        if (fields.lat.value !== '' && fields.lon.value !== '') {
            map.show({lat: fields.lat.value, lon: fields.lon.value, map_zoom: fields.zoom.value});
        } else {
            map.clear();
        }
    });
})();
