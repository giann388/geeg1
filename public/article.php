<?php
require __DIR__ . '/../src/bootstrap.php';

$user = current_user();
$id = input_int($_GET, 'id');
$article = $id === null ? null : db_one(
    'SELECT n.*, u.display_name AS author FROM news n JOIN users u ON u.id = n.author_id WHERE n.id = ?',
    [$id]
);

// Draft hanya untuk pemilik dan admin. Balas 404 (bukan 403) supaya orang lain tidak tahu draft itu ada.
if (!$article || ($article['status'] !== 'published' && !($user && can_manage_news($user, $article)))) {
    render_error(404, 'News article not found.');
}

$comments = db_all(
    'SELECT c.id, c.body, c.created_at, c.user_id, u.display_name, u.role
     FROM comments c JOIN users u ON u.id = c.user_id
     WHERE c.news_id = ? ORDER BY c.created_at ASC, c.id ASC',
    [$article['id']]
);

$pageTitle = $article['title'];
require ROOT . '/templates/header.php';
?>
<article class="card article">
    <?php if ($article['status'] === 'draft'): ?>
        <div class="flash flash-info">This is still a draft. Only you (the author) and admins can see it.</div>
    <?php endif; ?>
    <h1><?= e($article['title']) ?></h1>
    <p class="muted">By <?= e($article['author']) ?> · <?= e(format_datetime($article['published_at'] ?? $article['created_at'])) ?>
        <?php if ($user && can_manage_news($user, $article)): ?>
            · <a href="/manage/news_edit.php?id=<?= e($article['id']) ?>">Edit article</a>
        <?php endif; ?>
    </p>
    <?php if ($article['image']): ?>
        <img class="article-image" src="<?= e(image_url($article['image'])) ?>" alt="">
    <?php endif; ?>
    <div class="article-body"><?= article_body_html($article['body']) ?></div>
</article>

<section class="card" id="comments">
    <h2>Comments (<?= count($comments) ?>)</h2>
    <?php foreach ($comments as $comment): ?>
        <div class="comment">
            <div class="comment-head">
                <b><?= e($comment['display_name']) ?></b>
                <?php if ($comment['role'] !== 'member'): ?>
                    <span class="badge badge-<?= e($comment['role']) ?>"><?= e($comment['role']) ?></span>
                <?php endif; ?>
                <small><?= e(format_datetime($comment['created_at'])) ?></small>
                <?php if ($user && can_delete_comment($user, (int) $comment['user_id'], (int) $article['author_id'])): ?>
                    <form method="post" action="/comment_delete.php" class="inline right">
                        <?= csrf_field() ?>
                        <input type="hidden" name="comment_id" value="<?= e($comment['id']) ?>">
                        <button type="submit" class="link-button danger">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php // Komentar selalu di-escape: payload <script> tampil sebagai teks biasa. ?>
            <p><?= nl2br(e($comment['body'])) ?></p>
        </div>
    <?php endforeach; ?>
    <?php if (!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?>

    <?php if ($article['status'] !== 'published'): ?>
        <p class="muted">Comments open once the article is published.</p>
    <?php elseif ($user): ?>
        <form method="post" action="/comment_add.php" class="comment-form">
            <?= csrf_field() ?>
            <input type="hidden" name="news_id" value="<?= e($article['id']) ?>">
            <textarea name="body" rows="3" maxlength="1000" required placeholder="Write a comment..."></textarea>
            <button type="submit" class="btn">Post comment</button>
        </form>
    <?php else: ?>
        <p class="muted"><a href="/login.php">Login</a> to join the discussion.</p>
    <?php endif; ?>
</section>
<?php require ROOT . '/templates/footer.php'; ?>
