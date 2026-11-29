<?php
declare(strict_types=1);

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;
const UPLOAD_MAX_DIMENSION = 4000;
const UPLOAD_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const UPLOAD_NAME_PATTERN = '/^[a-f0-9]{32}\.(jpg|png|webp)$/';

// Di luar public/, jadi file upload tidak pernah bisa diakses (apalagi dieksekusi) langsung lewat URL.
function upload_dir(): string
{
    return ROOT . '/storage/uploads';
}

/**
 * Validasi dan simpan gambar upload.
 * Return [namaFile, null] kalau berhasil, [null, null] kalau tidak ada file, [null, pesanError] kalau ditolak.
 */
function save_uploaded_image(mixed $file): array
{
    // Kalau client mengirim image[]=..., struktur $_FILES jadi array bertingkat. Tolak saja.
    if (!is_array($file) || !is_int($file['error'] ?? null)) {
        return [null, 'Upload tidak valid.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'Ukuran gambar maksimal 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'Upload gagal, coba lagi.'];
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return [null, 'Ukuran gambar maksimal 2 MB.'];
    }

    // Tipe file ditentukan dari ISI file (magic bytes), bukan dari nama/ekstensi atau MIME yang dikirim browser.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime])) {
        return [null, 'File harus berupa gambar JPG, PNG, atau WEBP.'];
    }
    // Cek kedua: file harus benar-benar bisa dibaca sebagai gambar dengan ukuran wajar.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || $info['mime'] !== $mime
        || $info[0] > UPLOAD_MAX_DIMENSION || $info[1] > UPLOAD_MAX_DIMENSION) {
        return [null, 'File gambar rusak atau dimensinya terlalu besar (maks 4000×4000).'];
    }

    // Nama asli dari user dibuang. Nama acak mencegah path traversal (../../) dan menimpa file lain.
    $filename = bin2hex(random_bytes(16)) . '.' . UPLOAD_TYPES[$mime];
    if (!is_dir(upload_dir())) {
        mkdir(upload_dir(), 0700, true);
    }
    if (!move_uploaded_file($file['tmp_name'], upload_dir() . '/' . $filename)) {
        return [null, 'Upload gagal, coba lagi.'];
    }
    return [$filename, null];
}

function delete_uploaded_image(?string $filename): void
{
    if ($filename === null || !preg_match(UPLOAD_NAME_PATTERN, $filename)) {
        return;
    }
    $path = upload_dir() . '/' . $filename;
    if (is_file($path)) {
        unlink($path);
    }
}
