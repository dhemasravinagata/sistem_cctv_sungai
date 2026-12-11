<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

require_role('admin');
$pdo = getPDO();

$wilayahList = $pdo->query('SELECT id, nama_wilayah, jenis FROM wilayah ORDER BY nama_wilayah ASC')->fetchAll();

$errors = [];
$form = [
    'wilayah_id'  => '',
    'external_id' => '',
    'nama_cctv'   => '',
    'kategori'    => 'sungai',
    'stream_url'  => '',
    'stream_type' => 'iframe',
    'latitude'    => '',
    'longitude'   => '',
    'is_active'   => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['wilayah_id'] = (string) ($_POST['wilayah_id'] ?? '');
    $form['external_id'] = trim((string) ($_POST['external_id'] ?? ''));
    $form['nama_cctv'] = trim((string) ($_POST['nama_cctv'] ?? ''));
    $form['kategori'] = trim((string) ($_POST['kategori'] ?? 'sungai'));
    $form['stream_url'] = trim((string) ($_POST['stream_url'] ?? ''));
    $form['stream_type'] = (string) ($_POST['stream_type'] ?? 'iframe');
    $form['latitude'] = trim((string) ($_POST['latitude'] ?? ''));
    $form['longitude'] = trim((string) ($_POST['longitude'] ?? ''));
    $form['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    $wilayahId = (int) $form['wilayah_id'];
    $wCheck = $pdo->prepare('SELECT id FROM wilayah WHERE id = ? LIMIT 1');
    $wCheck->execute([$wilayahId]);
    if (!$wCheck->fetch()) {
        $errors[] = 'Pilih wilayah penempatan CCTV yang valid.';
    }

    if ($form['nama_cctv'] === '' || mb_strlen($form['nama_cctv']) > 150) {
        $errors[] = 'Nama CCTV wajib diisi (maksimal 150 karakter).';
    }
    if (!in_array($form['stream_type'], ['hls', 'mjpeg', 'iframe', 'snapshot'], true)) {
        $errors[] = 'Tipe stream tidak valid.';
    }
    if (mb_strlen($form['external_id']) > 100) {
        $errors[] = 'External ID maksimal 100 karakter.';
    }
    if (mb_strlen($form['kategori']) > 50) {
        $errors[] = 'Kategori maksimal 50 karakter.';
    }

    $coord = validate_coordinates($form['latitude'], $form['longitude']);
    if (!$coord['ok']) {
        $errors[] = $coord['error'];
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO cctv (wilayah_id, external_id, nama_cctv, kategori, stream_url, stream_type, latitude, longitude, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $wilayahId,
            $form['external_id'] !== '' ? $form['external_id'] : null,
            $form['nama_cctv'],
            $form['kategori'] !== '' ? $form['kategori'] : 'sungai',
            $form['stream_url'] !== '' ? $form['stream_url'] : null,
            $form['stream_type'],
            $coord['lat'],
            $coord['lng'],
            $form['is_active'],
        ]);

        set_flash('success', 'Penempatan CCTV "' . $form['nama_cctv'] . '" berhasil disimpan.');
        redirect('admin/cctv/index.php');
    }
}

$pageTitle = 'Tambah Penempatan CCTV';
$useLeaflet = true;
$extraScripts = ['assets/js/map.js'];
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 fw-bold mb-0">Tambah Penempatan CCTV</h1>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-info btn-sm text-dark fw-semibold" id="btnFetchApiCctv" data-bs-toggle="modal" data-bs-target="#apiCctvModal">
            <i class="bi bi-cloud-download me-1"></i>Ambil dari API Seribu Wajah
        </button>
        <a href="<?= e(url('admin/cctv/index.php')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger small">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form method="post" action="<?= e(url('admin/cctv/create.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="wilayah_id" class="form-label small fw-semibold">Wilayah Penempatan <span class="text-danger">*</span></label>
                        <select id="wilayah_id" name="wilayah_id" class="form-select" required>
                            <option value="">-- Pilih Wilayah --</option>
                            <?php foreach ($wilayahList as $w): ?>
                                <option value="<?= (int) $w['id'] ?>" <?= (int) $form['wilayah_id'] === (int) $w['id'] ? 'selected' : '' ?>>
                                    <?= e($w['nama_wilayah']) ?> (<?= e($w['jenis']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-8">
                            <label for="nama_cctv" class="form-label small fw-semibold">Nama CCTV <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_cctv" name="nama_cctv" maxlength="150" value="<?= e($form['nama_cctv']) ?>" required>
                        </div>
                        <div class="col-sm-4">
                            <label for="external_id" class="form-label small fw-semibold">External ID (API)</label>
                            <input type="text" class="form-control" id="external_id" name="external_id" maxlength="100" value="<?= e($form['external_id']) ?>" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="kategori" class="form-label small fw-semibold">Kategori</label>
                            <input type="text" class="form-control" id="kategori" name="kategori" maxlength="50" value="<?= e($form['kategori']) ?>" placeholder="sungai / pesisir / lainnya">
                        </div>
                        <div class="col-sm-6">
                            <label for="stream_type" class="form-label small fw-semibold">Tipe Stream</label>
                            <select id="stream_type" name="stream_type" class="form-select">
                                <?php foreach (['iframe', 'hls', 'mjpeg', 'snapshot'] as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $form['stream_type'] === $st ? 'selected' : '' ?>><?= e(strtoupper($st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="stream_url" class="form-label small fw-semibold">URL Stream / Embed / Snapshot</label>
                        <input type="text" class="form-control" id="stream_url" name="stream_url" value="<?= e($form['stream_url']) ?>" placeholder="https://... atau assets/img/cctv-demo-1.svg">
                        <div class="form-text">Kosongkan atau isi manual URL untuk kebutuhan demo, atau pilih otomatis dari tombol "Ambil dari API Seribu Wajah".</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="latitude" class="form-label small fw-semibold">Latitude Kamera</label>
                            <input type="text" class="form-control" id="latitude" name="latitude" value="<?= e($form['latitude']) ?>">
                        </div>
                        <div class="col-sm-6">
                            <label for="longitude" class="form-label small fw-semibold">Longitude Kamera</label>
                            <input type="text" class="form-control" id="longitude" name="longitude" value="<?= e($form['longitude']) ?>">
                        </div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="is_active">Kamera Aktif (tampilkan di monitor &amp; portal warga)</label>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Simpan Penempatan CCTV
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 small fw-semibold">
                <i class="bi bi-pin-map me-1 text-primary"></i>Koordinat Titik Kamera (Klik Peta)
            </div>
            <div class="card-body p-0">
                <div id="pickerMap" style="height: 410px; width: 100%;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Daftar CCTV dari API Seribu Wajah -->
<div class="modal fade" id="apiCctvModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Daftar CCTV API Seribu Wajah</h5>
                    <small class="text-muted">Sumber data: <span id="apiModalSource" class="badge bg-secondary">Memuat...</span></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0">
                <div id="apiCctvListContainer" class="list-group list-group-flush small">
                    <div class="p-4 text-center text-muted">Memuat daftar CCTV dari adapter Seribu Wajah...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let pickerControl = null;
    if (window.SRMMap && typeof window.SRMMap.initCoordinatePicker === 'function') {
        pickerControl = window.SRMMap.initCoordinatePicker('pickerMap', 'latitude', 'longitude');
    }

    const modalEl = document.getElementById('apiCctvModal');
    const container = document.getElementById('apiCctvListContainer');
    const sourceBadge = document.getElementById('apiModalSource');
    const apiUrl = <?= json_encode(url('api/cctv.php?mode=api')) ?>;

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    modalEl?.addEventListener('show.bs.modal', async () => {
        container.innerHTML = '<div class="p-4 text-center text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Mengambil data dari SeribuWajahClient...</div>';
        try {
            const res = await fetch(apiUrl, { credentials: 'same-origin' });
            const json = await res.json();
            const src = json.source || 'fallback';
            sourceBadge.textContent = src === 'fallback' ? 'Mode Offline/Demo' : src.toUpperCase();
            sourceBadge.className = 'badge ' + (src === 'live' ? 'bg-success' : (src === 'cache' ? 'bg-info text-dark' : 'bg-warning text-dark'));

            const items = json.data || [];
            if (!items.length) {
                container.innerHTML = '<div class="p-4 text-center text-muted">Tidak ada data kamera dari API.</div>';
                return;
            }

            container.innerHTML = items.map((cam, idx) => `
                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-bold">${esc(cam.nama)}</div>
                        <div class="text-muted">
                            ID: <code>${esc(cam.external_id)}</code> •
                            Kategori: <span class="badge bg-light text-dark border">${esc(cam.kategori)}</span> •
                            Tipe: <code>${esc(cam.stream_type)}</code>
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm btn-pick-api" data-idx="${idx}">
                        Pilih Kamera
                    </button>
                </div>
            `).join('');

            container.querySelectorAll('.btn-pick-api').forEach(btn => {
                btn.addEventListener('click', () => {
                    const cam = items[parseInt(btn.getAttribute('data-idx'), 10)];
                    document.getElementById('external_id').value = cam.external_id || '';
                    document.getElementById('nama_cctv').value = cam.nama || '';
                    document.getElementById('kategori').value = cam.kategori || 'sungai';
                    document.getElementById('stream_url').value = cam.stream_url || '';
                    document.getElementById('stream_type').value = cam.stream_type || 'iframe';
                    if (cam.latitude !== null && cam.longitude !== null) {
                        document.getElementById('latitude').value = cam.latitude;
                        document.getElementById('longitude').value = cam.longitude;
                        pickerControl?.setPoint(cam.latitude, cam.longitude);
                    }
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                });
            });
        } catch (err) {
            container.innerHTML = '<div class="p-4 text-center text-danger">Gagal memuat daftar CCTV dari API.</div>';
        }
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
