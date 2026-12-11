<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

$user = require_role('user');
$pdo = getPDO();

$wilayahList = $pdo->query(
    'SELECT w.*, COUNT(c.id) AS jumlah_cctv
     FROM wilayah w
     LEFT JOIN cctv c ON c.wilayah_id = w.id AND c.is_active = 1
     GROUP BY w.id
     ORDER BY FIELD(w.status_siaga, "Awas", "Siaga", "Waspada", "Normal"), w.nama_wilayah ASC'
)->fetchAll();

$alertWilayah = array_values(array_filter(
    $wilayahList,
    static fn(array $w): bool => in_array($w['status_siaga'], ['Siaga', 'Awas'], true)
));

$myReportStmt = $pdo->prepare('SELECT COUNT(*) FROM laporan WHERE user_id = ?');
$myReportStmt->execute([$user['id']]);
$myReportCount = (int) $myReportStmt->fetchColumn();

$pageTitle = 'Beranda Warga';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Pantauan Status Banjir Bandar Lampung</h1>
        <p class="text-muted small mb-0">Informasi status siaga DAS/wilayah terkini dan kanal pelaporan warga.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('user/lapor.php')) ?>" class="btn btn-danger btn-sm">
            <i class="bi bi-exclamation-circle me-1"></i>Lapor Genangan / Sampah
        </a>
        <a href="<?= e(url('user/cctv.php')) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-camera-video me-1"></i>Lihat CCTV
        </a>
    </div>
</div>

<?php if (!empty($alertWilayah)): ?>
    <div class="alert alert-danger border-0 shadow-sm d-flex align-items-start gap-3 mb-4" role="alert">
        <i class="bi bi-bell-fill fs-3 flex-shrink-0"></i>
        <div>
            <div class="fw-bold">Peringatan Dini Banjir Aktif</div>
            <div class="small">
                Wilayah berikut berstatus <strong>Siaga / Awas</strong>:
                <?php foreach ($alertWilayah as $idx => $aw): ?>
                    <?= $idx > 0 ? ', ' : '' ?>
                    <strong><?= e($aw['nama_wilayah']) ?> (<?= e($aw['status_siaga']) ?>)</strong>
                <?php endforeach; ?>.
                Harap waspada, pantau kondisi sekitar, dan ikuti arahan petugas BPBD/Diskominfo.
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
    <h2 class="h6 fw-bold mb-0">Status Siaga per Wilayah</h2>
    <div class="d-flex align-items-center gap-2 small">
        <span class="badge bg-secondary-subtle text-secondary">Tinggi Air: Data Simulasi</span>
        <a href="<?= e(url('user/riwayat_laporan.php')) ?>" class="text-decoration-none">
            Laporan saya: <strong><?= $myReportCount ?></strong>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($wilayahList as $w): $meta = status_meta($w['status_siaga']); ?>
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100 border-top border-4 <?= e($meta['border_class']) ?>">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="badge bg-light text-dark border mb-1"><?= e($w['jenis']) ?></span>
                            <h3 class="h6 fw-bold mb-0"><?= e($w['nama_wilayah']) ?></h3>
                            <small class="text-muted"><?= e($w['kecamatan'] ?: 'Bandar Lampung') ?></small>
                        </div>
                        <?= status_badge($w['status_siaga']) ?>
                    </div>

                    <p class="small text-muted mb-3 flex-grow-1">
                        <?= e($w['deskripsi'] ?: $meta['desc']) ?>
                    </p>

                    <div class="p-2 rounded bg-light small mb-3 d-flex justify-content-between align-items-center" data-sensor-wilayah="<?= (int) $w['id'] ?>">
                        <span class="text-muted">Tinggi air (simulasi):</span>
                        <strong class="sensor-level text-dark">Memuat...</strong>
                    </div>

                    <div class="d-flex justify-content-between align-items-center small pt-2 border-top">
                        <span class="text-muted"><i class="bi bi-camera-video me-1"></i><?= (int) $w['jumlah_cctv'] ?> CCTV</span>
                        <div class="d-flex gap-2">
                            <a href="<?= e(url('user/cctv.php?wilayah_id=' . (int) $w['id'])) ?>" class="text-decoration-none">Lihat CCTV</a>
                            <a href="<?= e(url('user/lapor.php?wilayah_id=' . (int) $w['id'])) ?>" class="text-decoration-none text-danger">Lapor</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res = await fetch(<?= json_encode(url('api/sensor_dummy.php')) ?>, { credentials: 'same-origin' });
        const json = await res.json();
        (json.data || []).forEach(item => {
            const box = document.querySelector(`[data-sensor-wilayah="${item.wilayah_id}"] .sensor-level`);
            if (box) {
                box.textContent = `${item.tinggi_air_cm} cm • ${item.curah_hujan_mm_jam} mm/jam`;
            }
        });
    } catch (e) {
        document.querySelectorAll('.sensor-level').forEach(el => { el.textContent = '-'; });
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
