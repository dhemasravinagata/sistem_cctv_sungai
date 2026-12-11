<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role('user');
$pdo = getPDO();

$wilayahList = $pdo->query('SELECT id, nama_wilayah, jenis, kecamatan, latitude, longitude, status_siaga, deskripsi FROM wilayah ORDER BY nama_wilayah ASC')->fetchAll();

$pageTitle = 'Peta Wilayah Rawan Banjir';
$useLeaflet = true;
$extraScripts = ['assets/js/map.js'];
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Peta Wilayah Rawan Banjir</h1>
        <p class="text-muted small mb-0">Warna marker menunjukkan status siaga resmi di tiap DAS, pesisir, dan ruas jalan Bandar Lampung.</p>
    </div>
    <a href="<?= e(url('user/lapor.php')) ?>" class="btn btn-danger btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Laporkan Kejadian
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-3 align-items-center small">
        <span class="fw-semibold">Legenda Status:</span>
        <?= status_badge('Normal') ?>
        <?= status_badge('Waspada') ?>
        <?= status_badge('Siaga') ?>
        <?= status_badge('Awas') ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-0">
        <div id="wilayahStatusMap" style="height: 440px; width: 100%;"></div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 fw-semibold small">Daftar Titik Pemantauan</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Wilayah</th>
                    <th>Jenis</th>
                    <th>Kecamatan</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($wilayahList as $w): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($w['nama_wilayah']) ?></td>
                        <td><?= e($w['jenis']) ?></td>
                        <td><?= e($w['kecamatan'] ?: '-') ?></td>
                        <td><?= status_badge($w['status_siaga']) ?></td>
                        <td class="text-muted"><?= e($w['deskripsi'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = <?= json_encode($wilayahList, JSON_UNESCAPED_SLASHES) ?>;
    if (window.SRMMap && typeof window.SRMMap.initWilayahMap === 'function') {
        window.SRMMap.initWilayahMap('wilayahStatusMap', data);
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
