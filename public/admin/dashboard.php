<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

$admin = require_role('admin');
$pdo = getPDO();

// Handle aksi Human-in-the-Loop: terapkan status siaga rekomendasi dari widget simulasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'apply_status') {
    require_csrf();

    $wilayahId = (int) ($_POST['wilayah_id'] ?? 0);
    $statusBaru = (string) ($_POST['status_baru'] ?? '');
    $catatan = trim((string) ($_POST['catatan'] ?? 'Validasi admin berdasarkan rekomendasi simulasi sensor EWS.'));
    $validStatuses = ['Normal', 'Waspada', 'Siaga', 'Awas'];

    if ($wilayahId > 0 && in_array($statusBaru, $validStatuses, true)) {
        $stmt = $pdo->prepare('SELECT id, nama_wilayah, status_siaga FROM wilayah WHERE id = ? LIMIT 1');
        $stmt->execute([$wilayahId]);
        $wilayah = $stmt->fetch();

        if ($wilayah) {
            $statusLama = $wilayah['status_siaga'];
            if ($statusLama !== $statusBaru) {
                $pdo->beginTransaction();
                try {
                    $upd = $pdo->prepare('UPDATE wilayah SET status_siaga = ? WHERE id = ?');
                    $upd->execute([$statusBaru, $wilayahId]);

                    $log = $pdo->prepare('INSERT INTO log_status_siaga (wilayah_id, status_lama, status_baru, diubah_oleh, catatan) VALUES (?, ?, ?, ?, ?)');
                    $log->execute([$wilayahId, $statusLama, $statusBaru, $admin['id'], mb_substr($catatan, 0, 255)]);
                    $pdo->commit();

                    set_flash('success', "Status siaga {$wilayah['nama_wilayah']} diubah dari {$statusLama} menjadi {$statusBaru} (tercatat di log audit).");
                } catch (Throwable) {
                    $pdo->rollBack();
                    set_flash('danger', 'Gagal memperbarui status siaga.');
                }
            } else {
                set_flash('info', "Status siaga {$wilayah['nama_wilayah']} sudah berada di {$statusBaru}.");
            }
        }
    }
    redirect('admin/dashboard.php');
}

// Ringkasan statistik
$totalWilayah = (int) $pdo->query('SELECT COUNT(*) FROM wilayah')->fetchColumn();
$totalCctvAktif = (int) $pdo->query('SELECT COUNT(*) FROM cctv WHERE is_active = 1')->fetchColumn();
$totalLaporanBaru = (int) $pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'Baru'")->fetchColumn();

$statusCounts = ['Normal' => 0, 'Waspada' => 0, 'Siaga' => 0, 'Awas' => 0];
$rowsStatus = $pdo->query('SELECT status_siaga, COUNT(*) AS jml FROM wilayah GROUP BY status_siaga')->fetchAll();
foreach ($rowsStatus as $r) {
    if (isset($statusCounts[$r['status_siaga']])) {
        $statusCounts[$r['status_siaga']] = (int) $r['jml'];
    }
}

$laporanTerbaru = $pdo->query(
    'SELECT l.*, u.nama AS nama_pelapor, w.nama_wilayah
     FROM laporan l
     INNER JOIN users u ON u.id = l.user_id
     LEFT JOIN wilayah w ON w.id = l.wilayah_id
     ORDER BY l.created_at DESC
     LIMIT 5'
)->fetchAll();

$logTerbaru = $pdo->query(
    'SELECT ls.*, w.nama_wilayah, u.nama AS nama_admin
     FROM log_status_siaga ls
     INNER JOIN wilayah w ON w.id = ls.wilayah_id
     INNER JOIN users u ON u.id = ls.diubah_oleh
     ORDER BY ls.created_at DESC
     LIMIT 6'
)->fetchAll();

$wilayahList = $pdo->query('SELECT id, nama_wilayah, jenis, status_siaga FROM wilayah ORDER BY id ASC')->fetchAll();

$pageTitle = 'Command Center Admin';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Command Center EWS Banjir</h1>
        <p class="text-muted small mb-0">Ringkasan status DAS/wilayah, CCTV aktif, laporan warga, dan validasi Human-in-the-Loop.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('admin/cctv_monitor.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-camera-video me-1"></i>Buka Monitor CCTV
        </a>
        <a href="<?= e(url('admin/wilayah/create.php')) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Tambah Wilayah
        </a>
    </div>
</div>

<!-- Kartu Ringkasan Utama -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Total Wilayah</div>
                        <div class="fs-3 fw-bold"><?= $totalWilayah ?></div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary p-2"><i class="bi bi-geo-alt fs-5"></i></span>
                </div>
                <a href="<?= e(url('admin/wilayah/index.php')) ?>" class="small text-decoration-none">Kelola wilayah &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">CCTV Aktif</div>
                        <div class="fs-3 fw-bold"><?= $totalCctvAktif ?></div>
                    </div>
                    <span class="badge bg-info-subtle text-info p-2"><i class="bi bi-camera-video fs-5"></i></span>
                </div>
                <a href="<?= e(url('admin/cctv/index.php')) ?>" class="small text-decoration-none">Kelola penempatan &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Wilayah Siaga/Awas</div>
                        <div class="fs-3 fw-bold text-danger"><?= $statusCounts['Siaga'] + $statusCounts['Awas'] ?></div>
                    </div>
                    <span class="badge bg-danger-subtle text-danger p-2"><i class="bi bi-exclamation-octagon fs-5"></i></span>
                </div>
                <span class="small text-muted">Siaga: <?= $statusCounts['Siaga'] ?> • Awas: <?= $statusCounts['Awas'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Laporan Baru</div>
                        <div class="fs-3 fw-bold text-warning"><?= $totalLaporanBaru ?></div>
                    </div>
                    <span class="badge bg-warning-subtle text-warning p-2"><i class="bi bi-megaphone fs-5"></i></span>
                </div>
                <a href="<?= e(url('admin/laporan.php')) ?>" class="small text-decoration-none">Verifikasi laporan &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Distribusi Status Siaga -->
<div class="row g-2 mb-4">
    <?php foreach ($statusCounts as $st => $count): $meta = status_meta($st); ?>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 <?= e($meta['border_class']) ?>">
                <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <?= status_badge($st) ?>
                        <div class="small text-muted mt-1"><?= e($count) ?> wilayah</div>
                    </div>
                    <span class="fs-4 fw-bold"><?= $count ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Simulasi Sensor EWS & Human-in-the-Loop -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">
                <i class="bi bi-cpu me-1 text-primary"></i>Simulasi Sensor EWS &amp; Rekomendasi Status (Human-in-the-Loop)
            </h2>
            <small class="text-muted">Data simulasi tinggi muka air &amp; curah hujan. Status resmi hanya berubah jika admin menekan "Terapkan Status".</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-secondary-subtle text-secondary">Data Simulasi</span>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnRefreshSensor">
                <i class="bi bi-arrow-clockwise me-1"></i>Muat Ulang Sensor
            </button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small" id="sensorTable">
            <thead class="table-light">
                <tr>
                    <th>Wilayah</th>
                    <th>Tinggi Air (Simulasi)</th>
                    <th>Curah Hujan (Simulasi)</th>
                    <th>Status Resmi</th>
                    <th>Rekomendasi Sistem</th>
                    <th class="text-end">Validasi Admin</th>
                </tr>
            </thead>
            <tbody id="sensorTableBody">
                <tr>
                    <td colspan="6" class="text-center py-3 text-muted">Memuat data sensor simulasi...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <!-- Laporan Warga Terbaru -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-megaphone me-1 text-warning"></i>Laporan Warga Terbaru</h2>
                <a href="<?= e(url('admin/laporan.php')) ?>" class="btn btn-sm btn-link text-decoration-none">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Pelapor / Wilayah</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($laporanTerbaru)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada laporan warga.</td></tr>
                        <?php else: ?>
                            <?php foreach ($laporanTerbaru as $lap): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($lap['nama_pelapor']) ?></div>
                                        <div class="text-muted"><?= e($lap['nama_wilayah'] ?? 'Umum / Tanpa Wilayah') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= $lap['jenis'] === 'sampah' ? 'Sampah Liar' : 'Genangan' ?>
                                        </span>
                                    </td>
                                    <td><?= report_status_badge($lap['status']) ?></td>
                                    <td class="text-muted"><?= e(format_datetime($lap['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Jejak Audit Perubahan Status Siaga -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-journal-check me-1 text-success"></i>Log Audit Status Siaga (Human-in-the-Loop)</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Wilayah</th>
                            <th>Perubahan</th>
                            <th>Admin</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logTerbaru)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat perubahan status.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logTerbaru as $log): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($log['nama_wilayah']) ?></div>
                                        <?php if (!empty($log['catatan'])): ?>
                                            <div class="text-muted text-truncate" style="max-width: 220px;" title="<?= e($log['catatan']) ?>">
                                                <?= e($log['catatan']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark"><?= e($log['status_lama'] ?? '-') ?></span>
                                        &rarr;
                                        <?= status_badge($log['status_baru']) ?>
                                    </td>
                                    <td><?= e($log['nama_admin']) ?></td>
                                    <td class="text-muted"><?= e(format_datetime($log['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('sensorTableBody');
    const btnRefresh = document.getElementById('btnRefreshSensor');
    const csrfToken = <?= json_encode(csrf_token()) ?>;
    const postUrl = <?= json_encode(url('admin/dashboard.php')) ?>;
    const sensorUrl = <?= json_encode(url('api/sensor_dummy.php')) ?>;

    function badgeHtml(status) {
        const map = {
            'Normal': '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Normal</span>',
            'Waspada': '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill me-1"></i>Waspada</span>',
            'Siaga': '<span class="badge badge-siaga text-white"><i class="bi bi-exclamation-octagon-fill me-1"></i>Siaga</span>',
            'Awas': '<span class="badge bg-danger"><i class="bi bi-bell-fill me-1"></i>Awas</span>'
        };
        return map[status] || status;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    async function loadSensor() {
        try {
            const res = await fetch(sensorUrl, { credentials: 'same-origin' });
            const json = await res.json();
            const rows = json.data || [];
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">Belum ada data wilayah.</td></tr>';
                return;
            }
            tbody.innerHTML = rows.map(row => {
                const differs = row.status_resmi !== row.rekomendasi_status;
                const actionHtml = differs
                    ? `<form method="post" action="${escapeHtml(postUrl)}" class="d-inline">
                           <input type="hidden" name="csrf_token" value="${escapeHtml(csrfToken)}">
                           <input type="hidden" name="action" value="apply_status">
                           <input type="hidden" name="wilayah_id" value="${row.wilayah_id}">
                           <input type="hidden" name="status_baru" value="${escapeHtml(row.rekomendasi_status)}">
                           <input type="hidden" name="catatan" value="Validasi admin dari simulasi sensor (${row.tinggi_air_cm} cm, ${row.curah_hujan_mm_jam} mm/jam).">
                           <button type="submit" class="btn btn-sm btn-primary">Terapkan Status</button>
                       </form>`
                    : `<span class="text-muted"><i class="bi bi-check2-all text-success me-1"></i>Sesuai</span>`;

                return `<tr>
                    <td class="fw-semibold">${escapeHtml(row.nama_wilayah)}</td>
                    <td><strong>${row.tinggi_air_cm} cm</strong> <span class="badge bg-light text-muted border">Simulasi</span></td>
                    <td>${row.curah_hujan_mm_jam} mm/jam</td>
                    <td>${badgeHtml(row.status_resmi)}</td>
                    <td>${badgeHtml(row.rekomendasi_status)}</td>
                    <td class="text-end">${actionHtml}</td>
                </tr>`;
            }).join('');
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-danger">Gagal memuat data simulasi sensor.</td></tr>';
        }
    }

    btnRefresh?.addEventListener('click', loadSensor);
    loadSensor();
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
