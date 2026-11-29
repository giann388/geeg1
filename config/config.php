<?php
// Semua secret dibaca dari environment variable (diisi docker-compose dari file .env yang di-ignore),
// jadi file ini tidak berisi credential dan aman untuk di-commit.
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'db',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'esports_secprog',
        'user' => (string) getenv('DB_USER'),
        'pass' => (string) getenv('DB_PASS'),
    ],

    // Default mati. Hanya true kalau APP_DEBUG=true di .env.
    'debug' => getenv('APP_DEBUG') === 'true',

    // Password akun demo per role, dipakai database/setup.php.
    'demo_passwords' => [
        'admin' => (string) getenv('ADMIN_PASSWORD'),
        'editor' => (string) getenv('EDITOR_PASSWORD'),
        'member' => (string) getenv('MEMBER_PASSWORD'),
    ],
];
