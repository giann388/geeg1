<?php
declare(strict_types=1);

const SESSION_IDLE_TIMEOUT = 30 * 60;
const LOGIN_MAX_FAILS_PER_ACCOUNT = 5;   // per username + IP
const LOGIN_MAX_FAILS_PER_IP = 20;       // menahan credential stuffing ke banyak username
const REGISTER_MAX_PER_IP = 10;          // submit form register per IP per 15 menit
const EMAIL_CHANGE_MAX_PER_USER = 5;     // percobaan ganti email per user per 15 menit
const ROLES = ['member', 'editor', 'admin'];

// Hash dari string acak. Dipakai saat username tidak ada supaya waktu respon login tetap sama
// (kalau tidak, attacker bisa menebak username valid dari login yang lebih lambat).
const DUMMY_PASSWORD_HASH = '$2y$10$OEy49BBNKHmOTr9fGTEo9uKI/5lCJLvYCvPcQ2RarAoPZ64m709z6';

function current_user(): ?array
{
    return $GLOBALS['currentUser'] ?? null;
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], $roles, true);
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Silakan login dulu.');
        redirect('/login.php');
    }
    return $user;
}

// Function-level authorization. Dipanggil di awal setiap halaman/aksi yang dibatasi,
// bukan cuma menyembunyikan menu di UI.
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        render_error(403, 'Kamu tidak punya akses ke halaman ini.');
    }
    return $user;
}

function login_user(array $user): void
{
    // ID session baru setelah login, jadi session ID lama (yang mungkin sudah diketahui attacker) tidak berguna.
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['session_version'] = (int) $user['session_version'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['last_activity'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);
    session_destroy();
}

// IP diambil dari REMOTE_ADDR, bukan header X-Forwarded-For yang bisa diisi bebas oleh client.
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function login_is_locked(string $username, string $ip): bool
{
    $perAccount = db_one(
        'SELECT COUNT(*) AS total FROM login_attempts
         WHERE username = ? AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE',
        [$username, $ip]
    );
    $perIp = db_one(
        'SELECT COUNT(*) AS total FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE',
        [$ip]
    );
    return $perAccount['total'] >= LOGIN_MAX_FAILS_PER_ACCOUNT || $perIp['total'] >= LOGIN_MAX_FAILS_PER_IP;
}

function record_failed_login(string $username, string $ip): void
{
    db_run('INSERT INTO login_attempts (username, ip) VALUES (?, ?)', [$username, $ip]);
}

function clear_failed_logins(string $username, string $ip): void
{
    db_run('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$username, $ip]);
}

// Form register dan form profil memberi tahu kalau username/email sudah dipakai (tidak bisa dihindari karena
// harus unik). Supaya itu tidak bisa dipakai untuk mengecek ribuan username/email secara otomatis,
// jumlah percobaannya dibatasi per 15 menit.
function rate_limited(string $action, string $subject, int $max): bool
{
    $row = db_one(
        'SELECT COUNT(*) AS total FROM rate_limits
         WHERE action = ? AND subject = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE',
        [$action, $subject]
    );
    return $row['total'] >= $max;
}

function record_attempt(string $action, string $subject): void
{
    db_run('INSERT INTO rate_limits (action, subject) VALUES (?, ?)', [$action, $subject]);
}

// --- Ownership rules. Semua pengecekan "milik siapa" dikumpulkan di sini supaya konsisten. ---

function can_manage_news(array $user, array $news): bool
{
    return $user['role'] === 'admin'
        || ($user['role'] === 'editor' && (int) $news['author_id'] === (int) $user['id']);
}

// Match ikut turnamennya: yang boleh mengelola match = yang boleh mengelola turnamennya.
function can_manage_tournament(array $user, array $tournament): bool
{
    return $user['role'] === 'admin'
        || ($user['role'] === 'editor' && (int) $tournament['created_by'] === (int) $user['id']);
}

function can_delete_comment(array $user, int $commentAuthorId, int $newsAuthorId): bool
{
    return $user['role'] === 'admin'
        || $commentAuthorId === (int) $user['id']
        || ($user['role'] === 'editor' && $newsAuthorId === (int) $user['id']);
}
