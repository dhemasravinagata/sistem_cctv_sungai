(function () {
    'use strict';

    const PAGE_SIZE = 9;
    const PROXY_HOSTS = [
        'seribuwajah.bandarlampungkota.go.id',
        'api-newseribuwajah.bandarlampungkota.go.id',
        'stream-newseribuwajah.bandarlampungkota.go.id'
    ];

    let mapController = null;
    let requestController = null;
    let playback = null;
    let snapshotTimer = null;
    let cameras = [];
    let source = 'fallback';
    let mode = 'api';
    let page = 1;
    let snapshotVersion = Date.now();

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function labelForArea(camera) {
        return mode === 'api'
            ? String(camera.kecamatan || '')
            : String(camera.nama_wilayah || '');
    }

    function valueForArea(camera) {
        return mode === 'api'
            ? String(camera.kecamatan || '')
            : String(camera.wilayah_id || camera.nama_wilayah || '');
    }

    function statusInfo(camera) {
        if (camera.playbackFailed) {
            return { label: 'GANGGUAN', className: 'is-offline' };
        }
        const status = String(camera.status || '').toLowerCase();
        if (status === 'online') {
            return { label: 'LIVE', className: 'is-live' };
        }
        if (status === 'offline') {
            return { label: 'OFFLINE', className: 'is-offline' };
        }

        const alertStatus = String(camera.status_siaga || '');
        if (alertStatus) {
            return {
                label: alertStatus,
                className: alertStatus === 'Awas' ? 'is-offline' : (alertStatus === 'Normal' ? 'is-live' : 'is-warning')
            };
        }
        return { label: mode === 'api' && source === 'fallback' ? 'DEMO' : 'AKTIF', className: 'is-neutral' };
    }

    function setCardStatus(frame, status) {
        const badge = frame.closest('.cctv-card')?.querySelector('.cctv-status');
        if (!badge) {
            return;
        }
        badge.className = 'cctv-status ' + status.className;
        badge.innerHTML = '<span class="cctv-status-dot"></span>' + escapeHtml(status.label);
    }

    function updateSourceBadge() {
        const badge = document.getElementById('cctvSourceBadge');
        if (!badge) {
            return;
        }

        let label = 'Data cadangan';
        let className = 'is-warning';
        if (mode === 'local') {
            label = source === 'fallback' ? 'Penempatan lokal · Demo' : 'Penempatan lokal';
            className = source === 'fallback' ? 'is-warning' : 'is-neutral';
        } else if (source === 'live') {
            label = 'Seribu Wajah · Live';
            className = 'is-live';
        } else if (source === 'cache') {
            label = 'Seribu Wajah · Cache';
            className = 'is-neutral';
        } else {
            label = 'Mode demo · Data cadangan';
        }

        badge.className = 'cctv-source-badge ' + className;
        badge.innerHTML = '<span class="cctv-status-dot"></span>' + escapeHtml(label);
    }

    function updateSummary(items) {
        const total = document.getElementById('cctvTotal');
        const online = document.getElementById('cctvOnline');
        const offline = document.getElementById('cctvOffline');
        if (total) {
            total.textContent = String(items.length);
        }
        if (online) {
            const count = items.filter(function (camera) {
                return String(camera.status || '').toLowerCase() === 'online';
            }).length;
            online.textContent = mode === 'api' ? String(count) : '—';
        }
        if (offline) {
            const count = items.filter(function (camera) {
                return String(camera.status || '').toLowerCase() === 'offline';
            }).length;
            offline.textContent = mode === 'api' ? String(count) : '—';
        }
    }

    function updateSelectOptions() {
        const categorySelect = document.getElementById('filterKategori');
        const areaSelect = document.getElementById('filterArea');
        const areaLabel = document.getElementById('filterAreaLabel');
        if (!categorySelect || !areaSelect) {
            return;
        }

        const oldCategory = categorySelect.value;
        const oldArea = areaSelect.value;
        const categories = Array.from(new Set(cameras.map(function (camera) {
            return String(camera.kategori || '').trim();
        }).filter(Boolean))).sort(function (a, b) {
            return a.localeCompare(b, 'id');
        });

        categorySelect.innerHTML = '<option value="">Semua kategori</option>' +
            categories.map(function (category) {
                return '<option value="' + escapeHtml(category) + '">' + escapeHtml(category) + '</option>';
            }).join('');
        if (categories.indexOf(oldCategory) !== -1) {
            categorySelect.value = oldCategory;
        }

        const areas = new Map();
        cameras.forEach(function (camera) {
            const value = valueForArea(camera);
            const label = labelForArea(camera);
            if (value && label) {
                areas.set(value, label);
            }
        });
        areaSelect.innerHTML = '<option value="">' +
            (mode === 'api' ? 'Semua kecamatan' : 'Semua wilayah') +
            '</option>' + Array.from(areas.entries()).sort(function (a, b) {
                return a[1].localeCompare(b[1], 'id');
            }).map(function (area) {
                return '<option value="' + escapeHtml(area[0]) + '">' + escapeHtml(area[1]) + '</option>';
            }).join('');

        if (areaLabel) {
            areaLabel.textContent = mode === 'api' ? 'Kecamatan' : 'Wilayah penempatan';
        }
        const initialArea = document.getElementById('cctvGrid').dataset.initialWilayah;
        if (oldArea && areas.has(oldArea)) {
            areaSelect.value = oldArea;
        } else if (mode === 'local' && initialArea && areas.has(initialArea)) {
            areaSelect.value = initialArea;
        }
    }

    function getFilteredCameras() {
        const searchInput = document.getElementById('filterSearch');
        const areaSelect = document.getElementById('filterArea');
        const categorySelect = document.getElementById('filterKategori');
        const query = searchInput ? searchInput.value.trim().toLocaleLowerCase('id') : '';
        const selectedArea = areaSelect ? areaSelect.value : '';
        const selectedCategory = categorySelect ? categorySelect.value : '';

        return cameras.filter(function (camera) {
            const searchText = [
                camera.nama,
                camera.alamat,
                camera.kecamatan,
                camera.kelurahan,
                camera.nama_wilayah,
                camera.kategori
            ].join(' ').toLocaleLowerCase('id');
            return (!query || searchText.indexOf(query) !== -1)
                && (!selectedArea || valueForArea(camera) === selectedArea)
                && (!selectedCategory || String(camera.kategori || '') === selectedCategory);
        });
    }

    function snapshotUrl(camera) {
        const url = camera.snapshot_url || (camera.stream_type === 'snapshot' ? camera.stream_url : '');
        if (!url) {
            return '';
        }
        const separator = url.indexOf('?') === -1 ? '?' : '&';
        return url + separator + 'v=' + snapshotVersion;
    }

    function clearSnapshotTimer() {
        if (snapshotTimer !== null) {
            clearInterval(snapshotTimer);
            snapshotTimer = null;
        }
    }

    function proxyStreamUrl(rawUrl) {
        const target = new URL(rawUrl, window.location.href);
        if (target.origin === window.location.origin || PROXY_HOSTS.indexOf(target.hostname.toLowerCase()) === -1) {
            return target.toString();
        }
        const grid = document.getElementById('cctvGrid');
        const proxyBase = new URL(grid.dataset.streamProxyUrl, window.location.href);
        proxyBase.searchParams.set('url', target.toString());
        return proxyBase.toString();
    }

    function renderPreview(frame, camera, offlineImage) {
        const image = snapshotUrl(camera);
        const canPlay = camera.stream_url && camera.stream_type !== 'snapshot'
            && String(camera.status || '').toLowerCase() !== 'offline';
        frame.innerHTML = '<div class="cctv-preview-placeholder">' +
            '<i class="bi bi-camera-video"></i><span>Snapshot tidak tersedia</span></div>';

        if (image) {
            const img = document.createElement('img');
            img.className = 'cctv-snapshot';
            img.dataset.snapshotBase = camera.snapshot_url || camera.stream_url;
            img.src = image;
            img.alt = 'Snapshot ' + String(camera.nama || 'kamera');
            img.loading = 'lazy';
            img.decoding = 'async';
            img.addEventListener('error', function () {
                img.remove();
                if (offlineImage && source === 'fallback') {
                    frame.style.backgroundImage = 'url("' + offlineImage.replace(/"/g, '') + '")';
                    frame.style.backgroundSize = 'cover';
                    frame.style.backgroundPosition = 'center';
                }
            }, { once: true });
            frame.prepend(img);
        }

        if (canPlay) {
            const playButton = document.createElement('button');
            playButton.type = 'button';
            playButton.className = 'cctv-play-button';
            playButton.innerHTML = '<i class="bi bi-play-fill"></i><span>Putar feed langsung</span>';
            playButton.addEventListener('click', function () {
                startPlayback(frame, camera, offlineImage);
            });
            frame.appendChild(playButton);
        } else if (image && camera.stream_type === 'snapshot') {
            const snapshotLabel = document.createElement('span');
            snapshotLabel.className = 'cctv-preview-label';
            snapshotLabel.textContent = source === 'fallback' ? 'DATA DEMO' : 'SNAPSHOT';
            frame.appendChild(snapshotLabel);
        } else if (String(camera.status || '').toLowerCase() === 'offline') {
            const offlineLabel = document.createElement('span');
            offlineLabel.className = 'cctv-preview-label is-offline';
            offlineLabel.textContent = 'KAMERA OFFLINE';
            frame.appendChild(offlineLabel);
        }
    }

    function stopPlayback() {
        if (!playback) {
            return;
        }
        const activePlayback = playback;
        playback = null;
        if (activePlayback.hls) {
            activePlayback.hls.destroy();
        }
        const mediaElement = activePlayback.mediaElement || activePlayback.video;
        if (mediaElement) {
            if (mediaElement.tagName === 'VIDEO') {
                mediaElement.pause();
            }
            mediaElement.removeAttribute('src');
        }
        if (document.body.contains(activePlayback.frame)) {
            renderPreview(activePlayback.frame, activePlayback.camera, activePlayback.offlineImage);
            setCardStatus(activePlayback.frame, statusInfo(activePlayback.camera));
        }
    }

    function showPlaybackError(frame, message) {
        if (playback && playback.frame === frame) {
            playback.camera.playbackFailed = true;
        }
        frame.querySelectorAll('.cctv-playback-error').forEach(function (item) { item.remove(); });
        const error = document.createElement('div');
        error.className = 'cctv-playback-error';
        error.innerHTML = '<i class="bi bi-exclamation-circle"></i><span>' + escapeHtml(message) + '</span>';
        frame.appendChild(error);
        setCardStatus(frame, { label: 'GANGGUAN', className: 'is-offline' });
    }

    function startPlayback(frame, camera, offlineImage) {
        stopPlayback();
        camera.playbackFailed = false;
        setCardStatus(frame, statusInfo(camera));
        frame.replaceChildren();

        const video = document.createElement('video');
        video.className = 'cctv-video';
        video.controls = true;
        video.autoplay = true;
        video.muted = true;
        video.playsInline = true;
        frame.appendChild(video);

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'cctv-close-player';
        closeButton.setAttribute('aria-label', 'Tutup feed langsung');
        closeButton.innerHTML = '<i class="bi bi-x-lg"></i>';
        closeButton.addEventListener('click', stopPlayback);
        frame.appendChild(closeButton);

        const playbackState = { frame: frame, camera: camera, offlineImage: offlineImage, video: video, hls: null };
        playback = playbackState;
        const type = camera.stream_type || 'iframe';
        const streamUrl = camera.stream_url;

        if (type === 'mjpeg') {
            const image = document.createElement('img');
            image.className = 'cctv-video';
            image.alt = 'Feed ' + String(camera.nama || 'kamera');
            image.src = streamUrl;
            image.addEventListener('error', function () {
                showPlaybackError(frame, 'Feed tidak dapat diputar. Coba segarkan beberapa saat lagi.');
            }, { once: true });
            image.addEventListener('load', function () {
                camera.playbackFailed = false;
                setCardStatus(frame, statusInfo(camera));
            }, { once: true });
            playbackState.mediaElement = image;
            frame.appendChild(image);
            return;
        }

        if (type === 'iframe') {
            const iframe = document.createElement('iframe');
            iframe.src = streamUrl;
            iframe.loading = 'lazy';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'no-referrer';
            playbackState.mediaElement = iframe;
            frame.appendChild(iframe);
            return;
        }

        video.addEventListener('playing', function () {
            camera.playbackFailed = false;
            setCardStatus(frame, statusInfo(camera));
        }, { once: true });
        const proxiedUrl = proxyStreamUrl(streamUrl);
        const isHls = type === 'hls' || /\.m3u8(?:[?#]|$)/i.test(proxiedUrl);

        if (isHls && typeof Hls !== 'undefined' && Hls.isSupported()) {
            const hls = new Hls({ enableWorker: true, lowLatencyMode: true });
            playbackState.hls = hls;
            hls.on(Hls.Events.ERROR, function (_event, data) {
                if (data && data.fatal && playback === playbackState) {
                    showPlaybackError(frame, 'Feed tidak dapat diputar. Coba segarkan beberapa saat lagi.');
                    hls.destroy();
                    playbackState.hls = null;
                }
            });
            hls.loadSource(proxiedUrl);
            hls.attachMedia(video);
        } else if (!isHls || video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = proxiedUrl;
            playbackState.mediaElement = video;
            video.addEventListener('error', function () {
                showPlaybackError(frame, 'Feed tidak dapat diputar. Coba segarkan beberapa saat lagi.');
            }, { once: true });
        } else {
            showPlaybackError(frame, 'Browser ini tidak mendukung pemutar feed HLS.');
        }
    }

    function createCameraCard(camera, offlineImage) {
        const col = document.createElement('div');
        col.className = 'col-sm-6 col-xl-4';

        const status = statusInfo(camera);
        const location = [camera.kelurahan, camera.kecamatan || camera.nama_wilayah].filter(Boolean).join(' · ');
        const sourceLabel = mode === 'api'
            ? '<a class="cctv-source-link" href="https://seribuwajah.bandarlampungkota.go.id/list" target="_blank" rel="noopener noreferrer">' +
                'Sumber Seribu Wajah <i class="bi bi-box-arrow-up-right"></i></a>'
            : '<span class="cctv-source-link">Penempatan wilayah</span>';
        col.innerHTML = '<article class="card cctv-card h-100">' +
            '<div class="cctv-frame"></div>' +
            '<div class="card-body">' +
                '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                    '<span class="cctv-category">' + escapeHtml(camera.kategori || 'Kamera') + '</span>' +
                    '<span class="cctv-status ' + status.className + '"><span class="cctv-status-dot"></span>' + escapeHtml(status.label) + '</span>' +
                '</div>' +
                '<h3 class="cctv-card-title">' + escapeHtml(camera.nama || 'Kamera tanpa nama') + '</h3>' +
                '<p class="cctv-card-location"><i class="bi bi-geo-alt"></i><span>' + escapeHtml(location || 'Lokasi tidak tersedia') + '</span></p>' +
                (camera.alamat ? '<p class="cctv-card-address">' + escapeHtml(camera.alamat) + '</p>' : '') +
            '</div>' +
            '<div class="card-footer">' +
                sourceLabel +
                '<button type="button" class="cctv-fullscreen" aria-label="Buka kamera layar penuh" title="Layar penuh">' +
                    '<i class="bi bi-arrows-fullscreen"></i>' +
                '</button>' +
            '</div>' +
        '</article>';

        const frame = col.querySelector('.cctv-frame');
        renderPreview(frame, camera, offlineImage);
        col.querySelector('.cctv-fullscreen').addEventListener('click', function () {
            if (frame.requestFullscreen) {
                frame.requestFullscreen().catch(function () {});
            }
        });
        return col;
    }

    function renderPagination(targetId, pageCount) {
        const container = document.getElementById(targetId);
        if (!container) {
            return;
        }
        if (pageCount <= 1) {
            container.innerHTML = '';
            return;
        }
        container.innerHTML =
            '<button type="button" class="btn btn-sm btn-outline-secondary" data-page-step="-1" ' + (page <= 1 ? 'disabled' : '') + '>' +
                '<i class="bi bi-arrow-left me-1"></i>Sebelumnya' +
            '</button>' +
            '<span class="cctv-page-count">' + page + ' / ' + pageCount + '</span>' +
            '<button type="button" class="btn btn-sm btn-outline-secondary" data-page-step="1" ' + (page >= pageCount ? 'disabled' : '') + '>' +
                'Berikutnya<i class="bi bi-arrow-right ms-1"></i>' +
            '</button>';
        container.querySelectorAll('[data-page-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                page += Number(button.dataset.pageStep);
                renderGrid();
                document.getElementById('cctvGrid').scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    function renderGrid() {
        const grid = document.getElementById('cctvGrid');
        if (!grid) {
            return;
        }

        clearSnapshotTimer();
        stopPlayback();
        const filtered = getFilteredCameras();
        const pageCount = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
        page = Math.min(page, pageCount);
        const start = (page - 1) * PAGE_SIZE;
        const pageItems = filtered.slice(start, start + PAGE_SIZE);
        const summary = document.getElementById('cctvResultSummary');

        if (mapController) {
            mapController.updateMarkers(filtered);
        }
        if (summary) {
            summary.textContent = filtered.length
                ? 'Menampilkan ' + (start + 1) + '–' + (start + pageItems.length) + ' dari ' + filtered.length + ' kamera'
                : 'Tidak ada kamera yang cocok dengan filter ini.';
        }

        if (!filtered.length) {
            grid.innerHTML = '<div class="col-12"><div class="cctv-empty-state">' +
                '<i class="bi bi-camera-video"></i><h3>Tidak ada kamera ditemukan</h3>' +
                '<p>Coba ubah kata pencarian atau pilih filter lain.</p></div></div>';
        } else {
            const offlineImage = grid.dataset.offlineImg || '';
            const fragment = document.createDocumentFragment();
            pageItems.forEach(function (camera) {
                fragment.appendChild(createCameraCard(camera, offlineImage));
            });
            grid.replaceChildren(fragment);
            if (pageItems.some(function (camera) { return Boolean(camera.snapshot_url || camera.stream_type === 'snapshot'); })) {
                snapshotTimer = setInterval(function () {
                    snapshotVersion = Date.now();
                    grid.querySelectorAll('.cctv-snapshot').forEach(function (image) {
                        const bounds = image.getBoundingClientRect();
                        const visible = bounds.bottom >= 0 && bounds.top <= window.innerHeight;
                        if (visible && image.dataset.snapshotBase) {
                            const base = image.dataset.snapshotBase;
                            image.src = base + (base.indexOf('?') === -1 ? '?' : '&') + 'v=' + snapshotVersion;
                        }
                    });
                }, 12000);
            }
        }

        renderPagination('cctvPaginationTop', pageCount);
        renderPagination('cctvPaginationBottom', pageCount);
    }

    async function loadCameras(refresh) {
        const grid = document.getElementById('cctvGrid');
        if (!grid) {
            return;
        }
        if (requestController) {
            requestController.abort();
        }
        requestController = new AbortController();
        const apiUrl = mode === 'api' ? grid.dataset.apiUrl : grid.dataset.localApiUrl;
        const url = new URL(apiUrl, window.location.href);
        if (mode === 'api' && refresh) {
            url.searchParams.set('refresh', '1');
        }

        clearSnapshotTimer();
        stopPlayback();
        grid.innerHTML = '<div class="col-12 cctv-loading"><span class="spinner-border spinner-border-sm me-2"></span>' +
            (mode === 'api' ? 'Mengambil data Seribu Wajah...' : 'Memuat penempatan kamera...') +
            '</div>';

        try {
            const response = await fetch(url.toString(), {
                credentials: 'same-origin',
                signal: requestController.signal,
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            const result = await response.json();
            if (!Array.isArray(result.data)) {
                throw new Error('Format data kamera tidak valid.');
            }
            cameras = result.data;
            source = result.source || 'fallback';
            page = 1;
            snapshotVersion = Date.now();
            updateSourceBadge();
            updateSummary(cameras);
            updateSelectOptions();
            renderGrid();
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            cameras = [];
            updateSourceBadge();
            updateSummary(cameras);
            grid.innerHTML = '<div class="col-12"><div class="alert alert-danger cctv-load-error" role="alert">' +
                '<strong>Data kamera gagal dimuat.</strong> Periksa koneksi ke server, lalu coba segarkan kembali.' +
                '</div></div>';
            const summary = document.getElementById('cctvResultSummary');
            if (summary) {
                summary.textContent = 'Sumber kamera tidak dapat dihubungi.';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const grid = document.getElementById('cctvGrid');
        if (!grid) {
            return;
        }

        mode = grid.dataset.initialMode === 'local' ? 'local' : 'api';
        document.querySelectorAll('[data-cctv-mode]').forEach(function (button) {
            button.classList.toggle('is-active', button.dataset.cctvMode === mode);
            button.addEventListener('click', function () {
                const nextMode = button.dataset.cctvMode;
                if (nextMode === mode) {
                    return;
                }
                mode = nextMode;
                document.querySelectorAll('[data-cctv-mode]').forEach(function (item) {
                    item.classList.toggle('is-active', item.dataset.cctvMode === mode);
                });
                document.getElementById('filterSearch').value = '';
                document.getElementById('filterArea').value = '';
                document.getElementById('filterKategori').value = '';
                loadCameras(false);
            });
        });

        const mapElement = document.getElementById('cctvMap');
        if (mapElement && window.SRMMap && typeof window.SRMMap.initCctvMap === 'function') {
            mapController = window.SRMMap.initCctvMap('cctvMap');
        }

        ['filterSearch', 'filterArea', 'filterKategori'].forEach(function (id) {
            const control = document.getElementById(id);
            if (!control) {
                return;
            }
            control.addEventListener(id === 'filterSearch' ? 'input' : 'change', function () {
                page = 1;
                renderGrid();
            });
        });
        document.getElementById('btnReloadCctv')?.addEventListener('click', function () {
            loadCameras(true);
        });

        loadCameras(false);
    });
})();
