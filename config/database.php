<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database MySQL/MariaDB menggunakan PDO.
 */

define('DB_HOST', getenv('SRM_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SRM_DB_PORT') ?: '3306');
define('DB_NAME', getenv('SRM_DB_NAME') ?: 'smart_river');
define('DB_USER', getenv('SRM_DB_USER') ?: 'root');
define('DB_PASS', getenv('SRM_DB_PASS') !== false ? (string) getenv('SRM_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO singleton.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}
