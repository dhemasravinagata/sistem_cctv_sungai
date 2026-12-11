<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

/**
 * Escape HTML untuk mencegah XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Bangun URL absolut relatif terhadap BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $clean;
}

/**
 * Redirect HTTP dan hentikan eksekusi.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Simpan flash message ke session.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_flashes'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

/**
 * Ambil dan hapus semua flash messages dari session.
 */
function get_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['_flashes'])) {
        return [];
    }
    $flashes = $_SESSION['_flashes'];
    unset($_SESSION['_flashes']);
    return $flashes;
}

/**
 * Metadata warna, ikon, dan kelas Bootstrap untuk status siaga.
 */
function status_meta(string $status): array
{
    return match ($status) {
        'Waspada' => [
            'label' => 'Waspada',
            'color' => '#ffc107',
            'badge_class' => 'bg-warning text-dark',
            'border_class' => 'border-warning',
            'icon' => 'bi-exclamation-triangle-fill',
            'desc' => 'Debit air meningkat, tingkatkan kewaspadaan.',
        ],
        'Siaga' => [
            'label' => 'Siaga',
            'color' => '#fd7e14',
            'badge_class' => 'badge-siaga text-white',
            'border_class' => 'border-siaga',
            'icon' => 'bi-exclamation-octagon-fill',
            'desc' => 'Potensi luapan air, siapkan langkah mitigasi.',
        ],
        'Awas' => [
            'label' => 'Awas',
            'color' => '#dc3545',
            'badge_class' => 'bg-danger text-white',
            'border_class' => 'border-danger',
            'icon' => 'bi-bell-fill',
            'desc' => 'Bahaya banjir tinggi, segera evakuasi bila perlu.',
        ],
        default => [
            'label' => 'Normal',
            'color' => '#198754',
            'badge_class' => 'bg-success text-white',
            'border_class' => 'border-success',
            'icon' => 'bi-check-circle-fill',
            'desc' => 'Kondisi aliran air dan drainase terpantau aman.',
        ],
    };
}

/**
 * Render HTML badge status siaga (warna + ikon + teks).
 */
function status_badge(string $status): string
{
    $meta = status_meta($status);
    return sprintf(
        '<span class="badge %s d-inline-flex align-items-center gap-1"><i class="bi %s" aria-hidden="true"></i><span>%s</span></span>',
        e($meta['badge_class']),
        e($meta['icon']),
        e($meta['label'])
    );
}

/**
 * Render HTML badge status laporan warga.
 */
function report_status_badge(string $status): string
{
    $map = [
        'Baru' => ['bg-primary text-white', 'bi-inbox-fill'],
        'Diverifikasi' => ['bg-info text-dark', 'bi-patch-check-fill'],
        'Ditangani' => ['bg-success text-white', 'bi-check2-circle'],
        'Ditolak' => ['bg-secondary text-white', 'bi-x-circle-fill'],
    ];
    [$cls, $icon] = $map[$status] ?? ['bg-secondary text-white', 'bi-question-circle'];
    return sprintf(
        '<span class="badge %s d-inline-flex align-items-center gap-1"><i class="bi %s" aria-hidden="true"></i><span>%s</span></span>',
        e($cls),
        e($icon),
        e($status)
    );
}

/**
 * Validasi koordinat opsional (latitude -90..90, longitude -180..180).
 *
 * @return array{ok:bool, lat:?float, lng:?float, error:?string}
 */
function validate_coordinates(?string $latRaw, ?string $lngRaw): array
{
    $latStr = trim((string) $latRaw);
    $lngStr = trim((string) $lngRaw);

    if ($latStr === '' && $lngStr === '') {
        return ['ok' => true, 'lat' => null, 'lng' => null, 'error' => null];
    }

    if ($latStr === '' || $lngStr === '') {
        return ['ok' => false, 'lat' => null, 'lng' => null, 'error' => 'Latitude dan longitude harus diisi keduanya atau dikosongkan keduanya.'];
    }

    if (!is_numeric($latStr) || !is_numeric($lngStr)) {
        return ['ok' => false, 'lat' => null, 'lng' => null, 'error' => 'Format koordinat harus berupa angka desimal.'];
    }

    $lat = (float) $latStr;
    $lng = (float) $lngStr;

    if ($lat < -90.0 || $lat > 90.0) {
        return ['ok' => false, 'lat' => null, 'lng' => null, 'error' => 'Latitude harus berada di antara -90 dan 90.'];
    }
    if ($lng < -180.0 || $lng > 180.0) {
        return ['ok' => false, 'lat' => null, 'lng' => null, 'error' => 'Longitude harus berada di antara -180 dan 180.'];
    }

    return ['ok' => true, 'lat' => round($lat, 7), 'lng' => round($lng, 7), 'error' => null];
}

/**
 * Upload foto laporan warga secara aman (finfo MIME check, maks 2MB, nama acak).
 *
 * @return array{ok:bool, filename:?string, error:?string}
 */
function upload_report_photo(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal mengunggah file foto.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Berkas upload tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMime[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMime[$mime];
    $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Tidak dapat menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

/**
 * Rekomendasi status siaga berdasarkan tinggi air simulasi (cm).
 */
function recommend_status_by_water_level(int $cm): string
{
    if ($cm >= EWS_THRESHOLD_AWAS) {
        return 'Awas';
    }
    if ($cm >= EWS_THRESHOLD_SIAGA) {
        return 'Siaga';
    }
    if ($cm >= EWS_THRESHOLD_WASPADA) {
        return 'Waspada';
    }
    return 'Normal';
}

/**
 * Format timestamp menjadi tampilan lokal yang ringkas.
 */
function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d M Y H:i', $ts) . ' WIB' : e($datetime);
}

/**
 * Tandai item navbar aktif.
 */
function is_active_nav(string $needle): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return str_contains($script, $needle) ? 'active' : '';
}
