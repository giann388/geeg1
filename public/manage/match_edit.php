<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('editor', 'admin');

// Mode edit (?id=) atau tambah baru (?tournament_id=). Keduanya berujung pada turnamen yang sama-sama dicek ownership-nya.
$matchId = input_int($_GET, 'id');
$match = null;
if ($matchId !== null) {
    $match = db_one('SELECT * FROM matches WHERE id = ?', [$matchId]);
    if (!$match) {
        render_error(404, 'Match tidak ditemukan.');
    }
    $tournamentId = (int) $match['tournament_id'];
} else {
    $tournamentId = input_int($_GET, 'tournament_id');
}
$tournament = $tournamentId === null ? null : db_one('SELECT * FROM tournaments WHERE id = ?', [$tournamentId]);
if (!$tournament) {
    render_error(404, 'Turnamen tidak ditemukan.');
}
if (!can_manage_tournament($user, $tournament)) {
    render_error(403, 'Kamu hanya boleh mengelola match di turnamen milikmu sendiri.');
}
$back = '/manage/tournament_edit.php?id=' . $tournament['id'];

$teams = db_all('SELECT id, name FROM teams ORDER BY name');
$teamIds = array_map('intval', array_column($teams, 'id'));

$errors = [];
$form = [
    'team1_id' => (string) ($match['team1_id'] ?? ''),
    'team2_id' => (string) ($match['team2_id'] ?? ''),
    'stage' => $match['stage'] ?? '',
    'best_of' => (string) ($match['best_of'] ?? '3'),
    'scheduled_at' => $match ? date('Y-m-d\TH:i', strtotime($match['scheduled_at'])) : '',
    'status' => $match['status'] ?? 'scheduled',
    'score1' => (string) ($match['score1'] ?? ''),
    'score2' => (string) ($match['score2'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input_str($_POST, 'action') === 'delete' && $match) {
    db_run('DELETE FROM matches WHERE id = ?', [$match['id']]);
    flash('success', 'Match dihapus.');
    redirect($back);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input_str($_POST, 'action') === 'save') {
    foreach (array_keys($form) as $field) {
        $form[$field] = input_str($_POST, $field);
    }
    $team1 = input_int($_POST, 'team1_id');
    $team2 = input_int($_POST, 'team2_id');
    $bestOf = input_int($_POST, 'best_of');
    $score1 = input_int($_POST, 'score1');
    $score2 = input_int($_POST, 'score2');

    // ID tim dari dropdown tetap dicek ke database, karena value <option> bisa diubah di request.
    if (!in_array($team1, $teamIds, true) || !in_array($team2, $teamIds, true)) {
        $errors[] = 'Pilih dua tim yang valid.';
    } elseif ($team1 === $team2) {
        $errors[] = 'Tim tidak boleh melawan dirinya sendiri.';
    }
    if (!length_between($form['stage'], 2, 50)) {
        $errors[] = 'Stage 2–50 karakter (contoh: Group A, Semifinal).';
    }
    if (!in_array($bestOf, [1, 3, 5], true)) {
        $errors[] = 'Format harus Bo1, Bo3, atau Bo5.';
    }
    if (!is_valid_date($form['scheduled_at'], 'Y-m-d\TH:i')) {
        $errors[] = 'Jadwal match tidak valid.';
    }
    if (!in_array($form['status'], ['scheduled', 'completed'], true)) {
        $errors[] = 'Status tidak valid.';
    }
    if ($form['status'] === 'completed') {
        if ($score1 === null || $score2 === null || $score1 < 0 || $score2 < 0 || $score1 > 5 || $score2 > 5) {
            $errors[] = 'Match selesai wajib punya skor 0–5 untuk kedua tim.';
        } elseif ($score1 === $score2) {
            $errors[] = 'Skor tidak boleh seri.';
        }
    } else {
        $score1 = $score2 = null;
    }

    if (!$errors) {
        $values = [$team1, $team2, $form['stage'], $bestOf, str_replace('T', ' ', $form['scheduled_at']) . ':00',
            $form['status'], $score1, $score2];
        if ($match === null) {
            db_run(
                'INSERT INTO matches (team1_id, team2_id, stage, best_of, scheduled_at, status, score1, score2, tournament_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [...$values, $tournament['id']]
            );
            flash('success', 'Match ditambahkan.');
        } else {
            db_run(
                'UPDATE matches SET team1_id = ?, team2_id = ?, stage = ?, best_of = ?, scheduled_at = ?, status = ?,
                     score1 = ?, score2 = ? WHERE id = ?',
                [...$values, $match['id']]
            );
            flash('success', 'Match disimpan.');
        }
        redirect($back);
    }
}

$pageTitle = $match ? 'Edit match' : 'Tambah match';
require ROOT . '/templates/header.php';
$query = $match ? '?id=' . $match['id'] : '?tournament_id=' . $tournament['id'];
?>
<div class="section-head">
    <h1><?= e($pageTitle) ?> <small class="muted">· <?= e($tournament['name']) ?></small></h1>
    <a href="<?= e($back) ?>">← Kembali</a>
</div>
<?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
<section class="card">
    <form method="post" action="/manage/match_edit.php<?= e($query) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="grid-2">
            <?php foreach (['team1_id' => 'Tim 1', 'team2_id' => 'Tim 2'] as $field => $label): ?>
                <label><?= $label ?>
                    <select name="<?= $field ?>" required>
                        <option value="">— pilih tim —</option>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?= e($team['id']) ?>"<?= (string) $team['id'] === $form[$field] ? ' selected' : '' ?>><?= e($team['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="grid-2">
            <label>Stage <input type="text" name="stage" value="<?= e($form['stage']) ?>" required maxlength="50"></label>
            <label>Format
                <select name="best_of">
                    <?php foreach ([1, 3, 5] as $bo): ?>
                        <option value="<?= $bo ?>"<?= (string) $bo === $form['best_of'] ? ' selected' : '' ?>>Bo<?= $bo ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="grid-2">
            <label>Jadwal <input type="datetime-local" name="scheduled_at" value="<?= e($form['scheduled_at']) ?>" required></label>
            <label>Status
                <select name="status">
                    <option value="scheduled"<?= $form['status'] === 'scheduled' ? ' selected' : '' ?>>Scheduled</option>
                    <option value="completed"<?= $form['status'] === 'completed' ? ' selected' : '' ?>>Completed</option>
                </select>
            </label>
        </div>
        <div class="grid-2">
            <label>Skor tim 1 <small>(isi kalau completed)</small>
                <input type="number" name="score1" value="<?= e($form['score1']) ?>" min="0" max="5"></label>
            <label>Skor tim 2 <input type="number" name="score2" value="<?= e($form['score2']) ?>" min="0" max="5"></label>
        </div>
        <button type="submit" class="btn">Simpan</button>
    </form>
    <?php if ($match): ?>
        <form method="post" action="/manage/match_edit.php<?= e($query) ?>" class="danger-zone">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn-danger">Hapus match</button>
        </form>
    <?php endif; ?>
</section>
<?php require ROOT . '/templates/footer.php'; ?>
