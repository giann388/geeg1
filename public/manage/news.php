<?php
require __DIR__ . '/../../src/bootstrap.php';
require ROOT . '/src/upload.php';

$user = require_role('editor', 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input_str($_POST, 'action') === 'delete') {
    $id = input_int($_POST, 'id');
    $news = $id === null ? null : db_one('SELECT id, author_id, image FROM news WHERE id = ?', [$id]);
    if (!$news) {
        render_error(404, 'Berita tidak ditemukan.');
    }
    // Ownership dicek ulang di server: editor yang mengganti id di request tetap ditolak (IDOR).
    if (!can_manage_news($user, $news)) {
        render_error(403, 'Kamu hanya boleh menghapus berita milikmu sendiri.');
    }
    db_run('DELETE FROM news WHERE id = ?', [$news['id']]);
    delete_uploaded_image($news['image']);
    flash('success', 'Berita dihapus.');
    redirect('/manage/news.php');
}

$sql = 'SELECT n.id, n.title, n.status, n.published_at, n.created_at, n.author_id, u.display_name AS author
        FROM news n JOIN users u ON u.id = n.author_id';
$news = $user['role'] === 'admin'
    ? db_all($sql . ' ORDER BY n.created_at DESC')
    : db_all($sql . ' WHERE n.author_id = ? ORDER BY n.created_at DESC', [$user['id']]);

$pageTitle = 'Kelola berita';
require ROOT . '/templates/header.php';
?>
<div class="section-head">
    <h1><?= $user['role'] === 'admin' ? 'Semua berita' : 'Berita saya' ?></h1>
    <a class="btn" href="/manage/news_edit.php">+ Tulis berita</a>
</div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Judul</th><th>Penulis</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($news as $item): ?>
            <tr>
                <td><a href="/article.php?id=<?= e($item['id']) ?>"><?= e($item['title']) ?></a></td>
                <td><?= e($item['author']) ?></td>
                <td><span class="status status-<?= e($item['status']) ?>"><?= e($item['status']) ?></span></td>
                <td><?= e(format_datetime($item['published_at'] ?? $item['created_at'], 'd M Y')) ?></td>
                <td class="actions">
                    <a href="/manage/news_edit.php?id=<?= e($item['id']) ?>">Edit</a>
                    <form method="post" action="/manage/news.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                        <button type="submit" class="link-button danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$news): ?><tr><td colspan="5" class="muted">Belum ada berita.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require ROOT . '/templates/footer.php'; ?>
