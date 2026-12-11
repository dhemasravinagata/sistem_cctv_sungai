<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

$user = require_role('user');
$pdo = getPDO();

$wilayahList = $pdo->query('SELECT id, nama_wilayah, jenis FROM wilayah ORDER BY nama_wilayah ASC')->fetchAll();

$errors = [];
$form = [
    'wilayah_id' => (string) ($_GET['wilayah_id'] ?? ''),
    'jenis'      => 'genangan',
    'deskripsi'  => '',
    'latitude'   => '',
    'longitude'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['wilayah_id'] = trim((string) ($_POST['wilayah_id'] ?? ''));
    $form['jenis'] = (string) ($_POST['jenis'] ?? 'genangan');
    $form['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));
    $form['latitude'] = trim((string) ($_POST['latitude'] ?? ''));
    $form['longitude'] = trim((string) ($_POST['longitude'] ?? ''));

    if (!in_array($form['jenis'], ['genangan', 'sampah'], true)) {
        $errors[] = 'Jenis laporan tidak valid.';
    }
    if ($form['deskripsi'] === '' || mb_strlen($form['deskripsi']) < 10) {
        $errors[] = 'Deskripsi laporan wajib diisi minimal 10 karakter.';
    }

    $wilayahId = null;
    if ($form['wilayah_id'] !== '') {
        $wid = (int) $form['wilayah_id'];
        $wCheck = $pdo->prepare('SELECT id FROM wilayah WHERE id = ? LIMIT 1');
        $wCheck->execute([$wid]);
        if ($wCheck->fetch()) {
            $wilayahId = $wid;
        } else {
            $errors[] = 'Wilayah yang dipilih tidak valid.';
        }
    }

    $coord = validate_coordinates($form['latitude'], $form['longitude']);
    if (!$coord['ok']) {
        $errors[] = $coord['error'];
    }

    $photoName = null;
    if (empty($errors) && isset($_FILES['foto'])) {
        $upload = upload_report_photo($_FILES['foto']);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $photoName = $upload['filename'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO laporan (user_id, wilayah_id, jenis, deskripsi, foto, latitude, longitude, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'],
            $wilayahId,
            $form['jenis'],
            $form['deskripsi'],
            $photoName,
            $coord['lat'],
            $coord['lng'],
            'Baru',
        ]);

        set_flash('success', 'Laporan Anda berhasil dikirim dan menunggu verifikasi petugas.');
        redirect('user/riwayat_laporan.php');
    }
}

$pageTitle = 'Lapor Genangan / Sampah';
$useLeaflet = true;
$extraScripts = ['assets/js/map.js'];
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Lapor Genangan atau Sampah Liar</h1>
        <p class="text-muted small mb-0">Bantu petugas mendeteksi sumbatan sampah di DAS dan genangan banjir lebih cepat.</p>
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
                <form method="post" action="<?= e(url('user/lapor.php')) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="jenis" class="form-label small fw-semibold">Jenis Laporan <span class="text-danger">*</span></label>
                        <select id="jenis" name="jenis" class="form-select" required>
                            <option value="genangan" <?= $form['jenis'] === 'genangan' ? 'selected' : '' ?>>Genangan / Luapan Banjir</option>
                            <option value="sampah" <?= $form['jenis'] === 'sampah' ? 'selected' : '' ?>>Pembuangan Sampah Liar di DAS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="wilayah_id" class="form-label small fw-semibold">Wilayah Terkait (Opsional)</label>
                        <select id="wilayah_id" name="wilayah_id" class="form-select">
                            <option value="">-- Pilih Wilayah (jika diketahui) --</option>
                            <?php foreach ($wilayahList as $w): ?>
                                <option value="<?= (int) $w['id'] ?>" <?= (string) $w['id'] === $form['wilayah_id'] ? 'selected' : '' ?>>
                                    <?= e($w['nama_wilayah']) ?> (<?= e($w['jenis']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label small fw-semibold">Deskripsi Lokasi &amp; Kondisi <span class="text-danger">*</span></label>
                        <textarea id="deskripsi" name="deskripsi" rows="4" class="form-control" placeholder="Jelaskan ketinggian air / kondisi sampah dan patokan lokasi..." required><?= e($form['deskripsi']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="foto" class="form-label small fw-semibold">Foto Bukti (Opsional, JPG/PNG/WEBP maks. 2 MB)</label>
                        <input type="file" id="foto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label for="latitude" class="form-label small fw-semibold">Latitude (Opsional)</label>
                            <input type="text" class="form-control" id="latitude" name="latitude" value="<?= e($form['latitude']) ?>">
                        </div>
                        <div class="col-sm-6">
                            <label for="longitude" class="form-label small fw-semibold">Longitude (Opsional)</label>
                            <input type="text" class="form-control" id="longitude" name="longitude" value="<?= e($form['longitude']) ?>">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send me-1"></i>Kirim Laporan
                        </button>
                        <button type="button" id="btnMyLocation" class="btn btn-outline-secondary">
                            <i class="bi bi-crosshair me-1"></i>Ambil Lokasi GPS
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 small fw-semibold">
                <i class="bi bi-pin-map me-1 text-danger"></i>Tandai Titik Kejadian di Peta (Opsional)
            </div>
            <div class="card-body p-0">
                <div id="pickerMap" style="height: 400px; width: 100%;"></div>
            </div>
            <div class="card-footer bg-white small text-muted">
                Klik peta untuk memilih koordinat kejadian secara manual.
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

    document.getElementById('btnMyLocation')?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung geolokasi.');
            return;
        }
        navigator.geolocation.getCurrentPosition(pos => {
            const lat = pos.coords.latitude.toFixed(7);
            const lng = pos.coords.longitude.toFixed(7);
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            pickerControl?.setPoint(parseFloat(lat), parseFloat(lng));
        }, () => {
            alert('Tidak dapat mengakses lokasi GPS. Silakan klik titik pada peta.');
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
