<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

$user = require_role('user');
$pdo = getPDO();

$errors = [];
$nama = $user['nama'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
        } else {
            $upd = $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?');
            $upd->execute([$nama, $user['id']]);
            $_SESSION['user']['nama'] = $nama;
            set_flash('success', 'Profil berhasil diperbarui.');
            redirect('user/profil.php');
        }
    } elseif ($action === 'change_password') {
        $oldPass = (string) ($_POST['old_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($oldPass, $row['password_hash'])) {
            $errors[] = 'Password lama tidak sesuai.';
        } elseif (strlen($newPass) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, $user['id']]);
            set_flash('success', 'Password berhasil diubah.');
            redirect('user/profil.php');
        }
    }
}

$pageTitle = 'Profil & Keamanan';
require_once ROOT_PATH . '/includes/header.php';
?>

<h1 class="h3 fw-bold mb-4">Profil Akun</h1>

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
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold py-3">Informasi Dasar</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('user/profil.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="nama" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Profil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold py-3">Ubah Password</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('user/profil.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label for="old_password" class="form-label small fw-semibold">Password Lama</label>
                        <input type="password" class="form-control" id="old_password" name="old_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label small fw-semibold">Password Baru (min. 8 karakter)</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Perbarui Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
