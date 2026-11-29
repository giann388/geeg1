<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render_error(405, 'Method not allowed.');
}
$user = require_login();

$commentId = input_int($_POST, 'comment_id');
$comment = $commentId === null ? null : db_one(
    'SELECT c.id, c.user_id, c.news_id, n.author_id AS news_author_id
     FROM comments c JOIN news n ON n.id = c.news_id WHERE c.id = ?',
    [$commentId]
);
if (!$comment) {
    render_error(404, 'Comment not found.');
}

// Cek ownership di server. Tombol "Hapus" yang disembunyikan di UI tidak cukup,
// karena comment_id bisa diganti manual di request.
if (!can_delete_comment($user, (int) $comment['user_id'], (int) $comment['news_author_id'])) {
    render_error(403, 'You are not allowed to delete this comment.');
}

db_run('DELETE FROM comments WHERE id = ?', [$comment['id']]);
flash('success', 'Comment deleted.');

if (input_str($_POST, 'return') === 'admin' && $user['role'] === 'admin') {
    redirect('/admin/comments.php');
}
redirect('/article.php?id=' . $comment['news_id'] . '#comments');
