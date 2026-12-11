<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

$admin = require_role('admin');
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $targetId = (int) ($_POST['id'] ?? 0);
    $newActive = (int) ($_POST['is_active'] ?? 0) === 1 ? 1 : 0;

    if ($targetId === (int) $admin['id']) {
        set_flash('warning', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
    } elseif ($targetId > 0) {
        $upd = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $upd->execute([$newActive, $targetId]);
        set_flash('success', 'Status akun pengguna berhasil diperbarui.');
    }
    redirect('admin/users.php');
}

$users = $pdo->query('SELECT id, nama, email, role, is_active, created_at FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'Kelola Akun Pengguna';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kelola Akun Pengguna</h1>
        <p class="text-muted small mb-0">Daftar akun warga dan administrator sistem.</p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status Akun</th>
                    <th>Terdaftar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($u['nama']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                <?= e(strtoupper($u['role'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ((int) $u['is_active'] === 1): ?>
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted"><?= e(format_datetime($u['created_at'])) ?></td>
                        <td class="text-end">
                            <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                                <form method="post" action="<?= e(url('admin/users.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <?php if ((int) $u['is_active'] === 1): ?>
                                        <input type="hidden" name="is_active" value="0">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Nonaktifkan</button>
                                    <?php else: ?>
                                        <input type="hidden" name="is_active" value="1">
                                        <button type="submit" class="btn btn-outline-success btn-sm">Aktifkan</button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">Akun aktif saat ini</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
