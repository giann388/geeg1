<?php
require __DIR__ . '/../../src/bootstrap.php';

require_role('admin');

$comments = db_all(
    'SELECT c.id, c.body, c.created_at, c.news_id, u.display_name, u.username, n.title AS news_title
     FROM comments c
     JOIN users u ON u.id = c.user_id
     JOIN news n ON n.id = c.news_id
     ORDER BY c.created_at DESC LIMIT 100'
);

$pageTitle = 'Moderasi komentar';
require ROOT . '/templates/header.php';
?>
<div class="section-head">
    <h1>Moderasi komentar</h1>
    <a href="/admin/users.php">← Kelola user</a>
</div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Komentar</th><th>User</th><th>Berita</th><th>Waktu</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($comments as $c): ?>
            <tr>
                <td class="comment-cell"><?= e(excerpt($c['body'], 200)) ?></td>
                <td>@<?= e($c['username']) ?></td>
                <td><a href="/article.php?id=<?= e($c['news_id']) ?>#comments"><?= e(excerpt($c['news_title'], 40)) ?></a></td>
                <td><?= e(format_datetime($c['created_at'])) ?></td>
                <td class="actions">
                    <form method="post" action="/comment_delete.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="comment_id" value="<?= e($c['id']) ?>">
                        <input type="hidden" name="return" value="admin">
                        <button type="submit" class="link-button danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$comments): ?><tr><td colspan="5" class="muted">Belum ada komentar.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
