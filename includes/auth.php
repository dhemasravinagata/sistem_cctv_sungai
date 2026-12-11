<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

/**
 * Inisialisasi session aman (HttpOnly, SameSite=Lax, strict mode).
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('SRM_SESSION');
    session_start();
}

start_secure_session();

/**
 * Ambil data user saat ini dari session (dan sinkronkan status aktif dengan DB).
 */
function current_user(): ?array
{
    if (empty($_SESSION['user']['id'])) {
        return null;
    }

    static $cachedUser = null;
    static $checked = false;

    if ($checked) {
        return $cachedUser;
    }
    $checked = true;

    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT id, nama, email, role, is_active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user']['id']]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['is_active'] !== 1) {
            unset($_SESSION['user']);
            $cachedUser = null;
            return null;
        }

        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'nama'  => $user['nama'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        $cachedUser = $_SESSION['user'];
        return $cachedUser;
    } catch (Throwable) {
        return $_SESSION['user'];
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Redirect sesuai role user.
 */
function redirect_by_role(?array $user = null): never
{
    $user ??= current_user();
    if (!$user) {
        redirect('login.php');
    }
    if ($user['role'] === 'admin') {
        redirect('admin/dashboard.php');
    }
    redirect('user/dashboard.php');
}

/**
 * Wajib sudah login (untuk halaman bersama atau API internal).
 */
function require_login(bool $isApi = false): array
{
    $user = current_user();
    if (!$user) {
        if ($isApi) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Unauthorized. Silakan login terlebih dahulu.']);
            exit;
        }
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Wajib memiliki role tertentu (validasi sisi server).
 * Sesuai SPEC Bab 8:
 * - Guest -> redirect ke /login.php
 * - Admin akses /user/* -> redirect ke /admin/dashboard.php
 * - User akses /admin/* -> HTTP 403 Forbidden
 */
function require_role(string $expectedRole): array
{
    $user = require_login();

    if ($user['role'] !== $expectedRole) {
        if ($expectedRole === 'user' && $user['role'] === 'admin') {
            redirect('admin/dashboard.php');
        }

        http_response_code(403);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>403 Akses Ditolak - ' . e(APP_NAME) . '</title>';
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
        echo '</head><body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">';
        echo '<div class="card shadow-sm border-0" style="max-width:460px;"><div class="card-body text-center p-4">';
        echo '<div class="display-5 text-danger fw-bold mb-2">403</div>';
        echo '<h1 class="h5 fw-bold mb-2">Akses Ditolak</h1>';
        echo '<p class="text-muted small mb-4">Anda login sebagai <strong>' . e($user['role']) . '</strong> dan tidak memiliki hak akses ke halaman ini.</p>';
        echo '<a href="' . e(url($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php')) . '" class="btn btn-primary btn-sm">Kembali ke Beranda</a>';
        echo '</div></div></body></html>';
        exit;
    }

    return $user;
}

/**
 * Hanya untuk guest (login/register); user yang sudah login diarahkan ke dashboard.
 */
function require_guest(): void
{
    $user = current_user();
    if ($user !== null) {
        redirect_by_role($user);
    }
}

/**
 * Path file pencatat rate limit login berbasis IP + email.
 */
function login_rate_limit_file(string $email): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = hash('sha256', $ip . '|' . strtolower(trim($email)));
    return ROOT_PATH . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'ratelimit_' . $key . '.json';
}

/**
 * Cek apakah percobaan login sedang dikunci; kembalikan sisa detik atau null.
 */
function check_login_rate_limit(string $email): ?int
{
    $file = login_rate_limit_file($email);
    if (!is_file($file)) {
        return null;
    }

    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data)) {
        return null;
    }

    $lockedUntil = (int) ($data['locked_until'] ?? 0);
    $now = time();
    if ($lockedUntil > $now) {
        return $lockedUntil - $now;
    }

    if ($lockedUntil > 0 && $lockedUntil <= $now) {
        @unlink($file);
    }

    return null;
}

function record_login_failure(string $email): void
{
    $file = login_rate_limit_file($email);
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $data = ['attempts' => 0, 'locked_until' => 0];
    if (is_file($file)) {
        $parsed = json_decode((string) file_get_contents($file), true);
        if (is_array($parsed)) {
            $data = array_merge($data, $parsed);
        }
    }

    $data['attempts'] = (int) $data['attempts'] + 1;
    if ($data['attempts'] >= LOGIN_MAX_ATTEMPTS) {
        $data['locked_until'] = time() + LOGIN_LOCKOUT_SECONDS;
    }

    @file_put_contents($file, json_encode($data), LOCK_EX);
}

function clear_login_failures(string $email): void
{
    $file = login_rate_limit_file($email);
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Proses autentikasi login.
 *
 * @return array{ok:bool, error:?string, user:?array}
 */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));

    $waitSeconds = check_login_rate_limit($email);
    if ($waitSeconds !== null) {
        return [
            'ok' => false,
            'error' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$waitSeconds} detik.",
            'user' => null,
        ];
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        record_login_failure($email);
        return [
            'ok' => false,
            'error' => 'Email atau password tidak sesuai.',
            'user' => null,
        ];
    }

    if ((int) $user['is_active'] !== 1) {
        return [
            'ok' => false,
            'error' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator.',
            'user' => null,
        ];
    }

    clear_login_failures($email);
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];

    return [
        'ok'   => true,
        'error'=> null,
        'user' => $_SESSION['user'],
    ];
}
