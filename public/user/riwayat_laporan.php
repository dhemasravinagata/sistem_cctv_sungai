<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

$user = require_role('user');
$pdo = getPDO();

$stmt = $pdo->prepare(
    'SELECT l.*, w.nama_wilayah
     FROM laporan l
     LEFT JOIN wilayah w ON w.id = l.wilayah_id
     WHERE l.user_id = ?
     ORDER BY l.created_at DESC'
);
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();

$pageTitle = 'Riwayat Laporan Saya';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Riwayat Laporan Saya</h1>
        <p class="text-muted small mb-0">Pantau status verifikasi dan penanganan laporan yang Anda kirimkan.</p>
    </div>
    <a href="<?= e(url('user/lapor.php')) ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Buat Laporan Baru
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>Jenis &amp; Wilayah</th>
                    <th>Deskripsi</th>
                    <th>Foto</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            Anda belum pernah mengirim laporan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-muted text-nowrap"><?= e(format_datetime($row['created_at'])) ?></td>
                            <td>
                                <div class="fw-semibold"><?= $row['jenis'] === 'sampah' ? 'Sampah Liar' : 'Genangan / Banjir' ?></div>
                                <div class="text-muted"><?= e($row['nama_wilayah'] ?? 'Umum / Tanpa Wilayah') ?></div>
                            </td>
                            <td style="max-width: 320px;">
                                <?= e($row['deskripsi']) ?>
                                <?php if ($row['latitude'] !== null && $row['longitude'] !== null): ?>
                                    <div class="text-muted mt-1">
                                        <i class="bi bi-geo-alt"></i> <code><?= e($row['latitude']) ?>, <?= e($row['longitude']) ?></code>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['foto'])): ?>
                                    <a href="<?= e(url('assets/uploads/' . $row['foto'])) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-image"></i> Buka Foto
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= report_status_badge($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
