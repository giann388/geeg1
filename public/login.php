<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('/');
}

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mb_substr(input_str($_POST, 'username'), 0, 100);
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';
    $ip = client_ip();

    if (login_is_locked($username, $ip)) {
        $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
    } else {
        $account = db_one('SELECT id, password_hash, is_active, session_version FROM users WHERE username = ?', [$username]);

        // password_verify tetap dijalankan walau username tidak ada (pakai dummy hash),
        // supaya respon untuk "username salah" dan "password salah" tidak bisa dibedakan.
        $passwordOk = password_verify($password, $account['password_hash'] ?? DUMMY_PASSWORD_HASH);

        if ($account && $passwordOk && $account['is_active']) {
            clear_failed_logins($username, $ip);
            if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $account['id']]);
            }
            login_user($account);
            flash('success', 'Login berhasil. Selamat datang!');
            redirect('/');
        }

        record_failed_login($username, $ip);
        // Satu pesan untuk semua kasus gagal (username tidak ada, password salah, akun nonaktif).
        $error = 'Username atau password salah.';
    }
}

$pageTitle = 'Login';
require ROOT . '/templates/header.php';
?>
<section class="card form-card">
    <h1>Login</h1>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/login.php">
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= e($username) ?>" required autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="btn">Login</button>
    </form>
    <p class="muted">Belum punya akun? <a href="/register.php">Register</a></p>
</section>
<?php require ROOT . '/templates/footer.php'; ?>
