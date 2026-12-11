<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

$admin = require_role('admin');
$pdo = getPDO();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM wilayah WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$wilayah = $stmt->fetch();

if (!$wilayah) {
    set_flash('danger', 'Data wilayah tidak ditemukan.');
    redirect('admin/wilayah/index.php');
}

$errors = [];
$form = [
    'nama_wilayah'      => $wilayah['nama_wilayah'],
    'jenis'             => $wilayah['jenis'],
    'kecamatan'         => (string) ($wilayah['kecamatan'] ?? ''),
    'latitude'          => $wilayah['latitude'] !== null ? (string) $wilayah['latitude'] : '',
    'longitude'         => $wilayah['longitude'] !== null ? (string) $wilayah['longitude'] : '',
    'status_siaga'      => $wilayah['status_siaga'],
    'deskripsi'         => (string) ($wilayah['deskripsi'] ?? ''),
    'catatan_perubahan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['nama_wilayah'] = trim((string) ($_POST['nama_wilayah'] ?? ''));
    $form['jenis'] = (string) ($_POST['jenis'] ?? 'DAS');
    $form['kecamatan'] = trim((string) ($_POST['kecamatan'] ?? ''));
    $form['latitude'] = trim((string) ($_POST['latitude'] ?? ''));
    $form['longitude'] = trim((string) ($_POST['longitude'] ?? ''));
    $form['status_siaga'] = (string) ($_POST['status_siaga'] ?? 'Normal');
    $form['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));
    $form['catatan_perubahan'] = trim((string) ($_POST['catatan_perubahan'] ?? ''));

    if ($form['nama_wilayah'] === '' || mb_strlen($form['nama_wilayah']) > 120) {
        $errors[] = 'Nama wilayah wajib diisi (maksimal 120 karakter).';
    }
    if (!in_array($form['jenis'], ['DAS', 'Kelurahan', 'Pesisir', 'Ruas Jalan'], true)) {
        $errors[] = 'Jenis wilayah tidak valid.';
    }
    if (mb_strlen($form['kecamatan']) > 100) {
        $errors[] = 'Nama kecamatan maksimal 100 karakter.';
    }
    if (!in_array($form['status_siaga'], ['Normal', 'Waspada', 'Siaga', 'Awas'], true)) {
        $errors[] = 'Status siaga tidak valid.';
    }

    $coord = validate_coordinates($form['latitude'], $form['longitude']);
    if (!$coord['ok']) {
        $errors[] = $coord['error'];
    }

    if (empty($errors)) {
        $statusLama = $wilayah['status_siaga'];
        $statusBaru = $form['status_siaga'];

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE wilayah
                 SET nama_wilayah = ?, jenis = ?, kecamatan = ?, latitude = ?, longitude = ?, status_siaga = ?, deskripsi = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $form['nama_wilayah'],
                $form['jenis'],
                $form['kecamatan'] !== '' ? $form['kecamatan'] : null,
                $coord['lat'],
                $coord['lng'],
                $statusBaru,
                $form['deskripsi'] !== '' ? $form['deskripsi'] : null,
                $id,
            ]);

            if ($statusLama !== $statusBaru) {
                $catatan = $form['catatan_perubahan'] !== ''
                    ? mb_substr($form['catatan_perubahan'], 0, 255)
                    : 'Diubah melalui form Edit Wilayah.';
                $log = $pdo->prepare(
                    'INSERT INTO log_status_siaga (wilayah_id, status_lama, status_baru, diubah_oleh, catatan)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $log->execute([$id, $statusLama, $statusBaru, $admin['id'], $catatan]);
            }

            $pdo->commit();
            set_flash('success', 'Data wilayah "' . $form['nama_wilayah'] . '" berhasil diperbarui.');
            redirect('admin/wilayah/index.php');
        } catch (Throwable) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat memperbarui data wilayah.';
        }
    }
}

$pageTitle = 'Ubah Wilayah';
$useLeaflet = true;
$extraScripts = ['assets/js/map.js'];
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Ubah Wilayah: <?= e($wilayah['nama_wilayah']) ?></h1>
    <a href="<?= e(url('admin/wilayah/index.php')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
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
                <form method="post" action="<?= e(url('admin/wilayah/edit.php?id=' . $id)) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="mb-3">
                        <label for="nama_wilayah" class="form-label small fw-semibold">Nama Wilayah <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_wilayah" name="nama_wilayah" maxlength="120" value="<?= e($form['nama_wilayah']) ?>" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="jenis" class="form-label small fw-semibold">Jenis</label>
                            <select id="jenis" name="jenis" class="form-select">
                                <?php foreach (['DAS', 'Kelurahan', 'Pesisir', 'Ruas Jalan'] as $j): ?>
                                    <option value="<?= e($j) ?>" <?= $form['jenis'] === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="status_siaga" class="form-label small fw-semibold">Status Siaga</label>
                            <select id="status_siaga" name="status_siaga" class="form-select">
                                <?php foreach (['Normal', 'Waspada', 'Siaga', 'Awas'] as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $form['status_siaga'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="catatan_perubahan" class="form-label small fw-semibold">Catatan Perubahan Status (Audit Log)</label>
                        <input type="text" class="form-control" id="catatan_perubahan" name="catatan_perubahan" maxlength="255" value="<?= e($form['catatan_perubahan']) ?>" placeholder="Opsional: alasan perubahan status siaga">
                    </div>
                    <div class="mb-3">
                        <label for="kecamatan" class="form-label small fw-semibold">Kecamatan</label>
                        <input type="text" class="form-control" id="kecamatan" name="kecamatan" maxlength="100" value="<?= e($form['kecamatan']) ?>">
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
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label small fw-semibold">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control"><?= e($form['deskripsi']) ?></textarea>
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
                <i class="bi bi-pin-map me-1 text-primary"></i>Pilih / Perbarui Koordinat di Peta
            </div>
            <div class="card-body p-0">
                <div id="pickerMap" style="height: 410px; width: 100%;"></div>
            </div>
            <div class="card-footer bg-white small text-muted">
                Perubahan status siaga akan otomatis tercatat pada tabel <code>log_status_siaga</code>.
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
