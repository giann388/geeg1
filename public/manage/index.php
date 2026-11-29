<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('editor', 'admin');
$isAdmin = $user['role'] === 'admin';

// Editor hanya menghitung konten miliknya, admin menghitung semuanya.
$newsCount = db_one(
    $isAdmin ? 'SELECT COUNT(*) AS total FROM news' : 'SELECT COUNT(*) AS total FROM news WHERE author_id = ?',
    $isAdmin ? [] : [$user['id']]
)['total'];
$tournamentCount = db_one(
    $isAdmin ? 'SELECT COUNT(*) AS total FROM tournaments' : 'SELECT COUNT(*) AS total FROM tournaments WHERE created_by = ?',
    $isAdmin ? [] : [$user['id']]
)['total'];
$teamCount = db_one('SELECT COUNT(*) AS total FROM teams')['total'];

$pageTitle = 'Dashboard';
require ROOT . '/templates/header.php';
?>
<h1>Dashboard</h1>
<p class="muted">Login sebagai <b><?= e($user['display_name']) ?></b> (<?= e($user['role']) ?>).
    <?= $isAdmin ? 'Admin bisa mengelola semua konten.' : 'Editor hanya bisa mengelola konten miliknya sendiri.' ?></p>
<div class="stat-grid">
    <a class="card stat" href="/manage/news.php"><b><?= e($newsCount) ?></b><span><?= $isAdmin ? 'Semua berita' : 'Berita saya' ?></span></a>
    <a class="card stat" href="/manage/tournaments.php"><b><?= e($tournamentCount) ?></b><span><?= $isAdmin ? 'Semua turnamen' : 'Turnamen saya' ?></span></a>
    <a class="card stat" href="/manage/teams.php"><b><?= e($teamCount) ?></b><span>Tim</span></a>
    <?php if ($isAdmin): ?>
        <a class="card stat" href="/admin/users.php"><b>Users</b><span>Kelola user & role</span></a>
        <a class="card stat" href="/admin/comments.php"><b>Komentar</b><span>Moderasi komentar</span></a>
    <?php endif; ?>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
