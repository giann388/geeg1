<?php $user = current_user(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Home') . ' · ACECAST') ?></title>
    <?php // ?v= berubah setiap style.css diubah, jadi browser tidak memakai versi lama dari cache. ?>
    <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(ROOT . '/public/assets/style.css') ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/">ACE<span>CAST</span></a>
        <nav class="nav">
            <a href="/news.php">News</a>
            <a href="/matches.php">Matches</a>
            <a href="/tournaments.php">Tournaments</a>
        </nav>
        <div class="nav-user">
            <?php if ($user): ?>
                <?php if (in_array($user['role'], ['editor', 'admin'], true)): ?>
                    <a href="/manage/">Dashboard</a>
                <?php endif; ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="/admin/users.php">Admin</a>
                <?php endif; ?>
                <a href="/account.php"><?= e($user['display_name']) ?>
                    <span class="badge badge-<?= e($user['role']) ?>"><?= e($user['role']) ?></span></a>
                <form method="post" action="/logout.php" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button">Logout</button>
                </form>
            <?php else: ?>
                <a href="/login.php">Login</a>
                <a class="btn btn-small" href="/register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="container">
<?php foreach (take_flashes() as $flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
