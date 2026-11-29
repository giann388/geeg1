<?php
require __DIR__ . '/../src/bootstrap.php';

$upcoming = db_all(MATCH_SELECT . " WHERE m.status = 'scheduled' ORDER BY m.scheduled_at ASC");
$results = db_all(MATCH_SELECT . " WHERE m.status = 'completed' ORDER BY m.scheduled_at DESC LIMIT 30");

$pageTitle = 'Matches';
require ROOT . '/templates/header.php';
?>
<h1>Matches</h1>
<div class="grid-2">
    <section>
        <div class="section-head"><h2>Upcoming</h2></div>
        <div class="card flush">
            <?php foreach ($upcoming as $match) require ROOT . '/templates/match_row.php'; ?>
            <?php if (!$upcoming): ?><p class="muted pad">No scheduled matches.</p><?php endif; ?>
        </div>
    </section>
    <section>
        <div class="section-head"><h2>Results</h2></div>
        <div class="card flush">
            <?php foreach ($results as $match) require ROOT . '/templates/match_row.php'; ?>
            <?php if (!$results): ?><p class="muted pad">No results yet.</p><?php endif; ?>
        </div>
    </section>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
