<?php
declare(strict_types=1);

$useLeaflet = $useLeaflet ?? false;
$useHls = $useHls ?? false;
$extraScripts = $extraScripts ?? [];
?>
    </div>
</main>

<footer class="bg-white border-top py-3 mt-auto">
    <div class="container">
        <div class="row align-items-center gy-2 small text-muted">
            <div class="col-md-6">
                <i class="bi bi-camera-video me-1 text-primary"></i>
                Sumber: <strong>CCTV Seribu Wajah, Diskominfo Kota Bandar Lampung</strong>
            </div>
            <div class="col-md-6 text-md-end">
                Proyek demo akademik, Analisis Kota Cerdas, Prodi S1 Sistem Informasi, Universitas Lampung
            </div>
        </div>
    </div>
</footer>

<script>
window.SRM_CONFIG = {
    baseUrl: <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>,
    csrfToken: <?= json_encode(session_status() === PHP_SESSION_ACTIVE ? csrf_token() : '') ?>
};
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($useLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php if ($useHls): ?>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.15/dist/hls.min.js"></script>
<?php endif; ?>
<?php foreach ($extraScripts as $scriptPath): ?>
<script src="<?= e(url($scriptPath)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
