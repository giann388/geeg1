<?php
require __DIR__ . '/../src/bootstrap.php';

const NEWS_PER_PAGE = 6;

$q = mb_substr(input_str($_GET, 'q'), 0, 100);

// Nama kolom/arah ORDER BY tidak bisa dijadikan parameter (?), jadi user hanya memilih KEY dari whitelist.
// Potongan SQL-nya selalu berasal dari array ini, tidak pernah dari input.
$sorts = [
    'newest' => ['label' => 'Newest', 'sql' => 'n.published_at DESC'],
    'oldest' => ['label' => 'Oldest', 'sql' => 'n.published_at ASC'],
    'title' => ['label' => 'Title A–Z', 'sql' => 'n.title ASC'],
];
$sort = input_str($_GET, 'sort');
if (!isset($sorts[$sort])) {
    $sort = 'newest';
}
$page = max(1, input_int($_GET, 'page') ?? 1);

$where = "n.status = 'published'";
$params = [];
if ($q !== '') {
    $where .= ' AND n.title LIKE ?';
    // % dan _ di-escape supaya dianggap karakter biasa, bukan wildcard.
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}

$total = (int) db_one("SELECT COUNT(*) AS total FROM news n WHERE $where", $params)['total'];
$pages = max(1, (int) ceil($total / NEWS_PER_PAGE));
$page = min($page, $pages);

$news = db_all(
    "SELECT n.id, n.title, n.body, n.image, n.published_at, u.display_name AS author,
            (SELECT COUNT(*) FROM comments c WHERE c.news_id = n.id) AS comment_count
     FROM news n JOIN users u ON u.id = n.author_id
     WHERE $where
     ORDER BY {$sorts[$sort]['sql']}
     LIMIT ? OFFSET ?",
    [...$params, NEWS_PER_PAGE, ($page - 1) * NEWS_PER_PAGE]
);

$pageTitle = 'News';
require ROOT . '/templates/header.php';
?>
<div class="section-head"><h1>News</h1></div>
<form class="toolbar" method="get" action="/news.php">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search news titles..." maxlength="100">
    <select name="sort">
        <?php foreach ($sorts as $key => $option): ?>
            <option value="<?= e($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($option['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Search</button>
</form>

<?php if ($q !== ''): ?>
    <p class="muted"><?= $total ?> results for "<b><?= e($q) ?></b>"</p>
<?php endif; ?>

<div class="news-list">
    <?php foreach ($news as $item): ?>
        <a class="news-card" href="/article.php?id=<?= e($item['id']) ?>">
            <?php if ($item['image']): ?><img src="<?= e(image_url($item['image'])) ?>" alt=""><?php endif; ?>
            <div>
                <h3><?= e($item['title']) ?></h3>
                <p><?= e(excerpt($item['body'])) ?></p>
                <small><?= e($item['author']) ?> · <?= e(format_datetime($item['published_at'])) ?>
                    · <?= e($item['comment_count']) ?> <?= $item['comment_count'] == 1 ? 'comment' : 'comments' ?></small>
            </div>
        </a>
    <?php endforeach; ?>
    <?php if (!$news): ?><p class="muted">No matching news.</p><?php endif; ?>
</div>

<?php if ($pages > 1): ?>
    <nav class="pagination">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a class="<?= $p === $page ? 'active' : '' ?>"
               href="/news.php?<?= e(http_build_query(['q' => $q, 'sort' => $sort, 'page' => $p])) ?>"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php require ROOT . '/templates/footer.php'; ?>
