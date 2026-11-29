<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('editor', 'admin');
$errors = [];
$form = ['name' => '', 'short_name' => '', 'country_code' => 'ID'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input_str($_POST, 'action');

    if ($action === 'create') {
        $form = [
            'name' => input_str($_POST, 'name'),
            'short_name' => strtoupper(input_str($_POST, 'short_name')),
            'country_code' => input_str($_POST, 'country_code'),
        ];
        if (!length_between($form['name'], 2, 50)) {
            $errors[] = 'Nama tim 2–50 karakter.';
        }
        if (!preg_match('/^[A-Z0-9]{2,5}$/', $form['short_name'])) {
            $errors[] = 'Singkatan 2–5 huruf/angka.';
        }
        // Value <option> bisa diubah lewat DevTools/Burp, jadi tetap dicek ke whitelist di server.
        if (!isset(COUNTRIES[$form['country_code']])) {
            $errors[] = 'Pilih negara dari daftar.';
        }
        if (!$errors && db_one('SELECT id FROM teams WHERE name = ?', [$form['name']])) {
            $errors[] = 'Nama tim sudah ada.';
        }
        if (!$errors) {
            db_run(
                'INSERT INTO teams (name, short_name, country_code, created_by) VALUES (?, ?, ?, ?)',
                [$form['name'], $form['short_name'], $form['country_code'], $user['id']]
            );
            flash('success', 'Tim ditambahkan.');
            redirect('/manage/teams.php');
        }
    } elseif ($action === 'delete') {
        // Tombol hapus memang hanya muncul untuk admin, tapi yang menentukan adalah pengecekan di server ini.
        if ($user['role'] !== 'admin') {
            render_error(403, 'Hanya admin yang boleh menghapus tim.');
        }
        $id = input_int($_POST, 'id');
        if ($id === null || !db_one('SELECT id FROM teams WHERE id = ?', [$id])) {
            render_error(404, 'Tim tidak ditemukan.');
        }
        $usedIn = db_one('SELECT COUNT(*) AS total FROM matches WHERE team1_id = ? OR team2_id = ?', [$id, $id])['total'];
        if ($usedIn > 0) {
            flash('error', 'Tim tidak bisa dihapus karena masih dipakai di ' . $usedIn . ' match.');
        } else {
            db_run('DELETE FROM teams WHERE id = ?', [$id]);
            flash('success', 'Tim dihapus.');
        }
        redirect('/manage/teams.php');
    }
}

$teams = db_all(
    'SELECT t.*, (SELECT COUNT(*) FROM matches m WHERE m.team1_id = t.id OR m.team2_id = t.id) AS match_count
     FROM teams t ORDER BY t.name'
);

$pageTitle = 'Tim';
require ROOT . '/templates/header.php';
?>
<h1>Tim</h1>
<?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
<div class="grid-2 wide-left">
    <div class="card flush">
        <table class="table">
            <thead><tr><th>Tim</th><th>Singkatan</th><th>Negara</th><th>Match</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($teams as $team): ?>
                <tr>
                    <td><?= e($team['name']) ?></td>
                    <td><?= e($team['short_name']) ?></td>
                    <td><?= country_badge($team['country_code']) ?> <?= e(COUNTRIES[$team['country_code']] ?? '') ?></td>
                    <td><?= e($team['match_count']) ?></td>
                    <td class="actions">
                        <?php if ($user['role'] === 'admin'): ?>
                            <form method="post" action="/manage/teams.php" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($team['id']) ?>">
                                <button type="submit" class="link-button danger">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <section class="card">
        <h2>Tambah tim</h2>
        <form method="post" action="/manage/teams.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <label>Nama tim <input type="text" name="name" value="<?= e($form['name']) ?>" required maxlength="50"></label>
            <label>Singkatan <input type="text" name="short_name" value="<?= e($form['short_name']) ?>" required maxlength="5"></label>
            <label>Negara
                <select name="country_code">
                    <?php foreach (COUNTRIES as $code => $country): ?>
                        <option value="<?= e($code) ?>"<?= $code === $form['country_code'] ? ' selected' : '' ?>><?= e($country) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn">Tambah</button>
        </form>
    </section>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
