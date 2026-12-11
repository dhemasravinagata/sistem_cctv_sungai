<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

require_role('admin');
$pdo = getPDO();

$q = trim((string) ($_GET['q'] ?? ''));
$wilayahFilter = (int) ($_GET['wilayah_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(c.nama_cctv LIKE ? OR c.external_id LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($wilayahFilter > 0) {
    $where[] = 'c.wilayah_id = ?';
    $params[] = $wilayahFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM cctv c {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT c.*, w.nama_wilayah, w.status_siaga
        FROM cctv c
        INNER JOIN wilayah w ON w.id = c.wilayah_id
        {$whereSql}
        ORDER BY c.id DESC
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$wilayahList = $pdo->query('SELECT id, nama_wilayah FROM wilayah ORDER BY nama_wilayah ASC')->fetchAll();

$pageTitle = 'Penempatan CCTV';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Penempatan CCTV</h1>
        <p class="text-muted small mb-0">Tautkan kamera dari API Seribu Wajah (atau URL stream manual) ke wilayah pemantauan.</p>
    </div>
    <a href="<?= e(url('admin/cctv/create.php')) ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Tambah / Tautkan CCTV
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Cari Nama / ID Eksternal</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="Contoh: Way Kuala atau SW-DEMO">
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Filter Wilayah</label>
                <select name="wilayah_id" class="form-select form-select-sm">
                    <option value="">Semua Wilayah</option>
                    <?php foreach ($wilayahList as $w): ?>
                        <option value="<?= (int) $w['id'] ?>" <?= $wilayahFilter === (int) $w['id'] ? 'selected' : '' ?>>
                            <?= e($w['nama_wilayah']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/cctv/index.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Kamera CCTV</th>
                    <th>Wilayah</th>
                    <th>Kategori</th>
                    <th>Tipe Stream</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada penempatan CCTV.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_cctv']) ?></div>
                                <div class="text-muted">ID API: <code><?= e($row['external_id'] ?: 'manual') ?></code></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_wilayah']) ?></div>
                                <div><?= status_badge($row['status_siaga']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($row['kategori']) ?></span></td>
                            <td><code><?= e($row['stream_type']) ?></code></td>
                            <td>
                                <?php if ((int) $row['is_active'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/cctv/edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil-square"></i> Ubah
                                </a>
                                <button type="button"
                                        class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteCctvModal"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-nama="<?= e($row['nama_cctv']) ?>">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <span class="text-muted">Halaman <?= $page ?> dari <?= $totalPages ?> (total <?= $totalRows ?> CCTV)</span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $queryStr = http_build_query(['q' => $q, 'wilayah_id' => $wilayahFilter ?: '', 'page' => $p]); ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(url('admin/cctv/index.php?' . $queryStr)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="deleteCctvModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(url('admin/cctv/delete.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="deleteCctvId" value="">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Konfirmasi Hapus CCTV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body small">
                    Apakah Anda yakin ingin menghapus penempatan CCTV <strong id="deleteCctvNama"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('deleteCctvModal');
    modal?.addEventListener('show.bs.modal', event => {
        const btn = event.relatedTarget;
        document.getElementById('deleteCctvId').value = btn.getAttribute('data-id');
        document.getElementById('deleteCctvNama').textContent = btn.getAttribute('data-nama');
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
