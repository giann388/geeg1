<?php
require __DIR__ . '/../src/bootstrap.php';
require ROOT . '/src/upload.php';

// Nama file harus persis format buatan server (32 hex + ekstensi gambar),
// jadi "../../config/config.php" atau nama aneh lain langsung ditolak (path traversal).
$name = input_str($_GET, 'f');
if (!preg_match(UPLOAD_NAME_PATTERN, $name, $match) || !is_file(upload_dir() . '/' . $name)) {
    render_error(404, 'Gambar tidak ditemukan.');
}

$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $types[$match[1]]);
header('Content-Length: ' . filesize(upload_dir() . '/' . $name));
header('Cache-Control: private, max-age=86400');
readfile(upload_dir() . '/' . $name);
