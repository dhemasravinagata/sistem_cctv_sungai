<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role('admin');

$pageTitle = 'Monitor CCTV Admin';
$useLeaflet = true;
$useHls = true;
$extraScripts = ['assets/js/map.js', 'assets/js/cctv-grid.js'];
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="cctv-page-heading">
        <span class="cctv-eyebrow"><i class="bi bi-broadcast-pin"></i> Command center</span>
        <h1 class="h2 fw-bold mb-1">Pemantauan kamera</h1>
        <p class="text-muted mb-0">Pantau feed publik Seribu Wajah atau kamera yang sudah ditempatkan ke wilayah.</p>
    </div>
    <a href="<?= e(url('admin/cctv/create.php')) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah penempatan
    </a>
</div>

<section class="cctv-summary mb-4" aria-label="Ringkasan kamera">
    <div class="cctv-summary-item">
        <span class="cctv-summary-icon"><i class="bi bi-camera-video"></i></span>
        <span><small>Kamera ditemukan</small><strong id="cctvTotal">—</strong></span>
    </div>
    <div class="cctv-summary-item">
        <span class="cctv-summary-icon is-live"><i class="bi bi-broadcast"></i></span>
        <span><small>Status online · sumber</small><strong id="cctvOnline">—</strong></span>
    </div>
    <div class="cctv-summary-item">
        <span class="cctv-summary-icon is-offline"><i class="bi bi-camera-video-off"></i></span>
        <span><small>Status offline · sumber</small><strong id="cctvOffline">—</strong></span>
    </div>
</section>

<section class="card cctv-toolbar mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1">Sumber dan filter</h2>
                <p class="small text-muted mb-0">Pilih sumber kamera, lalu persempit hasil berdasarkan lokasi atau kategori.</p>
            </div>
            <div class="cctv-source-switch" role="group" aria-label="Pilih sumber kamera">
                <button type="button" class="btn is-active" data-cctv-mode="api">
                    <i class="bi bi-cloud-arrow-down me-1"></i>Seribu Wajah
                </button>
                <button type="button" class="btn" data-cctv-mode="local">
                    <i class="bi bi-hdd-network me-1"></i>Penempatan lokal
                </button>
            </div>
        </div>
        <div class="row g-2 align-items-end">
            <div class="col-lg-5">
                <label for="filterSearch" class="form-label small fw-semibold">Cari kamera</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" class="form-control" id="filterSearch" placeholder="Nama kamera, jalan, atau kelurahan">
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="filterArea" id="filterAreaLabel" class="form-label small fw-semibold">Kecamatan</label>
                <select id="filterArea" class="form-select"><option value="">Semua kecamatan</option></select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="filterKategori" class="form-label small fw-semibold">Kategori</label>
                <select id="filterKategori" class="form-select"><option value="">Semua kategori</option></select>
            </div>
            <div class="col-lg-2 d-grid">
                <button type="button" id="btnReloadCctv" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-clockwise me-1"></i>Segarkan
                </button>
            </div>
        </div>
    </div>
</section>

<section class="card cctv-map-panel mb-4">
    <div class="card-header">
        <div>
            <h2 class="h6 fw-bold mb-1"><i class="bi bi-map me-2 text-primary"></i>Persebaran kamera</h2>
            <p class="small text-muted mb-0">Pilih titik untuk melihat nama dan lokasi kamera.</p>
        </div>
        <span class="cctv-source-badge" id="cctvSourceBadge"><span class="cctv-status-dot"></span>Memuat sumber</span>
    </div>
    <div class="card-body p-0">
        <div id="cctvMap" class="cctv-map"></div>
    </div>
</section>

<section class="cctv-results">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Daftar kamera</h2>
            <p class="small text-muted mb-0" id="cctvResultSummary">Menghubungkan ke sumber kamera...</p>
        </div>
        <div class="cctv-pagination" id="cctvPaginationTop" aria-label="Navigasi halaman"></div>
    </div>
    <div id="cctvGrid" class="row g-3" data-api-url="<?= e(url('api/cctv.php?mode=api')) ?>" data-local-api-url="<?= e(url('api/cctv.php')) ?>" data-stream-proxy-url="<?= e(url('api/stream.php')) ?>" data-offline-img="<?= e(url('assets/img/cctv-offline.svg')) ?>" data-initial-mode="api" data-initial-wilayah="<?= (int) ($_GET['wilayah_id'] ?? 0) ?>">
        <div class="col-12 cctv-loading"><span class="spinner-border spinner-border-sm me-2"></span>Menghubungkan ke Seribu Wajah...</div>
    </div>
    <div class="cctv-pagination justify-content-center mt-4" id="cctvPaginationBottom" aria-label="Navigasi halaman"></div>
</section>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
