<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('editor', 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input_str($_POST, 'action') === 'delete') {
    $id = input_int($_POST, 'id');
    $tournament = $id === null ? null : db_one('SELECT id, created_by FROM tournaments WHERE id = ?', [$id]);
    if (!$tournament) {
        render_error(404, 'Turnamen tidak ditemukan.');
    }
    if (!can_manage_tournament($user, $tournament)) {
        render_error(403, 'Kamu hanya boleh menghapus turnamen milikmu sendiri.');
    }
    db_run('DELETE FROM tournaments WHERE id = ?', [$tournament['id']]);
    flash('success', 'Turnamen dan semua match di dalamnya dihapus.');
    redirect('/manage/tournaments.php');
}

$sql = 'SELECT t.*, u.display_name AS owner, (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = t.id) AS match_count
        FROM tournaments t JOIN users u ON u.id = t.created_by';
$tournaments = $user['role'] === 'admin'
    ? db_all($sql . ' ORDER BY t.start_date DESC')
    : db_all($sql . ' WHERE t.created_by = ? ORDER BY t.start_date DESC', [$user['id']]);

$pageTitle = 'Kelola turnamen';
require ROOT . '/templates/header.php';
?>
<div class="section-head">
    <h1><?= $user['role'] === 'admin' ? 'Semua turnamen' : 'Turnamen saya' ?></h1>
    <a class="btn" href="/manage/tournament_edit.php">+ Turnamen baru</a>
</div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Nama</th><th>Pemilik</th><th>Tanggal</th><th>Match</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tournaments as $t): ?>
            <tr>
                <td><a href="/tournament.php?id=<?= e($t['id']) ?>"><?= e($t['name']) ?></a></td>
                <td><?= e($t['owner']) ?></td>
                <td><?= e(format_datetime($t['start_date'], 'd M')) ?> – <?= e(format_datetime($t['end_date'], 'd M Y')) ?></td>
                <td><?= e($t['match_count']) ?></td>
                <td class="actions">
                    <a href="/manage/tournament_edit.php?id=<?= e($t['id']) ?>">Kelola</a>
                    <form method="post" action="/manage/tournaments.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                        <button type="submit" class="link-button danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$tournaments): ?><tr><td colspan="5" class="muted">Belum ada turnamen.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
