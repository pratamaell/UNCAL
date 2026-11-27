# UNCAL Web

PHP 8.5 native dengan MVC buatan sendiri (tanpa Laravel/Composer) dan PostgreSQL.

## Menjalankan
1. Salin `.env.example` menjadi `.env`, isi `DB_PASSWORD` dan `DEMO_PASSWORD`.
2. Buat database `uncal` milik role `uncal` di PostgreSQL.
3. Jalankan dari folder ini:

```
php database/migrate.php
php database/seed.php
php tests/run.php
php -S localhost:8000 -t public
```

Akun demo: `admin@uncal.test`, `pengelola@uncal.test`, `wisatawan@uncal.test` (kata sandi = `DEMO_PASSWORD`).

## Struktur
- `public/index.php` front controller → `bootstrap/app.php` → `App\Core\Router` → controller → model → view.
- `app/Core` inti framework, `app/Models` model (User → Wisatawan/Pengelola/Admin, Listing → TempatWisata/Umkm).
- Perubahan skema hanya lewat file baru di `database/migrations/`.
