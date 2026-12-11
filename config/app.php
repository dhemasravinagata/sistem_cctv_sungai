<?php
declare(strict_types=1);

/**
 * Konfigurasi utama aplikasi Smart River Monitor.
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
}

/**
 * Deteksi otomatis BASE_URL berdasarkan posisi SCRIPT_FILENAME terhadap PUBLIC_PATH.
 * Dapat ditimpa manual dengan mengisi string non-null pada $manualBaseUrl (mis. '/SmartCityUAP/public').
 */
$manualBaseUrl = null;

if (!defined('BASE_URL')) {
    if ($manualBaseUrl !== null) {
        define('BASE_URL', rtrim($manualBaseUrl, '/'));
    } elseif (PHP_SAPI === 'cli') {
        define('BASE_URL', '');
    } else {
        $publicReal = str_replace('\\', '/', (string) realpath(PUBLIC_PATH));
        $scriptReal = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

        $baseUrl = '';
        if ($publicReal !== '' && $scriptReal !== '' && str_starts_with($scriptReal, $publicReal)) {
            $relativeScript = substr($scriptReal, strlen($publicReal));
            if ($relativeScript !== false && $relativeScript !== '' && str_ends_with($scriptName, $relativeScript)) {
                $baseUrl = substr($scriptName, 0, strlen($scriptName) - strlen($relativeScript));
            }
        }
        define('BASE_URL', rtrim((string) $baseUrl, '/'));
    }
}

define('APP_NAME', 'Smart River Monitor');
define('APP_SUBTITLE', 'Demo Early Warning System Banjir Kota Bandar Lampung');
define('APP_DEMO_MODE', true);
define('APP_TIMEZONE', 'Asia/Jakarta');

date_default_timezone_set(APP_TIMEZONE);

// Konfigurasi keamanan login & upload
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 60);
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
define('UPLOAD_DIR', PUBLIC_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');

// Ambang simulasi tinggi muka air (cm)
define('EWS_THRESHOLD_WASPADA', 100);
define('EWS_THRESHOLD_SIAGA', 150);
define('EWS_THRESHOLD_AWAS', 200);
