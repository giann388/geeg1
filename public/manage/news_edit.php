<?php
require __DIR__ . '/../../src/bootstrap.php';
require ROOT . '/src/upload.php';

$user = require_role('editor', 'admin');

$id = input_int($_GET, 'id');
$news = null;
if ($id !== null) {
    $news = db_one('SELECT * FROM news WHERE id = ?', [$id]);
    if (!$news) {
        render_error(404, 'Berita tidak ditemukan.');
    }
    // Dicek untuk GET maupun POST. Editor A yang membuka ?id=<berita editor B> akan ditolak di sini.
    if (!can_manage_news($user, $news)) {
        render_error(403, 'Kamu hanya boleh mengedit berita milikmu sendiri.');
    }
}

$errors = [];
$form = [
    'title' => $news['title'] ?? '',
    'body' => $news['body'] ?? '',
    'status' => $news['status'] ?? 'draft',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'title' => input_str($_POST, 'title'),
        'body' => input_str($_POST, 'body'),
        'status' => input_str($_POST, 'status'),
    ];
    $removeImage = isset($_POST['remove_image']);

    if (!length_between($form['title'], 5, 150)) {
        $errors[] = 'Judul 5–150 karakter.';
    }
    if (!length_between($form['body'], 20, 20000)) {
        $errors[] = 'Isi berita 20–20.000 karakter.';
    }
    if (!in_array($form['status'], ['draft', 'published'], true)) {
        $errors[] = 'Status tidak valid.';
    }

    $newImage = null;
    if (!$errors) {
        [$newImage, $uploadError] = save_uploaded_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if ($uploadError) {
            $errors[] = $uploadError;
        }
    }

    if (!$errors) {
        $image = $news['image'] ?? null;
        if ($newImage || $removeImage) {
            delete_uploaded_image($image);
            $image = $newImage;
        }

        if ($news === null) {
            // author_id diambil dari session, bukan dari form.
            db_run(
                'INSERT INTO news (author_id, title, body, image, status, published_at)
                 VALUES (?, ?, ?, ?, ?, IF(? = \'published\', NOW(), NULL))',
                [$user['id'], $form['title'], $form['body'], $image, $form['status'], $form['status']]
            );
            $id = (int) db()->lastInsertId();
            flash('success', 'Berita dibuat.');
        } else {
            // published_at hanya diisi saat pertama kali dipublish.
            db_run(
                'UPDATE news SET title = ?, body = ?, image = ?, status = ?,
                     published_at = IF(? = \'published\', COALESCE(published_at, NOW()), published_at)
                 WHERE id = ?',
                [$form['title'], $form['body'], $image, $form['status'], $form['status'], $news['id']]
            );
            flash('success', 'Berita disimpan.');
        }
        redirect('/manage/news_edit.php?id=' . $id);
    }
}

$pageTitle = $news ? 'Edit berita' : 'Tulis berita';
require ROOT . '/templates/header.php';
?>
<div class="section-head">
    <h1><?= e($pageTitle) ?></h1>
    <a href="/manage/news.php">← Kembali</a>
</div>
<?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
<section class="card">
    <form method="post" enctype="multipart/form-data"
          action="/manage/news_edit.php<?= $news ? '?id=' . e($news['id']) : '' ?>">
        <?= csrf_field() ?>
        <label>Judul
            <input type="text" name="title" value="<?= e($form['title']) ?>" required maxlength="150">
        </label>
        <label>Isi berita
            <textarea name="body" rows="12" required maxlength="20000"><?= e($form['body']) ?></textarea>
        </label>
        <label>Gambar <small>(JPG/PNG/WEBP, maks 2 MB)</small>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        </label>
        <?php if (!empty($news['image'])): ?>
            <div class="current-image">
                <img src="<?= e(image_url($news['image'])) ?>" alt="">
                <label class="checkbox"><input type="checkbox" name="remove_image" value="1"> Hapus gambar ini</label>
            </div>
        <?php endif; ?>
        <label>Status
            <select name="status">
                <option value="draft"<?= $form['status'] === 'draft' ? ' selected' : '' ?>>Draft</option>
                <option value="published"<?= $form['status'] === 'published' ? ' selected' : '' ?>>Published</option>
            </select>
        </label>
        <button type="submit" class="btn">Simpan</button>
        <?php if ($news): ?><a class="btn btn-ghost" href="/article.php?id=<?= e($news['id']) ?>">Lihat berita</a><?php endif; ?>
    </form>
</section>
<?php require ROOT . '/templates/footer.php'; ?>
