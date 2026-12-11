<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

/**
 * Adapter integrasi API CCTV Seribu Wajah (Diskominfo Kota Bandar Lampung).
 * Mendukung cache JSON lokal, normalisasi field, deteksi tipe stream, dan fallback demo offline.
 */
class SeribuWajahClient
{
    private array $config;
    private string $cacheDir;
    private string $lastSource = 'fallback';

    public function __construct(?array $config = null, ?string $cacheDir = null)
    {
        $this->config = $config ?? require ROOT_PATH . '/config/seribuwajah.php';
        $this->cacheDir = $cacheDir ?? (ROOT_PATH . DIRECTORY_SEPARATOR . 'cache');
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Sumber data pada pemanggilan terakhir: 'live' | 'cache' | 'fallback'.
     */
    public function getLastSource(): string
    {
        return $this->lastSource;
    }

    /**
     * Ambil daftar CCTV, opsional filter kategori.
     */
    public function getCctvList(?string $kategori = null, bool $refresh = false): array
    {
        $endpoint = (string) ($this->config['endpoint_list'] ?? '');
        $items = $this->fetchAndNormalize($endpoint, 'all', $refresh);

        if ($kategori !== null && $kategori !== '') {
            $needle = strtolower(trim($kategori));
            $items = array_values(array_filter(
                $items,
                static fn(array $item): bool => strtolower((string) ($item['kategori'] ?? '')) === $needle
            ));
        }

        return $items;
    }

    /**
     * Ambil daftar CCTV kategori sungai ("Wajah Sungai").
     * Bila endpoint khusus sungai tidak tersedia, filter kategori dari daftar umum.
     */
    public function getRiverCctv(bool $refresh = false): array
    {
        $riverEndpoint = (string) ($this->config['endpoint_river'] ?? '');
        if ($riverEndpoint !== '' && !str_contains($riverEndpoint, 'ISI_ENDPOINT')) {
            $items = $this->fetchAndNormalize($riverEndpoint, 'river', $refresh);
            if (!empty($items)) {
                return $items;
            }
        }

        $all = $this->getCctvList(null, $refresh);
        $riverOnly = array_values(array_filter(
            $all,
            static fn(array $item): bool => strtolower((string) ($item['kategori'] ?? '')) === 'sungai'
        ));

        return $riverOnly;
    }

    /**
     * Ambil detail satu kamera berdasarkan external_id.
     */
    public function getCctvById(string $id): ?array
    {
        foreach ($this->getCctvList() as $item) {
            if ((string) $item['external_id'] === $id) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Normalisasi record JSON mentah dari API ke struktur internal aplikasi.
     */
    public function normalize(array $raw): array
    {
        $map = $this->config['field_map'] ?? [];

        $idKey = $map['id'] ?? 'id';
        $namaKey = $map['nama'] ?? 'name';
        $latKey = $map['latitude'] ?? 'lat';
        $lngKey = $map['longitude'] ?? 'lng';
        $streamKey = $map['stream'] ?? 'stream_url';
        $kategoriKey = $map['kategori'] ?? 'category';

        $streamUrl = trim((string) ($raw[$streamKey] ?? $raw['streamUrl'] ?? $raw['stream_url'] ?? $raw['url'] ?? ''));
        $lat = $raw[$latKey] ?? $raw['latitude'] ?? null;
        $lng = $raw[$lngKey] ?? $raw['longitude'] ?? null;
        $externalId = (string) ($raw[$idKey] ?? $raw['external_id'] ?? md5(json_encode($raw) ?: ''));
        $kelurahan = is_array($raw['kelurahan'] ?? null) ? $raw['kelurahan'] : [];
        $kecamatan = is_array($kelurahan['kecamatan'] ?? null) ? $kelurahan['kecamatan'] : [];
        $snapshotTemplate = (string) ($this->config['snapshot_url'] ?? '');

        return [
            'external_id' => $externalId,
            'nama'        => trim((string) ($raw[$namaKey] ?? $raw['nama'] ?? 'Kamera Tanpa Nama')),
            'latitude'    => is_numeric($lat) ? (float) $lat : null,
            'longitude'   => is_numeric($lng) ? (float) $lng : null,
            'stream_url'  => $streamUrl,
            'stream_type' => $this->detectStreamType($streamUrl),
            'kategori'    => trim((string) ($raw[$kategoriKey] ?? $raw['kategori'] ?? 'lainnya')) ?: 'lainnya',
            'snapshot_url' => $snapshotTemplate !== '' && $externalId !== ''
                ? str_replace('{id}', rawurlencode($externalId), $snapshotTemplate)
                : '',
            'status'       => strtolower(trim((string) ($raw['status'] ?? 'unknown'))),
            'alamat'       => trim((string) ($raw['address'] ?? $raw['alamat'] ?? '')),
            'kelurahan'    => trim((string) ($kelurahan['name'] ?? $raw['kelurahan_name'] ?? '')),
            'kecamatan'    => trim((string) ($kecamatan['name'] ?? $raw['kecamatan_name'] ?? '')),
            'updated_at'   => trim((string) ($raw['updatedAt'] ?? $raw['updated_at'] ?? '')),
        ];
    }

    /**
     * Deteksi otomatis tipe stream dari ekstensi URL.
     */
    public function detectStreamType(string $url): string
    {
        if ($url === '') {
            return 'iframe';
        }

        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        if (str_ends_with($path, '.m3u8')) {
            return 'hls';
        }
        if (str_ends_with($path, '.mjpg') || str_ends_with($path, '.mjpeg')) {
            return 'mjpeg';
        }
        if (
            str_ends_with($path, '.jpg')
            || str_ends_with($path, '.jpeg')
            || str_ends_with($path, '.png')
            || str_ends_with($path, '.webp')
            || str_ends_with($path, '.svg')
        ) {
            return 'snapshot';
        }
        return 'iframe';
    }

    private function fetchAndNormalize(string $endpoint, string $cacheKey, bool $refresh = false): array
    {
        $ttl = max(0, (int) ($this->config['cache_ttl'] ?? 60));
        $cacheFile = $this->cacheDir . DIRECTORY_SEPARATOR . 'seribuwajah_' . preg_replace('/[^a-z0-9_-]/i', '_', $cacheKey) . '.json';

        if (!$refresh && $ttl > 0 && is_file($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached)) {
                $this->lastSource = 'cache';
                return $cached;
            }
        }

        $isConfigured = $endpoint !== '' && !str_contains($endpoint, 'ISI_ENDPOINT');
        if ($isConfigured && function_exists('curl_init')) {
            $rawRows = $this->requestEndpoint($endpoint);
            if ($rawRows !== null) {
                $visibleRows = array_filter(
                    $rawRows,
                    static fn(array $row): bool => !filter_var($row['isHidden'] ?? $row['is_hidden'] ?? false, FILTER_VALIDATE_BOOLEAN)
                );
                $normalized = array_map([$this, 'normalize'], $visibleRows);
                if (!empty($normalized)) {
                    $saved = file_put_contents($cacheFile, json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
                    if ($saved === false) {
                        error_log('Seribu Wajah: gagal menulis cache CCTV ke ' . $cacheFile);
                    }
                    $this->lastSource = 'live';
                    return $normalized;
                }
            } elseif ($isConfigured) {
                error_log('Seribu Wajah: ekstensi cURL PHP tidak tersedia.');
            }
        }

        if (!empty($this->config['use_fallback'])) {
            $this->lastSource = 'fallback';
            return $this->getFallbackCameras();
        }

        $this->lastSource = 'live';
        return [];
    }

    private function requestEndpoint(string $endpoint): ?array
    {
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        $url = str_starts_with($endpoint, 'http://') || str_starts_with($endpoint, 'https://')
            ? $endpoint
            : $baseUrl . '/' . ltrim($endpoint, '/');

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        $timeout = max(2, (int) ($this->config['timeout'] ?? 8));
        $headers = is_array($this->config['headers'] ?? null) ? $this->config['headers'] : [];
        $verifySsl = (bool) ($this->config['verify_ssl'] ?? true);
        $caBundle = (string) ($this->config['ca_bundle'] ?? '');
        if ($caBundle !== '' && !is_file($caBundle)) {
            error_log('Seribu Wajah: berkas CA bundle tidak ditemukan: ' . $caBundle);
            curl_close($ch);
            return null;
        }

        $curlOptions = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT      => 'SmartRiverMonitor-Demo/1.0 (Unila Academic Prototype)',
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ];
        if ($caBundle !== '') {
            $curlOptions[CURLOPT_CAINFO] = $caBundle;
        }
        curl_setopt_array($ch, $curlOptions);

        if (strtoupper((string) ($this->config['http_method'] ?? 'GET')) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
        }

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($errno !== 0 || $body === false || $status < 200 || $status >= 300) {
            error_log(sprintf('Seribu Wajah: request gagal (HTTP %d, cURL %d): %s', $status, $errno, $error));
            return null;
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            error_log('Seribu Wajah: respons endpoint bukan JSON yang valid.');
            return null;
        }

        // Beberapa API membungkus array di key 'data', 'items', atau 'results'
        if (isset($decoded['data']) && is_array($decoded['data'])) {
            $decoded = $decoded['data'];
        } elseif (isset($decoded['items']) && is_array($decoded['items'])) {
            $decoded = $decoded['items'];
        } elseif (isset($decoded['results']) && is_array($decoded['results'])) {
            $decoded = $decoded['results'];
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /**
     * Data CCTV dummy untuk mode offline/demo bila API sumber tidak tersedia.
     */
    private function getFallbackCameras(): array
    {
        $dummies = [
            [
                'external_id' => 'SW-DEMO-01',
                'nama'        => 'Kamera Jembatan Way Kuala (Demo)',
                'latitude'    => -5.4481000,
                'longitude'   => 105.2639000,
                'stream_url'  => 'assets/img/cctv-demo-1.svg',
                'stream_type' => 'snapshot',
                'kategori'    => 'sungai',
            ],
            [
                'external_id' => 'SW-DEMO-02',
                'nama'        => 'Kamera Hilir Way Lunik (Demo)',
                'latitude'    => -5.4631000,
                'longitude'   => 105.3179000,
                'stream_url'  => 'assets/img/cctv-demo-2.svg',
                'stream_type' => 'snapshot',
                'kategori'    => 'sungai',
            ],
            [
                'external_id' => 'SW-DEMO-03',
                'nama'        => 'Kamera Pintu Air Way Simpur (Demo)',
                'latitude'    => -5.4175000,
                'longitude'   => 105.2581000,
                'stream_url'  => 'assets/img/cctv-demo-3.svg',
                'stream_type' => 'snapshot',
                'kategori'    => 'sungai',
            ],
            [
                'external_id' => 'SW-DEMO-04',
                'nama'        => 'Kamera Muara Gudang Lelang (Demo)',
                'latitude'    => -5.4565000,
                'longitude'   => 105.2770000,
                'stream_url'  => 'assets/img/cctv-demo-4.svg',
                'stream_type' => 'snapshot',
                'kategori'    => 'pesisir',
            ],
            [
                'external_id' => 'SW-DEMO-05',
                'nama'        => 'Kamera Tugu Adipura (Seribu Wajah Demo)',
                'latitude'    => -5.4216000,
                'longitude'   => 105.2589000,
                'stream_url'  => 'assets/img/cctv-demo-5.svg',
                'stream_type' => 'snapshot',
                'kategori'    => 'lainnya',
            ],
            [
                'external_id' => 'SW-DEMO-06',
                'nama'        => 'Kamera Simpang Sukaraja (Seribu Wajah Demo)',
                'latitude'    => -5.4522000,
                'longitude'   => 105.2794000,
                'stream_url'  => 'assets/img/cctv-demo-1.svg',
                'stream_type' => 'snapshot',
                'kategori'    => 'sungai',
            ],
        ];

        return $dummies;
    }
}
