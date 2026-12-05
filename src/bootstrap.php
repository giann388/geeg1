<?php
// Dipanggil paling awal oleh setiap halaman di public/.
declare(strict_types=1);

define('ROOT', dirname(__DIR__));

$config = require ROOT . '/config/config.php';

require ROOT . '/src/helpers.php';
require ROOT . '/src/auth.php';

date_default_timezone_set('Asia/Jakarta');

// --- Error handling: detail teknis hanya ke log, user cukup lihat pesan generic. ---
$logDir = ROOT . '/storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0700, true);
}
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');
ini_set('display_errors', $config['debug'] ? '1' : '0');

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $e) use ($config): void {
    error_log((string) $e);
    if ($config['debug']) {
        http_response_code(500);
        echo '<pre>' . e((string) $e) . '</pre>';
        return;
    }
    render_error(500, 'Terjadi kesalahan di server. Silakan coba lagi nanti.');
});

// Buffer output supaya halaman error bisa menggantikan halaman yang setengah jadi.
ob_start();

// --- Security headers ---
// Situs ini tidak memakai JavaScript sama sekali, jadi script apa pun (termasuk hasil XSS) diblok browser.
header("Content-Security-Policy: default-src 'self'; script-src 'none'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// --- Session ---
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');   // session ID buatan attacker ditolak (session fixation)
ini_set('session.use_only_cookies', '1');  // session ID tidak boleh lewat URL
session_name('acecast_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,      // cookie tidak bisa dibaca JavaScript
    'secure' => $isHttps,    // demo lokal pakai HTTP, jadi Secure hanya aktif kalau ada HTTPS
    'samesite' => 'Lax',     // cookie tidak ikut di POST dari situs lain
]);
session_start();

if (isset($_SESSION['user_id'], $_SESSION['last_activity'])
    && time() - $_SESSION['last_activity'] > SESSION_IDLE_TIMEOUT) {
    logout_user();
    session_start();
    flash('error', 'Session kamu habis karena tidak aktif. Silakan login lagi.');
}
$_SESSION['last_activity'] = time();

// User dan role selalu dibaca dari database, bukan dari session/cookie/input.
// Jadi kalau admin mengubah role atau menonaktifkan akun, efeknya langsung di request berikutnya.
// session_version yang beda berarti password sudah diganti setelah session ini dibuat,
// jadi session lain (misalnya yang dicuri attacker) ikut berakhir.
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $currentUser = db_one(
        'SELECT id, username, display_name, email, role, is_active, session_version FROM users WHERE id = ?',
        [(int) $_SESSION['user_id']]
    );
    if (!$currentUser || !$currentUser['is_active']
        || (int) $currentUser['session_version'] !== ($_SESSION['session_version'] ?? -1)) {
        $currentUser = null;
        logout_user();
        session_start();
    }
}

// --- CSRF: dicek di sini untuk SEMUA request POST, jadi tidak ada form yang kelupaan. ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        render_error(403, 'Request ditolak karena token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
