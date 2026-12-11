<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

require_role('admin');
$pdo = getPDO();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM cctv WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$cctv = $stmt->fetch();

if (!$cctv) {
    set_flash('danger', 'Data penempatan CCTV tidak ditemukan.');
    redirect('admin/cctv/index.php');
}

$wilayahList = $pdo->query('SELECT id, nama_wilayah, jenis FROM wilayah ORDER BY nama_wilayah ASC')->fetchAll();

$errors = [];
$form = [
    'wilayah_id'  => (string) $cctv['wilayah_id'],
    'external_id' => (string) ($cctv['external_id'] ?? ''),
    'nama_cctv'   => $cctv['nama_cctv'],
    'kategori'    => (string) ($cctv['kategori'] ?? 'sungai'),
    'stream_url'  => (string) ($cctv['stream_url'] ?? ''),
    'stream_type' => $cctv['stream_type'],
    'latitude'    => $cctv['latitude'] !== null ? (string) $cctv['latitude'] : '',
    'longitude'   => $cctv['longitude'] !== null ? (string) $cctv['longitude'] : '',
    'is_active'   => (int) $cctv['is_active'],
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

    $coord = validate_coordinates($form['latitude'], $form['longitude']);
    if (!$coord['ok']) {
        $errors[] = $coord['error'];
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            'UPDATE cctv
             SET wilayah_id = ?, external_id = ?, nama_cctv = ?, kategori = ?, stream_url = ?, stream_type = ?, latitude = ?, longitude = ?, is_active = ?
             WHERE id = ?'
        );
        $upd->execute([
            $wilayahId,
            $form['external_id'] !== '' ? $form['external_id'] : null,
            $form['nama_cctv'],
            $form['kategori'] !== '' ? $form['kategori'] : 'sungai',
            $form['stream_url'] !== '' ? $form['stream_url'] : null,
            $form['stream_type'],
            $coord['lat'],
            $coord['lng'],
            $form['is_active'],
            $id,
        ]);

        set_flash('success', 'Penempatan CCTV "' . $form['nama_cctv'] . '" berhasil diperbarui.');
        redirect('admin/cctv/index.php');
    }
}

$pageTitle = 'Ubah Penempatan CCTV';
$useLeaflet = true;
$extraScripts = ['assets/js/map.js'];
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Ubah Penempatan CCTV</h1>
    <a href="<?= e(url('admin/cctv/index.php')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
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
                <form method="post" action="<?= e(url('admin/cctv/edit.php?id=' . $id)) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="mb-3">
                        <label for="wilayah_id" class="form-label small fw-semibold">Wilayah Penempatan <span class="text-danger">*</span></label>
                        <select id="wilayah_id" name="wilayah_id" class="form-select" required>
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
                            <label for="external_id" class="form-label small fw-semibold">External ID</label>
                            <input type="text" class="form-control" id="external_id" name="external_id" maxlength="100" value="<?= e($form['external_id']) ?>">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="kategori" class="form-label small fw-semibold">Kategori</label>
                            <input type="text" class="form-control" id="kategori" name="kategori" maxlength="50" value="<?= e($form['kategori']) ?>">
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
                        <input type="text" class="form-control" id="stream_url" name="stream_url" value="<?= e($form['stream_url']) ?>">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="latitude" class="form-label small fw-semibold">Latitude</label>
                            <input type="text" class="form-control" id="latitude" name="latitude" value="<?= e($form['latitude']) ?>">
                        </div>
                        <div class="col-sm-6">
                            <label for="longitude" class="form-label small fw-semibold">Longitude</label>
                            <input type="text" class="form-control" id="longitude" name="longitude" value="<?= e($form['longitude']) ?>">
                        </div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="is_active">Kamera Aktif</label>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 small fw-semibold">
                <i class="bi bi-pin-map me-1 text-primary"></i>Koordinat Titik Kamera
            </div>
            <div class="card-body p-0">
                <div id="pickerMap" style="height: 410px; width: 100%;"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.SRMMap && typeof window.SRMMap.initCoordinatePicker === 'function') {
        window.SRMMap.initCoordinatePicker('pickerMap', 'latitude', 'longitude');
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
