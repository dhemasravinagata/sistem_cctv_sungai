<?php
declare(strict_types=1);

$configuredCaBundle = getenv('SRM_CA_BUNDLE');
if ($configuredCaBundle === false || $configuredCaBundle === '') {
    $iniCaBundle = (string) ini_get('curl.cainfo');
    $phpRoots = [];
    if (defined('PHP_BINARY')) {
        $phpRoots[] = dirname(PHP_BINARY, 4);
    }
    if (defined('PHP_BINDIR')) {
        $phpRoots[] = dirname(PHP_BINDIR, 3);
    }

    $configuredCaBundle = is_file($iniCaBundle) ? $iniCaBundle : '';
    foreach (array_unique($phpRoots) as $phpRoot) {
        $laragonCaBundle = $phpRoot
            . DIRECTORY_SEPARATOR . 'etc'
            . DIRECTORY_SEPARATOR . 'ssl'
            . DIRECTORY_SEPARATOR . 'cacert.pem';
        if (is_file($laragonCaBundle)) {
            $configuredCaBundle = $laragonCaBundle;
            break;
        }
    }
}

/**
 * Konfigurasi integrasi API CCTV Seribu Wajah (Diskominfo Kota Bandar Lampung).
 *
 * Endpoint daftar kamera yang digunakan portal Seribu Wajah.
 */
return [
    'base_url'       => 'https://seribuwajah.bandarlampungkota.go.id',
    'endpoint_list'  => '/local-api/cctvs',
    'endpoint_river' => '', // Kategori sungai tersedia pada endpoint daftar kamera.
    'snapshot_url'   => 'https://api-newseribuwajah.bandarlampungkota.go.id/cctvs/public/{id}/snapshot',
    'http_method'    => 'GET',
    'headers'        => [
        'Accept: application/json, text/plain, */*',
        'Referer: https://seribuwajah.bandarlampungkota.go.id/',
    ],
    'timeout'        => 8,        // detik
    'cache_ttl'      => 60,       // detik, mengurangi beban ke server sumber
    'verify_ssl'     => true,
    'ca_bundle'      => $configuredCaBundle,
    'use_fallback'   => true,     // gunakan data demo lokal bila API tidak terjangkau
    'allowed_proxy_hosts' => [
        'seribuwajah.bandarlampungkota.go.id',
        'api-newseribuwajah.bandarlampungkota.go.id',
        'stream-newseribuwajah.bandarlampungkota.go.id',
    ],
    // Field sesuai respons JSON endpoint /local-api/cctvs.
    'field_map'      => [
        'id'        => 'id',
        'nama'      => 'name',
        'latitude'  => 'latitude',
        'longitude' => 'longitude',
        'stream'    => 'streamUrl',
        'kategori'  => 'category',
    ],
];
