<?php
require __DIR__ . '/../src/bootstrap.php';

$tournaments = db_all(
    'SELECT t.*, (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = t.id) AS match_count
     FROM tournaments t ORDER BY t.start_date DESC'
);

$pageTitle = 'Tournaments';
require ROOT . '/templates/header.php';
?>
<h1>Tournaments</h1>
<div class="tournament-list">
    <?php foreach ($tournaments as $t): $status = tournament_status($t); ?>
        <a class="card tournament-card" href="/tournament.php?id=<?= e($t['id']) ?>">
            <span class="status status-<?= e(strtolower($status)) ?>"><?= e($status) ?></span>
            <h3><?= e($t['name']) ?></h3>
            <p class="muted"><?= e($t['location']) ?></p>
            <p class="muted"><?= e(format_datetime($t['start_date'], 'd M Y')) ?> – <?= e(format_datetime($t['end_date'], 'd M Y')) ?>
                · <?= e($t['match_count']) ?> <?= $t['match_count'] == 1 ? 'match' : 'matches' ?></p>
        </a>
    <?php endforeach; ?>
    <?php if (!$tournaments): ?><p class="muted">No tournaments yet.</p><?php endif; ?>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
