<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/services/SeribuWajahClient.php';

$user = require_login(true);

header('Content-Type: application/json; charset=utf-8');

$mode = $_GET['mode'] ?? 'db';
$kategori = isset($_GET['kategori']) ? trim((string) $_GET['kategori']) : null;
$wilayahId = isset($_GET['wilayah_id']) && $_GET['wilayah_id'] !== '' ? (int) $_GET['wilayah_id'] : null;

$client = new SeribuWajahClient();

if ($mode === 'api') {
    $refresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';
    $items = ($kategori === 'sungai')
        ? $client->getRiverCctv($refresh)
        : $client->getCctvList($kategori ?: null, $refresh);

    foreach ($items as &$item) {
        $stream = (string) ($item['stream_url'] ?? '');
        if ($stream !== '' && !str_starts_with($stream, 'http://') && !str_starts_with($stream, 'https://')) {
            $item['stream_url'] = url($stream);
        }
    }
    unset($item);

    echo json_encode([
        'source' => $client->getLastSource(),
        'data'   => $items,
    ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Mode default ('db'): ambil penempatan CCTV aktif dari database lokal
$pdo = getPDO();
$sql = 'SELECT c.id, c.wilayah_id, c.external_id, c.nama_cctv, c.kategori, c.stream_url, c.stream_type,
               c.latitude, c.longitude, c.is_active,
               w.nama_wilayah, w.jenis AS jenis_wilayah, w.kecamatan, w.status_siaga,
               COALESCE(c.latitude, w.latitude) AS map_lat,
               COALESCE(c.longitude, w.longitude) AS map_lng
        FROM cctv c
        INNER JOIN wilayah w ON w.id = c.wilayah_id
        WHERE c.is_active = 1';

$params = [];
if ($wilayahId !== null && $wilayahId > 0) {
    $sql .= ' AND c.wilayah_id = ?';
    $params[] = $wilayahId;
}
if ($kategori !== null && $kategori !== '') {
    $sql .= ' AND LOWER(c.kategori) = ?';
    $params[] = strtolower($kategori);
}
$sql .= ' ORDER BY w.status_siaga DESC, c.id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$hasDemoLocal = false;
$data = [];
foreach ($rows as $row) {
    $stream = (string) ($row['stream_url'] ?? '');
    if ($stream !== '' && !str_starts_with($stream, 'http://') && !str_starts_with($stream, 'https://')) {
        $hasDemoLocal = true;
        $stream = url($stream);
    }
    $data[] = [
        'id'           => (int) $row['id'],
        'wilayah_id'   => (int) $row['wilayah_id'],
        'nama_wilayah' => $row['nama_wilayah'],
        'status_siaga' => $row['status_siaga'],
        'external_id'  => $row['external_id'],
        'nama'         => $row['nama_cctv'],
        'kategori'     => $row['kategori'],
        'stream_url'   => $stream,
        'stream_type'  => $row['stream_type'],
        'latitude'     => $row['map_lat'] !== null ? (float) $row['map_lat'] : null,
        'longitude'    => $row['map_lng'] !== null ? (float) $row['map_lng'] : null,
    ];
}

echo json_encode([
    'source' => $hasDemoLocal ? 'fallback' : 'local',
    'data'   => $data,
], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
