<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = current_user();
if ($user !== null) {
    redirect_by_role($user);
}

$pageTitle = 'Beranda';
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="row align-items-center gy-4 py-3">
    <div class="col-lg-7">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-3 px-3 py-2">
            <i class="bi bi-broadcast me-1"></i> Application Layer Prototype • Bandar Lampung
        </span>
        <h1 class="display-6 fw-bold text-dark mb-3">
            Smart River Monitor
        </h1>
        <p class="lead text-muted mb-4">
            Prototipe Sistem Peringatan Dini Banjir (EWS) dan Pemantauan Sampah Daerah Aliran Sungai (DAS)
            terintegrasi dengan portal CCTV <strong>Seribu Wajah</strong> Kota Bandar Lampung.
        </p>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="<?= e(url('login.php')) ?>" class="btn btn-primary btn-lg px-4">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Sistem
            </a>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-outline-primary btn-lg px-4">
                <i class="bi bi-person-plus me-2"></i>Daftar Akun Warga
            </a>
        </div>

        <div class="row g-3 small">
            <div class="col-sm-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <i class="bi bi-camera-video text-primary fs-4 mb-2 d-block"></i>
                        <div class="fw-semibold">Integrasi CCTV</div>
                        <div class="text-muted">Pemantauan visual aliran sungai &amp; titik kota via adapter Seribu Wajah.</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <i class="bi bi-shield-check text-success fs-4 mb-2 d-block"></i>
                        <div class="fw-semibold">Human-in-the-Loop</div>
                        <div class="text-muted">Sistem memberi rekomendasi siaga, admin memvalidasi status resmi.</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <i class="bi bi-megaphone text-warning fs-4 mb-2 d-block"></i>
                        <div class="fw-semibold">Partisipasi Warga</div>
                        <div class="text-muted">Pelaporan cepat genangan &amp; sampah liar lengkap dengan foto dan lokasi.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold py-3">
                <i class="bi bi-info-square me-2 text-primary"></i>Informasi Akun Demo
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Gunakan akun berikut untuk menguji peran <strong>Admin (Command Center)</strong> maupun <strong>Warga</strong>:
                </p>
                <div class="p-3 rounded bg-light border mb-3 small">
                    <div class="fw-bold text-primary mb-1"><i class="bi bi-shield-lock me-1"></i>Role Admin</div>
                    <div>Email: <code>admin@demo.local</code></div>
                    <div>Password: <code>Admin#12345</code></div>
                </div>
                <div class="p-3 rounded bg-light border mb-3 small">
                    <div class="fw-bold text-success mb-1"><i class="bi bi-person me-1"></i>Role User (Warga)</div>
                    <div>Email: <code>warga@demo.local</code></div>
                    <div>Password: <code>Warga#12345</code></div>
                </div>
                <div class="alert alert-info small mb-0">
                    <i class="bi bi-shield-exclamation me-1"></i>
                    Demi privasi (UU PDP), prototipe ini <strong>tidak</strong> menyertakan fitur face recognition.
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
