<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_role('admin');
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $laporanId = (int) ($_POST['id'] ?? 0);
    $statusBaru = (string) ($_POST['status'] ?? '');
    if ($laporanId > 0 && in_array($statusBaru, ['Baru', 'Diverifikasi', 'Ditangani', 'Ditolak'], true)) {
        $upd = $pdo->prepare('UPDATE laporan SET status = ? WHERE id = ?');
        $upd->execute([$statusBaru, $laporanId]);
        set_flash('success', "Status laporan #{$laporanId} diperbarui menjadi {$statusBaru}.");
    } else {
        set_flash('danger', 'Data pembaruan status laporan tidak valid.');
    }
    redirect('admin/laporan.php');
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$jenisFilter = trim((string) ($_GET['jenis'] ?? ''));

$where = [];
$params = [];
if (in_array($statusFilter, ['Baru', 'Diverifikasi', 'Ditangani', 'Ditolak'], true)) {
    $where[] = 'l.status = ?';
    $params[] = $statusFilter;
}
if (in_array($jenisFilter, ['genangan', 'sampah'], true)) {
    $where[] = 'l.jenis = ?';
    $params[] = $jenisFilter;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare(
    "SELECT l.*, u.nama AS nama_pelapor, u.email AS email_pelapor, w.nama_wilayah
     FROM laporan l
     INNER JOIN users u ON u.id = l.user_id
     LEFT JOIN wilayah w ON w.id = l.wilayah_id
     {$whereSql}
     ORDER BY l.created_at DESC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Kelola Laporan Warga';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kelola Laporan Warga</h1>
        <p class="text-muted small mb-0">Verifikasi dan tindak lanjuti laporan genangan maupun tumpukan sampah liar dari warga.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Status Laporan</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['Baru', 'Diverifikasi', 'Ditangani', 'Ditolak'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Jenis Laporan</label>
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <option value="genangan" <?= $jenisFilter === 'genangan' ? 'selected' : '' ?>>Genangan / Banjir</option>
                    <option value="sampah" <?= $jenisFilter === 'sampah' ? 'selected' : '' ?>>Sampah Liar di DAS</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="<?= e(url('admin/laporan.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Waktu &amp; Pelapor</th>
                    <th>Wilayah &amp; Jenis</th>
                    <th>Deskripsi &amp; Lokasi</th>
                    <th>Foto</th>
                    <th>Status</th>
                    <th class="text-end">Ubah Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada laporan warga yang ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_pelapor']) ?></div>
                                <div class="text-muted"><?= e($row['email_pelapor']) ?></div>
                                <div class="text-muted"><?= e(format_datetime($row['created_at'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_wilayah'] ?? 'Umum / Tanpa Wilayah') ?></div>
                                <span class="badge bg-light text-dark border mt-1">
                                    <?= $row['jenis'] === 'sampah' ? 'Sampah Liar' : 'Genangan' ?>
                                </span>
                            </td>
                            <td style="max-width: 280px;">
                                <div><?= e($row['deskripsi']) ?></div>
                                <?php if ($row['latitude'] !== null && $row['longitude'] !== null): ?>
                                    <div class="text-muted mt-1">
                                        <i class="bi bi-geo-alt"></i>
                                        <code><?= e($row['latitude']) ?>, <?= e($row['longitude']) ?></code>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['foto'])): ?>
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#fotoModal"
                                            data-src="<?= e(url('assets/uploads/' . $row['foto'])) ?>">
                                        <i class="bi bi-image"></i> Lihat
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= report_status_badge($row['status']) ?></td>
                            <td class="text-end">
                                <form method="post" action="<?= e(url('admin/laporan.php')) ?>" class="d-inline-flex gap-1 align-items-center">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                        <?php foreach (['Baru', 'Diverifikasi', 'Ditangani', 'Ditolak'] as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="fotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Foto Bukti Laporan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img id="fotoModalImg" src="" alt="Foto laporan warga" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('fotoModal');
    modal?.addEventListener('show.bs.modal', event => {
        const src = event.relatedTarget.getAttribute('data-src');
        document.getElementById('fotoModalImg').setAttribute('src', src);
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
