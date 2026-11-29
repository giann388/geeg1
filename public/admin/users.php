<?php
require __DIR__ . '/../../src/bootstrap.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = input_int($_POST, 'user_id');
    $target = $targetId === null ? null : db_one('SELECT id, role, is_active FROM users WHERE id = ?', [$targetId]);
    if (!$target) {
        render_error(404, 'User tidak ditemukan.');
    }
    // Admin tidak bisa menurunkan/menonaktifkan dirinya sendiri, jadi minimal selalu ada satu admin aktif.
    if ((int) $target['id'] === (int) $admin['id']) {
        flash('error', 'Kamu tidak bisa mengubah role atau status akunmu sendiri.');
        redirect('/admin/users.php');
    }

    $action = input_str($_POST, 'action');
    if ($action === 'role') {
        $role = input_str($_POST, 'role');
        if (!in_array($role, ROLES, true)) {
            render_error(400, 'Role tidak valid.');
        }
        db_run('UPDATE users SET role = ? WHERE id = ?', [$role, $target['id']]);
        flash('success', 'Role diubah menjadi ' . $role . '.');
    } elseif ($action === 'toggle_active') {
        db_run('UPDATE users SET is_active = ? WHERE id = ?', [$target['is_active'] ? 0 : 1, $target['id']]);
        // Session user tersebut otomatis berakhir di request berikutnya, karena bootstrap mengecek is_active.
        flash('success', $target['is_active'] ? 'Akun dinonaktifkan.' : 'Akun diaktifkan lagi.');
    }
    redirect('/admin/users.php');
}

$users = db_all('SELECT id, username, display_name, email, role, is_active, created_at FROM users ORDER BY id');

$pageTitle = 'Kelola user';
require ROOT . '/templates/header.php';
?>
<div class="section-head">
    <h1>Kelola user</h1>
    <a href="/admin/comments.php">Moderasi komentar →</a>
</div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Terdaftar</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): $isSelf = (int) $u['id'] === (int) $admin['id']; ?>
            <tr class="<?= $u['is_active'] ? '' : 'inactive' ?>">
                <td><b><?= e($u['display_name']) ?></b><br><small class="muted">@<?= e($u['username']) ?></small></td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <?php if ($isSelf): ?>
                        <span class="badge badge-<?= e($u['role']) ?>"><?= e($u['role']) ?></span> <small class="muted">(kamu)</small>
                    <?php else: ?>
                        <form method="post" action="/admin/users.php" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="user_id" value="<?= e($u['id']) ?>">
                            <select name="role">
                                <?php foreach (ROLES as $role): ?>
                                    <option value="<?= e($role) ?>"<?= $role === $u['role'] ? ' selected' : '' ?>><?= e($role) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-small">Ubah</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td><?= $u['is_active'] ? '<span class="status status-published">aktif</span>' : '<span class="status status-draft">nonaktif</span>' ?></td>
                <td><?= e(format_datetime($u['created_at'], 'd M Y')) ?></td>
                <td class="actions">
                    <?php if (!$isSelf): ?>
                        <form method="post" action="/admin/users.php" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="user_id" value="<?= e($u['id']) ?>">
                            <button type="submit" class="link-button<?= $u['is_active'] ? ' danger' : '' ?>"><?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
