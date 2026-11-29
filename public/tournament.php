<?php
require __DIR__ . '/../src/bootstrap.php';

$id = input_int($_GET, 'id');
$tournament = $id === null ? null : db_one('SELECT * FROM tournaments WHERE id = ?', [$id]);
if (!$tournament) {
    render_error(404, 'Tournament not found.');
}
$matches = db_all(MATCH_SELECT . ' WHERE m.tournament_id = ? ORDER BY m.scheduled_at ASC', [$tournament['id']]);
$user = current_user();
$status = tournament_status($tournament);

$pageTitle = $tournament['name'];
require ROOT . '/templates/header.php';
?>
<section class="card">
    <span class="status status-<?= e(strtolower($status)) ?>"><?= e($status) ?></span>
    <h1><?= e($tournament['name']) ?></h1>
    <p class="muted"><?= e($tournament['location']) ?> ·
        <?= e(format_datetime($tournament['start_date'], 'd M Y')) ?> – <?= e(format_datetime($tournament['end_date'], 'd M Y')) ?>
        <?php if ($user && can_manage_tournament($user, $tournament)): ?>
            · <a href="/manage/tournament_edit.php?id=<?= e($tournament['id']) ?>">Manage tournament</a>
        <?php endif; ?>
    </p>
    <div class="article-body"><?= article_body_html($tournament['description']) ?></div>
</section>

<div class="section-head"><h2>Matches</h2></div>
<div class="card flush">
    <?php foreach ($matches as $match) require ROOT . '/templates/match_row.php'; ?>
    <?php if (!$matches): ?><p class="muted pad">No matches for this tournament yet.</p><?php endif; ?>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
