(function () {
    'use strict';

    const DEFAULT_CENTER = [-5.4295, 105.2610];
    const DEFAULT_ZOOM = 12;

    function statusColor(status) {
        switch (status) {
            case 'Awas': return '#dc3545';
            case 'Siaga': return '#fd7e14';
            case 'Waspada': return '#ffc107';
            default: return '#198754';
        }
    }

    function cameraColor(camera) {
        if (camera.status_siaga) {
            return statusColor(camera.status_siaga);
        }
        return String(camera.status || '').toLowerCase() === 'offline' ? '#dc3545' : '#198754';
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    function createBaseMap(elementId, center = DEFAULT_CENTER, zoom = DEFAULT_ZOOM) {
        const el = document.getElementById(elementId);
        if (!el || typeof L === 'undefined') {
            return null;
        }
        const map = L.map(el).setView(center, zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        return map;
    }

    function initCoordinatePicker(mapId, latInputId, lngInputId) {
        const latInput = document.getElementById(latInputId);
        const lngInput = document.getElementById(lngInputId);
        if (!latInput || !lngInput) {
            return null;
        }

        const initLat = parseFloat(latInput.value);
        const initLng = parseFloat(lngInput.value);
        const hasInitial = !Number.isNaN(initLat) && !Number.isNaN(initLng);

        const map = createBaseMap(
            mapId,
            hasInitial ? [initLat, initLng] : DEFAULT_CENTER,
            hasInitial ? 14 : DEFAULT_ZOOM
        );
        if (!map) {
            return null;
        }

        let marker = null;

        function setPoint(lat, lng) {
            if (Number.isNaN(lat) || Number.isNaN(lng)) {
                return;
            }
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function (ev) {
                    const pos = ev.target.getLatLng();
                    latInput.value = pos.lat.toFixed(7);
                    lngInput.value = pos.lng.toFixed(7);
                });
            }
            map.setView([lat, lng], Math.max(map.getZoom(), 14));
        }

        if (hasInitial) {
            setPoint(initLat, initLng);
        }

        map.on('click', function (ev) {
            const lat = ev.latlng.lat;
            const lng = ev.latlng.lng;
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
            setPoint(lat, lng);
        });

        return { setPoint: setPoint, map: map };
    }

    function initWilayahMap(mapId, wilayahList) {
        const map = createBaseMap(mapId, DEFAULT_CENTER, DEFAULT_ZOOM);
        if (!map) {
            return null;
        }

        const bounds = [];
        (wilayahList || []).forEach(function (w) {
            const lat = parseFloat(w.latitude);
            const lng = parseFloat(w.longitude);
            if (Number.isNaN(lat) || Number.isNaN(lng)) {
                return;
            }
            const color = statusColor(w.status_siaga);
            const marker = L.circleMarker([lat, lng], {
                radius: 10,
                fillColor: color,
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            }).addTo(map);

            marker.bindPopup(
                '<div style="min-width:190px;">' +
                '<div class="fw-bold">' + escapeHtml(w.nama_wilayah) + '</div>' +
                '<div class="small text-muted mb-1">' + escapeHtml(w.jenis) + (w.kecamatan ? ' • ' + escapeHtml(w.kecamatan) : '') + '</div>' +
                '<div class="small mb-1">Status: <strong style="color:' + color + ';">' + escapeHtml(w.status_siaga) + '</strong></div>' +
                (w.deskripsi ? '<div class="small text-muted">' + escapeHtml(w.deskripsi) + '</div>' : '') +
                '</div>'
            );
            bounds.push([lat, lng]);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
        }
        return map;
    }

    function initCctvMap(mapId) {
        const map = createBaseMap(mapId, DEFAULT_CENTER, DEFAULT_ZOOM);
        if (!map) {
            return null;
        }
        const layerGroup = L.layerGroup().addTo(map);

        function updateMarkers(cctvList) {
            layerGroup.clearLayers();
            const bounds = [];

            (cctvList || []).forEach(function (cam) {
                const lat = parseFloat(cam.latitude);
                const lng = parseFloat(cam.longitude);
                if (Number.isNaN(lat) || Number.isNaN(lng)) {
                    return;
                }
                const color = cameraColor(cam);
                const marker = L.circleMarker([lat, lng], {
                    radius: 8,
                    fillColor: color,
                    color: '#0c2d48',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.9
                }).addTo(layerGroup);

                const state = cam.status_siaga || String(cam.status || 'unknown').toUpperCase();
                const location = [cam.kelurahan, cam.kecamatan || cam.nama_wilayah].filter(Boolean).join(' • ');
                marker.bindPopup(
                    '<div style="min-width:180px;">' +
                    '<div class="fw-bold">' + escapeHtml(cam.nama) + '</div>' +
                    '<div class="small text-muted">' + escapeHtml(location || 'Lokasi tidak tersedia') + '</div>' +
                    '<div class="small mt-1">Status: <strong style="color:' + color + ';">' + escapeHtml(state) + '</strong></div>' +
                    (cam.kategori ? '<div class="small text-muted">' + escapeHtml(cam.kategori) + '</div>' : '') +
                    '</div>'
                );
                bounds.push([lat, lng]);
            });

            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        }

        return { map: map, updateMarkers: updateMarkers };
    }

    window.SRMMap = {
        DEFAULT_CENTER: DEFAULT_CENTER,
        DEFAULT_ZOOM: DEFAULT_ZOOM,
        statusColor: statusColor,
        initCoordinatePicker: initCoordinatePicker,
        initWilayahMap: initWilayahMap,
        initCctvMap: initCctvMap
    };
})();
