<?php
require __DIR__ . '/../src/bootstrap.php';

$latestNews = db_all(
    "SELECT n.id, n.title, n.body, n.image, n.published_at, u.display_name AS author
     FROM news n JOIN users u ON u.id = n.author_id
     WHERE n.status = 'published'
     ORDER BY n.published_at DESC LIMIT 5"
);
$upcoming = db_all(MATCH_SELECT . " WHERE m.status = 'scheduled' ORDER BY m.scheduled_at ASC LIMIT 5");
$results = db_all(MATCH_SELECT . " WHERE m.status = 'completed' ORDER BY m.scheduled_at DESC LIMIT 5");

$pageTitle = 'Home';
require ROOT . '/templates/header.php';
?>
<div class="home-grid">
    <section>
        <div class="section-head"><h2>Latest news</h2><a href="/news.php">All news →</a></div>
        <?php foreach ($latestNews as $i => $item): ?>
            <a class="news-card<?= $i === 0 ? ' featured' : '' ?>" href="/article.php?id=<?= e($item['id']) ?>">
                <?php if ($item['image']): ?>
                    <img src="<?= e(image_url($item['image'])) ?>" alt="">
                <?php endif; ?>
                <div>
                    <h3><?= e($item['title']) ?></h3>
                    <p><?= e(excerpt($item['body'], $i === 0 ? 220 : 120)) ?></p>
                    <small><?= e($item['author']) ?> · <?= e(format_datetime($item['published_at'])) ?></small>
                </div>
            </a>
        <?php endforeach; ?>
        <?php if (!$latestNews): ?><p class="muted">No news yet.</p><?php endif; ?>
    </section>
    <aside>
        <div class="section-head"><h2>Upcoming</h2><a href="/matches.php">All →</a></div>
        <div class="card flush">
            <?php foreach ($upcoming as $match) require ROOT . '/templates/match_row.php'; ?>
            <?php if (!$upcoming): ?><p class="muted pad">No scheduled matches.</p><?php endif; ?>
        </div>
        <div class="section-head"><h2>Results</h2></div>
        <div class="card flush">
            <?php foreach ($results as $match) require ROOT . '/templates/match_row.php'; ?>
            <?php if (!$results): ?><p class="muted pad">No results yet.</p><?php endif; ?>
        </div>
    </aside>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
