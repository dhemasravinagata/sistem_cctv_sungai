<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

require_role('admin');
$pdo = getPDO();

$q = trim((string) ($_GET['q'] ?? ''));
$jenis = trim((string) ($_GET['jenis'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(w.nama_wilayah LIKE ? OR w.kecamatan LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($jenis, ['DAS', 'Kelurahan', 'Pesisir', 'Ruas Jalan'], true)) {
    $where[] = 'w.jenis = ?';
    $params[] = $jenis;
}
if (in_array($status, ['Normal', 'Waspada', 'Siaga', 'Awas'], true)) {
    $where[] = 'w.status_siaga = ?';
    $params[] = $status;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM wilayah w {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT w.*, COUNT(c.id) AS jumlah_cctv
        FROM wilayah w
        LEFT JOIN cctv c ON c.wilayah_id = w.id
        {$whereSql}
        GROUP BY w.id
        ORDER BY w.id DESC
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Kelola Wilayah CCTV';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kelola Wilayah &amp; Status Siaga</h1>
        <p class="text-muted small mb-0">Master data DAS, Kelurahan, Pesisir, dan Ruas Jalan pemantauan banjir Bandar Lampung.</p>
    </div>
    <a href="<?= e(url('admin/wilayah/create.php')) ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Tambah Wilayah
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Cari Nama / Kecamatan</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="Contoh: Way Kuala">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Jenis Wilayah</label>
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <?php foreach (['DAS', 'Kelurahan', 'Pesisir', 'Ruas Jalan'] as $j): ?>
                        <option value="<?= e($j) ?>" <?= $jenis === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Siaga</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['Normal', 'Waspada', 'Siaga', 'Awas'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/wilayah/index.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nama Wilayah</th>
                    <th>Jenis</th>
                    <th>Kecamatan</th>
                    <th>Koordinat</th>
                    <th>Status Siaga</th>
                    <th class="text-center">Jumlah CCTV</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada data wilayah yang sesuai.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_wilayah']) ?></div>
                                <?php if (!empty($row['deskripsi'])): ?>
                                    <div class="text-muted text-truncate" style="max-width: 260px;"><?= e($row['deskripsi']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($row['jenis']) ?></span></td>
                            <td><?= e($row['kecamatan'] ?: '-') ?></td>
                            <td class="text-muted">
                                <?php if ($row['latitude'] !== null && $row['longitude'] !== null): ?>
                                    <code><?= e($row['latitude']) ?>, <?= e($row['longitude']) ?></code>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge($row['status_siaga']) ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill text-bg-secondary"><?= (int) $row['jumlah_cctv'] ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/wilayah/edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil-square"></i> Ubah
                                </a>
                                <button type="button"
                                        class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteWilayahModal"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-nama="<?= e($row['nama_wilayah']) ?>"
                                        data-cctv="<?= (int) $row['jumlah_cctv'] ?>">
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
            <span class="text-muted">Menampilkan halaman <?= $page ?> dari <?= $totalPages ?> (total <?= $totalRows ?> wilayah)</span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $queryStr = http_build_query(['q' => $q, 'jenis' => $jenis, 'status' => $status, 'page' => $p]); ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(url('admin/wilayah/index.php?' . $queryStr)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="deleteWilayahModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(url('admin/wilayah/delete.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="deleteWilayahId" value="">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Konfirmasi Hapus Wilayah</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body small">
                    <p class="mb-2">Apakah Anda yakin ingin menghapus wilayah <strong id="deleteWilayahNama"></strong>?</p>
                    <div id="deleteWilayahWarn" class="alert alert-warning d-none mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Wilayah ini masih memiliki <strong id="deleteWilayahCctvCount"></strong> penempatan CCTV. Hapus atau pindahkan CCTV terlebih dahulu sebelum menghapus wilayah.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm" id="deleteWilayahSubmit">Ya, Hapus Wilayah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('deleteWilayahModal');
    modal?.addEventListener('show.bs.modal', event => {
        const btn = event.relatedTarget;
        const id = btn.getAttribute('data-id');
        const nama = btn.getAttribute('data-nama');
        const cctvCount = parseInt(btn.getAttribute('data-cctv') || '0', 10);

        document.getElementById('deleteWilayahId').value = id;
        document.getElementById('deleteWilayahNama').textContent = nama;

        const warn = document.getElementById('deleteWilayahWarn');
        const submitBtn = document.getElementById('deleteWilayahSubmit');
        if (cctvCount > 0) {
            document.getElementById('deleteWilayahCctvCount').textContent = String(cctvCount);
            warn.classList.remove('d-none');
            submitBtn.disabled = true;
        } else {
            warn.classList.add('d-none');
            submitBtn.disabled = false;
        }
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
