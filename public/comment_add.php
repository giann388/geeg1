<?php
require __DIR__ . '/../src/bootstrap.php';

const COMMENT_COOLDOWN_SECONDS = 15;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render_error(405, 'Method not allowed.');
}
$user = require_login();

$newsId = input_int($_POST, 'news_id');
$news = $newsId === null ? null : db_one("SELECT id FROM news WHERE id = ? AND status = 'published'", [$newsId]);
if (!$news) {
    render_error(404, 'News article not found.');
}

$body = input_str($_POST, 'body');
$back = '/article.php?id=' . $news['id'] . '#comments';

if (!length_between($body, 1, 1000)) {
    flash('error', 'Comment is required (max 1000 characters).');
    redirect($back);
}

$recent = db_one(
    'SELECT id FROM comments WHERE user_id = ? AND created_at > NOW() - INTERVAL ' . COMMENT_COOLDOWN_SECONDS . ' SECOND LIMIT 1',
    [$user['id']]
);
if ($recent) {
    flash('error', 'Please wait a moment before posting another comment.');
    redirect($back);
}

// Disimpan apa adanya (tidak di-escape di sini). Escaping dilakukan saat output, sesuai konteksnya.
db_run('INSERT INTO comments (news_id, user_id, body) VALUES (?, ?, ?)', [$news['id'], $user['id'], $body]);
flash('success', 'Comment posted.');
redirect($back);
