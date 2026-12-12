# Deploy NontonYuk Laravel ke Render (gratis)

Project ini sudah disiapkan untuk online di Render memakai Docker +
PostgreSQL. File yang dipakai:

- `Dockerfile` — image PHP 8.3 + Apache, document root `public/`
- `docker/entrypoint.sh` — saat pertama kali jalan melawan database kosong,
  otomatis menjalankan `database/sql/01_schema.sql`, `02_seed.sql`,
  `05_seed_200_movies.sql`, dan `06_audit_fixes.sql`, lalu menyegarkan
  jadwal tayang ke hari ini (`php artisan nontonyuk:schedule`)
- `render.yaml` — Blueprint: 1 web service gratis + 1 PostgreSQL gratis
  (region Singapore), semua environment variable sudah terhubung

## Langkah deploy

1. Push file-file di atas ke GitHub (`Dockerfile`, `.dockerignore`,
   `docker/entrypoint.sh`, `render.yaml`, `DEPLOY.md`, dan perubahan
   `bootstrap/app.php` untuk trust proxy).
2. Buka https://render.com, daftar/masuk pakai akun GitHub.
3. Klik **New → Blueprint**, pilih repo `NontonYuk-Laravel`.
4. Pastikan kedua resource bertuliskan **Free**, lalu klik
   **Deploy Blueprint**.
5. Tunggu build selesai (beberapa menit). URL publiknya berbentuk
   `https://nontonyuk-laravel.onrender.com` (nama bisa sedikit berbeda
   kalau sudah dipakai orang lain).
6. Buka URL-nya. Login demo dari seed: `admin@nontonyuk.id` /
   `password123` — ganti password ini kalau situsnya dipakai serius.

## Catatan tier gratis Render

- Web service tidur setelah 15 menit tanpa trafik; kunjungan pertama
  berikutnya menunggu sekitar 1 menit sampai bangun. Buka situsnya
  sebentar sebelum presentasi/demo.
- Database PostgreSQL gratis kedaluwarsa 30 hari setelah dibuat
  (ada masa tenggang 14 hari untuk upgrade sebelum data dihapus).
  Untuk jangka panjang, arahkan `DB_URL` ke Supabase PostgreSQL yang
  sudah dipakai project ini, atau upgrade database Render.
- Kalau memakai Supabase, hapus bagian `databases:` dan `fromDatabase`
  di `render.yaml`, lalu isi `DB_URL` manual di dashboard Render dengan
  connection string Supabase (Transaction Pooler, port 6543). Jangan
  commit kredensial database ke Git.

## Menjalankan lokal

```bash
composer install
cp .env.example .env   # isi kredensial PostgreSQL/Supabase
php artisan key:generate
php artisan serve      # http://127.0.0.1:8000
```
