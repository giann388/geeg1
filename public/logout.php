<?php
require __DIR__ . '/../src/bootstrap.php';

// Logout hanya lewat POST (+ CSRF dari bootstrap). Kalau GET, link/gambar di situs lain bisa me-logout user.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render_error(405, 'Method tidak diizinkan.');
}

logout_user();
session_start();
flash('success', 'Kamu sudah logout.');
redirect('/');
