<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('editor', 'admin');

$id = input_int($_GET, 'id');
$tournament = null;
if ($id !== null) {
    $tournament = db_one('SELECT * FROM tournaments WHERE id = ?', [$id]);
    if (!$tournament) {
        render_error(404, 'Turnamen tidak ditemukan.');
    }
    if (!can_manage_tournament($user, $tournament)) {
        render_error(403, 'Kamu hanya boleh mengelola turnamen milikmu sendiri.');
    }
}

$errors = [];
$fields = ['name', 'location', 'start_date', 'end_date', 'description'];
$form = [];
foreach ($fields as $field) {
    $form[$field] = $tournament[$field] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $form[$field] = input_str($_POST, $field);
    }

    if (!length_between($form['name'], 3, 100)) {
        $errors[] = 'Nama turnamen 3–100 karakter.';
    }
    if (!length_between($form['location'], 2, 100)) {
        $errors[] = 'Lokasi 2–100 karakter.';
    }
    if (!is_valid_date($form['start_date'], 'Y-m-d') || !is_valid_date($form['end_date'], 'Y-m-d')) {
        $errors[] = 'Tanggal mulai dan selesai wajib diisi dengan format yang benar.';
    } elseif ($form['end_date'] < $form['start_date']) {
        $errors[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    }
    if (mb_strlen($form['description']) > 2000) {
        $errors[] = 'Deskripsi maksimal 2000 karakter.';
    }

    if (!$errors) {
        $values = [$form['name'], $form['location'], $form['start_date'], $form['end_date'], $form['description']];
        if ($tournament === null) {
            db_run(
                'INSERT INTO tournaments (name, location, start_date, end_date, description, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                [...$values, $user['id']]
            );
            $id = (int) db()->lastInsertId();
            flash('success', 'Turnamen dibuat. Sekarang tambahkan match-nya.');
        } else {
            db_run(
                'UPDATE tournaments SET name = ?, location = ?, start_date = ?, end_date = ?, description = ? WHERE id = ?',
                [...$values, $tournament['id']]
            );
            flash('success', 'Turnamen disimpan.');
        }
        redirect('/manage/tournament_edit.php?id=' . $id);
    }
}

$matches = $tournament
    ? db_all(MATCH_SELECT . ' WHERE m.tournament_id = ? ORDER BY m.scheduled_at ASC', [$tournament['id']])
    : [];

$pageTitle = $tournament ? 'Kelola turnamen' : 'Turnamen baru';
require ROOT . '/templates/header.php';
?>
<div class="section-head">
    <h1><?= e($tournament ? $tournament['name'] : 'Turnamen baru') ?></h1>
    <a href="/manage/tournaments.php">← Kembali</a>
</div>
<?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
<section class="card">
    <form method="post" action="/manage/tournament_edit.php<?= $tournament ? '?id=' . e($tournament['id']) : '' ?>">
        <?= csrf_field() ?>
        <label>Nama turnamen <input type="text" name="name" value="<?= e($form['name']) ?>" required maxlength="100"></label>
        <label>Lokasi <input type="text" name="location" value="<?= e($form['location']) ?>" required maxlength="100"></label>
        <div class="grid-2">
            <label>Tanggal mulai <input type="date" name="start_date" value="<?= e($form['start_date']) ?>" required></label>
            <label>Tanggal selesai <input type="date" name="end_date" value="<?= e($form['end_date']) ?>" required></label>
        </div>
        <label>Deskripsi <textarea name="description" rows="4" maxlength="2000"><?= e($form['description']) ?></textarea></label>
        <button type="submit" class="btn">Simpan</button>
    </form>
</section>

<?php if ($tournament): ?>
    <div class="section-head">
        <h2>Matches</h2>
        <a class="btn" href="/manage/match_edit.php?tournament_id=<?= e($tournament['id']) ?>">+ Tambah match</a>
    </div>
    <div class="card flush">
        <table class="table">
            <thead><tr><th>Jadwal</th><th>Match</th><th>Stage</th><th>Skor</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($matches as $match): ?>
                <tr>
                    <td><?= e(format_datetime($match['scheduled_at'])) ?></td>
                    <td><?= e($match['team1_name']) ?> vs <?= e($match['team2_name']) ?></td>
                    <td><?= e($match['stage']) ?> · Bo<?= e($match['best_of']) ?></td>
                    <td><?= $match['status'] === 'completed' ? e($match['score1'] . ' – ' . $match['score2']) : '<span class="muted">scheduled</span>' ?></td>
                    <td class="actions"><a href="/manage/match_edit.php?id=<?= e($match['id']) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$matches): ?><tr><td colspan="5" class="muted">Belum ada match.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require ROOT . '/templates/footer.php'; ?>
