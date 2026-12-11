<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_login(true);

function resolve_hls_uri(string $uri, string $baseUrl): string
{
    $uri = trim($uri);
    if ($uri === '' || preg_match('#^https?://#i', $uri)) {
        return $uri;
    }

    $base = parse_url($baseUrl);
    if (!is_array($base) || empty($base['scheme']) || empty($base['host'])) {
        return '';
    }
    $origin = $base['scheme'] . '://' . $base['host'];
    if (isset($base['port'])) {
        $origin .= ':' . $base['port'];
    }

    if (str_starts_with($uri, '//')) {
        return $base['scheme'] . ':' . $uri;
    }
    if (str_starts_with($uri, '/')) {
        return $origin . $uri;
    }
    if (str_starts_with($uri, '?')) {
        return $origin . (string) ($base['path'] ?? '/') . $uri;
    }

    $basePath = (string) ($base['path'] ?? '/');
    $directory = substr($basePath, 0, (int) strrpos($basePath, '/') + 1);
    return $origin . $directory . $uri;
}

function proxy_hls_uri(string $uri): string
{
    if ($uri === '' || !preg_match('#^https?://#i', $uri)) {
        return $uri;
    }
    return url('api/stream.php?url=' . rawurlencode($uri));
}

function rewrite_hls_playlist(string $body, string $baseUrl): string
{
    $body = preg_replace_callback(
        '/URI="([^"]+)"/',
        static function (array $matches) use ($baseUrl): string {
            $resolved = resolve_hls_uri($matches[1], $baseUrl);
            return 'URI="' . proxy_hls_uri($resolved) . '"';
        },
        $body
    ) ?? $body;

    $lines = preg_split('/\r\n|\n|\r/', $body) ?: [];
    foreach ($lines as &$line) {
        $trimmed = trim($line);
        if ($trimmed !== '' && !str_starts_with($trimmed, '#')) {
            $line = proxy_hls_uri(resolve_hls_uri($trimmed, $baseUrl));
        }
    }
    unset($line);

    return implode("\n", $lines);
}

$targetUrl = trim((string) ($_GET['url'] ?? ''));
if ($targetUrl === '') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Parameter url wajib diisi.']);
    exit;
}

$parts = parse_url($targetUrl);
$scheme = strtolower((string) ($parts['scheme'] ?? ''));
$host = strtolower((string) ($parts['host'] ?? ''));
$port = (int) ($parts['port'] ?? 443);

$config = require ROOT_PATH . '/config/seribuwajah.php';
$allowedHosts = array_map('strtolower', $config['allowed_proxy_hosts'] ?? ['seribuwajah.bandarlampungkota.go.id']);

if ($scheme !== 'https' || $port !== 443 || !in_array($host, $allowedHosts, true)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Host target tidak termasuk whitelist proxy.']);
    exit;
}

// Cegah SSRF ke IP privat/lokal
$resolvedIp = gethostbyname($host);
if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Alamat IP target tidak diizinkan.']);
    exit;
}

if (!function_exists('curl_init')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    error_log('Seribu Wajah stream proxy: ekstensi cURL PHP tidak tersedia.');
    echo json_encode(['error' => 'Proxy stream membutuhkan ekstensi cURL PHP.']);
    exit;
}

$caBundle = (string) ($config['ca_bundle'] ?? '');
if ($caBundle !== '' && !is_file($caBundle)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    error_log('Seribu Wajah stream proxy: berkas CA bundle tidak ditemukan: ' . $caBundle);
    echo json_encode(['error' => 'Konfigurasi sertifikat TLS tidak valid.']);
    exit;
}

$ch = curl_init($targetUrl);
$timeout = max(2, (int) ($config['timeout'] ?? 8));
$verifySsl = (bool) ($config['verify_ssl'] ?? true);

$curlOptions = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => $timeout,
    CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    CURLOPT_USERAGENT      => 'SmartRiverMonitor-Demo/1.0 (Unila Academic Prototype)',
    CURLOPT_REFERER        => 'https://seribuwajah.bandarlampungkota.go.id/',
    CURLOPT_SSL_VERIFYPEER => $verifySsl,
    CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
];
if ($caBundle !== '') {
    $curlOptions[CURLOPT_CAINFO] = $caBundle;
}
curl_setopt_array($ch, $curlOptions);

$body = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'application/octet-stream');
$curlError = curl_error($ch);
$curlErrno = curl_errno($ch);
curl_close($ch);

if ($body === false || $status < 200 || $status >= 300) {
    http_response_code(502);
    header('Content-Type: application/json; charset=utf-8');
    error_log(sprintf('Seribu Wajah stream proxy: request gagal (HTTP %d, cURL %d): %s', $status, $curlErrno, $curlError));
    echo json_encode(['error' => 'Gagal memuat stream dari sumber.']);
    exit;
}

$mimeBase = strtolower(trim(explode(';', $contentType)[0]));
$path = strtolower((string) parse_url($targetUrl, PHP_URL_PATH));
$isHlsPlaylist = str_ends_with($path, '.m3u8')
    || in_array($mimeBase, ['application/vnd.apple.mpegurl', 'application/x-mpegurl', 'audio/mpegurl', 'audio/x-mpegurl'], true);
$allowedMimes = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/svg+xml',
    'application/vnd.apple.mpegurl',
    'application/x-mpegurl',
    'audio/mpegurl',
    'audio/x-mpegurl',
    'video/mp2t',
    'multipart/x-mixed-replace',
    'application/octet-stream',
    'text/plain',
    'video/mp4',
    'video/iso.segment',
];

if (!$isHlsPlaylist && !in_array($mimeBase, $allowedMimes, true)) {
    http_response_code(415);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Tipe konten stream tidak didukung oleh proxy.']);
    exit;
}

header('Content-Type: ' . ($isHlsPlaylist ? 'application/vnd.apple.mpegurl' : $contentType));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');
echo $isHlsPlaylist ? rewrite_hls_playlist($body, $targetUrl) : $body;
