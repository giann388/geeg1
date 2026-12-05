<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input_str($_POST, 'action');

    if ($action === 'profile') {
        // Whitelist field: hanya display_name dan email. Walaupun request ditambah role=admin
        // atau username=..., nilai itu tidak pernah dibaca (mencegah mass assignment).
        $displayName = input_str($_POST, 'display_name');
        $email = input_str($_POST, 'email');

        if (!length_between($displayName, 1, 50)) {
            $errors[] = 'Display name wajib diisi, maksimal 50 karakter.';
        }
        if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($email !== $user['email']) {
            // Pesan "email sudah dipakai" memberi tahu bahwa email itu terdaftar. Supaya form ini tidak bisa
            // dipakai untuk mengecek banyak email, setiap percobaan ganti email dihitung dan dibatasi per user.
            if (rate_limited('email_change', (string) $user['id'], EMAIL_CHANGE_MAX_PER_USER)) {
                $errors[] = 'Terlalu banyak percobaan ganti email. Coba lagi dalam 15 menit.';
            } else {
                record_attempt('email_change', (string) $user['id']);
                if (db_one('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $user['id']])) {
                    $errors[] = 'Email sudah dipakai akun lain.';
                }
            }
        }

        if (!$errors) {
            db_run('UPDATE users SET display_name = ?, email = ? WHERE id = ?', [$displayName, $email, $user['id']]);
            flash('success', 'Profil diperbarui.');
            redirect('/account.php');
        }
    } elseif ($action === 'password') {
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirm = is_string($_POST['new_password_confirm'] ?? null) ? $_POST['new_password_confirm'] : '';

        $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        // Password lama wajib, jadi session yang dibajak tidak bisa langsung mengambil alih akun.
        if (!password_verify($current, $row['password_hash'])) {
            $errors[] = 'Password lama salah.';
        }
        if (strlen($new) < 8 || strlen($new) > 72) {
            $errors[] = 'Password baru harus 8–72 karakter.';
        }
        if ($new !== $confirm) {
            $errors[] = 'Konfirmasi password baru tidak sama.';
        }

        if (!$errors) {
            // session_version dinaikkan supaya semua session lain milik user ini langsung tidak berlaku.
            // Session yang sedang dipakai ikut disesuaikan, jadi user ini tetap login.
            db_run(
                'UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?',
                [password_hash($new, PASSWORD_DEFAULT), $user['id']]
            );
            $_SESSION['session_version'] = (int) db_one('SELECT session_version FROM users WHERE id = ?', [$user['id']])['session_version'];
            session_regenerate_id(true);
            flash('success', 'Password berhasil diganti.');
            redirect('/account.php');
        }
    }
}

$pageTitle = 'Akun saya';
require ROOT . '/templates/header.php';
?>
<h1>Akun saya</h1>
<?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
<div class="grid-2">
    <section class="card">
        <h2>Profil</h2>
        <p class="muted">Username: <b><?= e($user['username']) ?></b> · Role:
            <span class="badge badge-<?= e($user['role']) ?>"><?= e($user['role']) ?></span></p>
        <form method="post" action="/account.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <label>Display name
                <input type="text" name="display_name" value="<?= e($user['display_name']) ?>" required maxlength="50">
            </label>
            <label>Email
                <input type="email" name="email" value="<?= e($user['email']) ?>" required maxlength="100">
            </label>
            <button type="submit" class="btn">Simpan profil</button>
        </form>
    </section>
    <section class="card">
        <h2>Ganti password</h2>
        <form method="post" action="/account.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Password lama
                <input type="password" name="current_password" required autocomplete="current-password">
            </label>
            <label>Password baru
                <input type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password">
            </label>
            <label>Ulangi password baru
                <input type="password" name="new_password_confirm" required minlength="8" maxlength="72" autocomplete="new-password">
            </label>
            <button type="submit" class="btn">Ganti password</button>
        </form>
    </section>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
