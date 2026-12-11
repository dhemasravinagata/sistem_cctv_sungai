<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

require_login(true);

header('Content-Type: application/json; charset=utf-8');

$wilayahId = isset($_GET['wilayah_id']) && $_GET['wilayah_id'] !== '' ? (int) $_GET['wilayah_id'] : null;

$pdo = getPDO();
if ($wilayahId !== null && $wilayahId > 0) {
    $stmt = $pdo->prepare('SELECT id, nama_wilayah, status_siaga FROM wilayah WHERE id = ?');
    $stmt->execute([$wilayahId]);
} else {
    $stmt = $pdo->query('SELECT id, nama_wilayah, status_siaga FROM wilayah ORDER BY id ASC');
}
$wilayahList = $stmt->fetchAll();

// Variasi deterministik berbasis menit agar simulasi terlihat hidup tapi stabil per refresh singkat
$timeBucket = (int) floor(time() / 20);
$results = [];

foreach ($wilayahList as $w) {
    $id = (int) $w['id'];
    $base = match ($w['status_siaga']) {
        'Awas'    => 205,
        'Siaga'   => 165,
        'Waspada' => 128,
        default   => 68,
    };

    $wave = (($id * 17 + $timeBucket * 7) % 35) - 12; // -12 .. +22 cm
    $tinggiAir = max(20, $base + $wave);
    $curahHujan = round(max(0.0, ($tinggiAir - 40) * 0.22 + (($id + $timeBucket) % 9) * 0.6), 1);

    $results[] = [
        'wilayah_id'         => $id,
        'nama_wilayah'       => $w['nama_wilayah'],
        'status_resmi'       => $w['status_siaga'],
        'tinggi_air_cm'      => $tinggiAir,
        'curah_hujan_mm_jam' => $curahHujan,
        'rekomendasi_status' => recommend_status_by_water_level($tinggiAir),
        'is_simulation'      => true,
        'updated_at'         => date('Y-m-d H:i:s'),
    ];
}

echo json_encode([
    'is_simulation' => true,
    'thresholds'    => [
        'Normal'  => '< ' . EWS_THRESHOLD_WASPADA . ' cm',
        'Waspada' => EWS_THRESHOLD_WASPADA . ' - ' . (EWS_THRESHOLD_SIAGA - 1) . ' cm',
        'Siaga'   => EWS_THRESHOLD_SIAGA . ' - ' . (EWS_THRESHOLD_AWAS - 1) . ' cm',
        'Awas'    => '>= ' . EWS_THRESHOLD_AWAS . ' cm',
    ],
    'updated_at' => date('Y-m-d H:i:s'),
    'data'       => $results,
], JSON_UNESCAPED_SLASHES);
