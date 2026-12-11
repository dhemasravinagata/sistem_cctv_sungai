<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

require_guest();

$email = '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $result = attempt_login($email, $password);
        if ($result['ok']) {
            set_flash('success', 'Selamat datang kembali, ' . $result['user']['nama'] . '!');
            redirect_by_role($result['user']);
        }
        $error = $result['error'];
    }
}

$pageTitle = 'Masuk';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="row justify-content-center py-3">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mb-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-water fs-3"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-1">Masuk ke <?= e(APP_NAME) ?></h1>
                    <p class="text-muted small mb-0">Command Center &amp; Portal Pemantauan Warga</p>
                </div>

                <?php if ($error !== null): ?>
                    <div class="alert alert-danger small" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center small">
                    Belum punya akun warga?
                    <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Daftar di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
