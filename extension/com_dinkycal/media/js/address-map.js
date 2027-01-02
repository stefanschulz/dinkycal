/**
 * Map for a single address text input, shared by the event form (event-venue-map.js) and the venue form
 * (venue-form.js). The address is only looked up when the button (or Enter) asks for it: no search while typing
 * and none when a form is opened (Nominatim's usage policy). With position fields (the venue form) a click into
 * the map sets the marker, which can also be dragged, and the fields follow.
 *
 * window.DinkycalAddressMap.init(addressInput, mapEl, options) returns {show(position), clear(message)}.
 * Options: fields ({lat, lon, zoom} inputs). The search service comes from the script options; '' = no button.
 */
(function () {
    'use strict';

    const MIN_QUERY_LENGTH = 3;
    const WIDE_VIEW = {lat: 51, lon: 10, zoom: 5};
    const CLOSE_ZOOM = 15;

    function init(address, mapEl, options) {
        options = options || {};

        const fields = options.fields || null;
        const url = (Joomla.getOptions('com_dinkycal.geocoder') || {}).url || '';
        const text = function (key, fallback) {
            return Joomla.Text._('COM_DINKYCAL_MAP_' + key, fallback);
        };

        const bar = document.createElement('div');
        bar.className = 'dinkycal-address-search mt-2';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-secondary btn-sm';
        button.textContent = text('SEARCH', 'Find address');
        const status = document.createElement('div');
        status.className = 'form-text';
        status.setAttribute('role', 'status');
        const results = document.createElement('div');
        results.className = 'list-group mt-1';
        bar.append(button, status, results);
        address.insertAdjacentElement('afterend', bar);
        button.hidden = url === '';

        let map = null;
        let marker = null;

        function say(message) {
            status.textContent = message || '';
        }

        function store(latLng) {
            if (!fields) {
                return;
            }

            fields.lat.value = latLng.lat.toFixed(6);
            fields.lon.value = latLng.lng.toFixed(6);
            fields.zoom.value = map.getZoom();

            if (options.onMove) {
                options.onMove();
            }
        }

        function createMap(view) {
            if (map) {
                map.setView([view.lat, view.lon], view.zoom);
                return;
            }

            mapEl.textContent = '';
            map = L.map(mapEl).setView([view.lat, view.lon], view.zoom);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                // Needed from the start: tiles loaded without it cannot be turned into a picture.
                crossOrigin: 'anonymous',
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19
            }).addTo(map);

            if (fields) {
                map.on('click', function (event) {
                    // A marker set from the wide view would be too coarse to be shown: zoom in on it.
                    if (map.getZoom() < 10) {
                        map.setView(event.latlng, map.getZoom() + 4);
                        return;
                    }

                    place(event.latlng);
                    store(event.latlng);
                    say('');
                });
                map.on('zoomend', function () {
                    if (marker) {
                        fields.zoom.value = map.getZoom();
                    }
                });
            }

            // The map may sit in a tab that is not shown yet; joomla.tab.shown below measures it again.
            window.requestAnimationFrame(function () {
                if (map) {
                    map.invalidateSize();
                }
            });
        }

        function place(latLng) {
            if (marker) {
                marker.setLatLng(latLng);
                return;
            }

            marker = L.marker(latLng, {draggable: Boolean(fields)}).addTo(map);
            marker.on('dragend', function () {
                store(marker.getLatLng());
                say('');
            });
        }

        function show(position) {
            const lat = parseFloat(position.lat);
            const lon = parseFloat(position.lon);
            createMap({lat: lat, lon: lon, zoom: parseInt(position.map_zoom, 10) || CLOSE_ZOOM});
            place(L.latLng(lat, lon));
        }

        // Without a position: the wide view to click into (venue form), or just the message.
        function clear(message) {
            if (map) {
                map.remove();
                map = null;
                marker = null;
            }

            results.textContent = '';

            if (fields) {
                createMap(WIDE_VIEW);
                say(message || text('CLICK_HINT', 'Click into the map to set the marker, or drag it.'));
            } else {
                mapEl.textContent = message || '';
                say('');
            }
        }

        // "Street 1, 12345 Town, Country" from the parts of the result; its long name when it names no street.
        function postal(result) {
            const parts = result.address || {};
            const town = parts.city || parts.town || parts.village || parts.municipality;

            if (!parts.road || !town) {
                return result.display_name || '';
            }

            return [
                [parts.road, parts.house_number].filter(Boolean).join(' '),
                [parts.postcode, town].filter(Boolean).join(' '),
                parts.country
            ].filter(Boolean).join(', ');
        }

        function choose(result) {
            results.textContent = '';
            const found = postal(result).slice(0, 255);

            if (found !== '') {
                address.value = found;
            }

            show({lat: result.lat, lon: result.lon});
            store(marker.getLatLng());
            say(fields ? text('CLICK_HINT', 'Click into the map to set the marker, or drag it.') : '');
        }

        function search() {
            const query = address.value.trim();

            if (url === '' || button.disabled || query.length < MIN_QUERY_LENGTH) {
                return;
            }

            // One request per second at most.
            button.disabled = true;
            window.setTimeout(function () {
                button.disabled = false;
            }, 1000);
            results.textContent = '';

            const separator = url.indexOf('?') === -1 ? '?' : '&';

            fetch(url + separator + 'format=json&addressdetails=1&limit=5&q=' + encodeURIComponent(query))
                .then(function (response) {
                    return response.json();
                })
                .then(function (found) {
                    if (!found.length) {
                        say(text('ADDRESS_NOT_FOUND', 'The address could not be located on the map.'));
                        return;
                    }

                    if (found.length === 1) {
                        choose(found[0]);
                        return;
                    }

                    say('');
                    found.forEach(function (result) {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'list-group-item list-group-item-action';
                        // OpenStreetMap data anyone can edit: as text, never as HTML.
                        item.textContent = result.display_name;
                        item.addEventListener('click', function () {
                            choose(result);
                        });
                        results.appendChild(item);
                    });
                })
                .catch(function () {
                    say(text('LOAD_ERROR', 'The map could not be loaded.'));
                });
        }

        button.addEventListener('click', search);
        address.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                search();
            }
        });
        address.addEventListener('change', function () {
            if (fields && fields.lat.value !== '') {
                say(text('ADDRESS_CHANGED', 'The address has changed: please check the marker.'));
            }
        });
        document.addEventListener('joomla.tab.shown', function () {
            if (map) {
                map.invalidateSize();
            }
        });

        // The view as it is on screen, with the marker and the credit, as a JPEG data URL - built from the tiles the
        // browser is showing, nothing is fetched for it. Null without a visible marker or while tiles are loading.
        function picture() {
            if (!map || !marker || !map.getBounds().contains(marker.getLatLng())
                || mapEl.querySelector('img.leaflet-tile:not(.leaflet-tile-loaded)')) {
                return null;
            }

            const box = mapEl.getBoundingClientRect();
            const canvas = document.createElement('canvas');
            canvas.width = mapEl.clientWidth;
            canvas.height = mapEl.clientHeight;
            const context = canvas.getContext('2d');

            mapEl.querySelectorAll('img.leaflet-tile').forEach(function (tile) {
                const rect = tile.getBoundingClientRect();
                context.drawImage(tile, rect.left - box.left - mapEl.clientLeft, rect.top - box.top - mapEl.clientTop, rect.width, rect.height);
            });

            const point = map.latLngToContainerPoint(marker.getLatLng());
            context.fillStyle = '#c0261f';
            context.strokeStyle = '#ffffff';
            context.lineWidth = 2;
            context.beginPath();
            context.moveTo(point.x, point.y);
            context.bezierCurveTo(point.x - 4, point.y - 12, point.x - 12, point.y - 18, point.x - 12, point.y - 26);
            context.arc(point.x, point.y - 26, 12, Math.PI, 0);
            context.bezierCurveTo(point.x + 12, point.y - 18, point.x + 4, point.y - 12, point.x, point.y);
            context.fill();
            context.stroke();
            context.fillStyle = '#ffffff';
            context.beginPath();
            context.arc(point.x, point.y - 26, 4, 0, 2 * Math.PI);
            context.fill();

            const credit = '\u00a9 OpenStreetMap';
            context.font = '12px sans-serif';
            const width = context.measureText(credit).width + 10;
            context.fillStyle = 'rgba(255, 255, 255, 0.85)';
            context.fillRect(canvas.width - width, canvas.height - 18, width, 18);
            context.fillStyle = '#222222';
            context.fillText(credit, canvas.width - width + 5, canvas.height - 5);

            return canvas.toDataURL('image/jpeg', 0.85);
        }

        return {show: show, clear: clear, picture: picture};
    }

    window.DinkycalAddressMap = {init: init};
})();
