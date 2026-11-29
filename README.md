# ACECAST

Website berita dan turnamen Valorant. Dibuat dengan PHP, MySQL, dan Apache, dijalankan pakai Docker.

## Yang perlu diinstall

- Docker Desktop

## Cara menjalankan

1. Buka Docker Desktop dan tunggu sampai statusnya running.

2. Buka terminal di folder project ini.

3. Buat file `.env` dari contohnya:
   ```
   copy .env.example .env
   ```
   Buka file `.env`, lalu ganti `DB_PASS` dan `DB_ROOT_PASS` dengan password bebas.

4. Jalankan web-nya:
   ```
   docker compose up -d --build
   ```

5. Isi database dengan data awal (cukup sekali):
   ```
   docker compose exec app php database/setup.php
   ```

6. Buka http://localhost:8080 di browser.

## Akun untuk login

| Username | Password | Role |
|---|---|---|
| ghian | ghian6767 | Admin |
| dafi | dafi6767 | Editor |
| marcel | marcel6767 | Member |

Password bisa diganti di file `.env`, lalu jalankan lagi langkah 4 dan 5.

## Perintah lain

- Menyalakan lagi (misalnya setelah restart laptop): `docker compose up -d`
- Mematikan: `docker compose stop`
- Reset semua data ke awal: `docker compose exec app php database/setup.php`
