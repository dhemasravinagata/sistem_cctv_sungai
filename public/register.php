<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

require_guest();

$nama = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $nama = trim((string) ($_POST['nama'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = getPDO();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $insert = $pdo->prepare('INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
            $insert->execute([$nama, $email, $hash, 'user']);

            set_flash('success', 'Pendaftaran berhasil! Silakan login dengan akun baru Anda.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'Daftar Akun Warga';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="row justify-content-center py-3">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <h1 class="h4 fw-bold mb-1">Daftar Akun Warga</h1>
                    <p class="text-muted small mb-0">Pantau status banjir &amp; laporkan genangan atau sampah liar</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small" role="alert">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('register.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="nama" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?= e($email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password (min. 8 karakter)</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirm" class="form-label small fw-semibold">Konfirmasi Password</label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-person-plus me-1"></i>Daftar Sekarang
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center small">
                    Sudah punya akun?
                    <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
