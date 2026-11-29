<?php
// Butuh variabel $match (satu baris hasil MATCH_SELECT).
$done = $match['status'] === 'completed';
$win1 = $done && $match['score1'] > $match['score2'];
$win2 = $done && $match['score2'] > $match['score1'];
?>
<div class="match-row">
    <div class="match-time">
        <?= e(format_datetime($match['scheduled_at'], 'd M')) ?>
        <span><?= e(format_datetime($match['scheduled_at'], 'H:i')) ?></span>
    </div>
    <div class="match-teams">
        <div class="team<?= $win1 ? ' winner' : '' ?>">
            <span><?= e($match['team1_name']) ?></span><b><?= $done ? e($match['score1']) : '' ?></b>
        </div>
        <div class="team<?= $win2 ? ' winner' : '' ?>">
            <span><?= e($match['team2_name']) ?></span><b><?= $done ? e($match['score2']) : '' ?></b>
        </div>
    </div>
    <div class="match-meta">
        <a href="/tournament.php?id=<?= e($match['tournament_id']) ?>"><?= e($match['tournament_name']) ?></a>
        <span><?= e($match['stage']) ?> · Bo<?= e($match['best_of']) ?></span>
    </div>
    <div class="match-status <?= $done ? 'is-final' : 'is-upcoming' ?>"><?= $done ? 'Final' : 'Upcoming' ?></div>
</div>
