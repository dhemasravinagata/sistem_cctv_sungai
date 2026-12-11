<?php
declare(strict_types=1);

/**
 * Header layout bersama.
 * Variabel opsional yang dapat disetel halaman pemanggil:
 * - string $pageTitle
 * - bool $useLeaflet
 * - bool $useHls
 * - array $extraScripts
 */
$pageTitle = $pageTitle ?? APP_NAME;
$useLeaflet = $useLeaflet ?? false;
$useHls = $useHls ?? false;
$user = current_user();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?php if ($useLeaflet): ?>
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= e(url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary-dark shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="<?= e(url($user ? ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php') : 'index.php')) ?>">
            <i class="bi bi-water fs-4 text-info"></i>
            <span class="d-flex flex-column lh-1">
                <span><?= e(APP_NAME) ?></span>
                <small class="fw-normal text-white-50" style="font-size: 0.68rem;">EWS Banjir Bandar Lampung</small>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/admin/dashboard.php') ?>" href="<?= e(url('admin/dashboard.php')) ?>">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/admin/cctv_monitor.php') ?>" href="<?= e(url('admin/cctv_monitor.php')) ?>">
                            <i class="bi bi-camera-video me-1"></i>Monitor CCTV
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/admin/wilayah/') ?>" href="<?= e(url('admin/wilayah/index.php')) ?>">
                            <i class="bi bi-geo-alt me-1"></i>Wilayah
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/admin/cctv/') ?>" href="<?= e(url('admin/cctv/index.php')) ?>">
                            <i class="bi bi-hdd-network me-1"></i>Penempatan CCTV
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/admin/laporan.php') ?>" href="<?= e(url('admin/laporan.php')) ?>">
                            <i class="bi bi-megaphone me-1"></i>Laporan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/admin/users.php') ?>" href="<?= e(url('admin/users.php')) ?>">
                            <i class="bi bi-people me-1"></i>Pengguna
                        </a>
                    </li>
                <?php elseif ($user && $user['role'] === 'user'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/user/dashboard.php') ?>" href="<?= e(url('user/dashboard.php')) ?>">
                            <i class="bi bi-house-door me-1"></i>Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/user/cctv.php') ?>" href="<?= e(url('user/cctv.php')) ?>">
                            <i class="bi bi-camera-video me-1"></i>CCTV
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/user/peta.php') ?>" href="<?= e(url('user/peta.php')) ?>">
                            <i class="bi bi-map me-1"></i>Peta
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/user/lapor.php') ?>" href="<?= e(url('user/lapor.php')) ?>">
                            <i class="bi bi-exclamation-circle me-1"></i>Lapor
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/user/riwayat_laporan.php') ?>" href="<?= e(url('user/riwayat_laporan.php')) ?>">
                            <i class="bi bi-clock-history me-1"></i>Riwayat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active_nav('/user/profil.php') ?>" href="<?= e(url('user/profil.php')) ?>">
                            <i class="bi bi-person-circle me-1"></i>Profil
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($user): ?>
                    <span class="badge bg-info text-dark d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi <?= $user['role'] === 'admin' ? 'bi-shield-lock-fill' : 'bi-person-fill' ?>"></i>
                        <?= e($user['nama']) ?> (<?= e(strtoupper($user['role'])) ?>)
                    </span>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('login.php')) ?>">Masuk</a>
                    <a class="btn btn-info btn-sm text-dark fw-semibold" href="<?= e(url('register.php')) ?>">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if (APP_DEMO_MODE): ?>
<div class="bg-warning-subtle border-bottom border-warning-subtle py-1">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-dark">
        <span>
            <i class="bi bi-info-circle-fill text-warning me-1"></i>
            <strong>Mode Demo:</strong> Feed CCTV berasal dari portal Seribu Wajah (bukan kamera sungai khusus) &amp; data tinggi air merupakan simulasi.
        </span>
        <span class="badge text-bg-dark">Demo Akademik</span>
    </div>
</div>
<?php endif; ?>

<main class="flex-grow-1 py-4">
    <div class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endforeach; ?>
