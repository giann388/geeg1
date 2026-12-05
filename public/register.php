<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('/');
}

$errors = [];
$old = ['username' => '', 'display_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && rate_limited('register', client_ip(), REGISTER_MAX_PER_IP)) {
    // Dicek sebelum query apa pun, jadi setelah batas tercapai tidak ada lagi info username/email yang bocor.
    $errors[] = 'Terlalu banyak percobaan pendaftaran. Coba lagi dalam 15 menit.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    record_attempt('register', client_ip());
    // Hanya field ini yang dibaca. Field lain yang ditambahkan attacker (mis. role=admin) diabaikan.
    $old = [
        'username' => input_str($_POST, 'username'),
        'display_name' => input_str($_POST, 'display_name'),
        'email' => input_str($_POST, 'email'),
    ];
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $old['username'])) {
        $errors[] = 'Username 3–20 karakter, hanya huruf, angka, dan underscore.';
    }
    if (!length_between($old['display_name'], 1, 50)) {
        $errors[] = 'Display name wajib diisi, maksimal 50 karakter.';
    }
    if (strlen($old['email']) > 100 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    // bcrypt hanya memakai 72 byte pertama, jadi password yang lebih panjang ditolak daripada dipotong diam-diam.
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password harus 8–72 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $exists = db_one('SELECT id FROM users WHERE username = ? OR email = ?', [$old['username'], $old['email']]);
        if ($exists) {
            $errors[] = 'Username atau email sudah terdaftar.';
        }
    }

    if (!$errors) {
        // Role ditulis langsung di server: akun baru selalu member.
        db_run(
            "INSERT INTO users (username, display_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'member')",
            [$old['username'], $old['display_name'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]
        );
        flash('success', 'Akun berhasil dibuat. Silakan login.');
        redirect('/login.php');
    }
}

$pageTitle = 'Register';
require ROOT . '/templates/header.php';
?>
<section class="card form-card">
    <h1>Register</h1>
    <?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="/register.php">
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= e($old['username']) ?>" required maxlength="20" pattern="[A-Za-z0-9_]{3,20}" autocomplete="username">
        </label>
        <label>Display name
            <input type="text" name="display_name" value="<?= e($old['display_name']) ?>" required maxlength="50">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="100" autocomplete="email">
        </label>
        <label>Password <small>(8–72 karakter)</small>
            <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
        </label>
        <label>Ulangi password
            <input type="password" name="password_confirm" required minlength="8" maxlength="72" autocomplete="new-password">
        </label>
        <button type="submit" class="btn">Buat akun</button>
    </form>
    <p class="muted">Sudah punya akun? <a href="/login.php">Login</a></p>
</section>
<?php require ROOT . '/templates/footer.php'; ?>
