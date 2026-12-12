# NontonYuk (Laravel)

Aplikasi pemesanan tiket bioskop Medan. Versi Laravel ini memakai **database Supabase PostgreSQL yang sama** dengan versi CodeIgniter 4 (`NontonYuk`), dengan kontrak API, UI, dan aset yang identik.

- Dokumentasi API: [ReadmeAPI.md](ReadmeAPI.md)
- Skema database: [sekemadatabse.md](sekemadatabse.md) dan skrip SQL di [database/sql/](database/sql/)

## Fitur

- Katalog 204 film, 19 genre, jadwal tayang per studio/bioskop.
- Pilih kursi, booking atomik (`FOR UPDATE` + unique constraint, anti double-booking), batalkan tiket.
- Login/registrasi dengan token Bearer, role `customer` dan `admin`.
- Panel admin: film, jadwal (anti bentrok, termasuk lintas tengah malam), transaksi, dashboard.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`
- Composer
- Akses ke database Supabase PostgreSQL (SSL)

## Instalasi

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Isi `.env` (bagian database dari Supabase → Connect → Transaction pooler):

```env
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=pgsql
DB_HOST=aws-0-REGION.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF
DB_PASSWORD=...
DB_SSLMODE=require
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Database sudah berisi skema dan data. Jika membuat database baru, jalankan berurutan file di [database/sql/](database/sql/) (`01_schema.sql` sampai `06_audit_fixes.sql`) lewat Supabase SQL Editor.

## Menjalankan

```powershell
php artisan serve
```

Buka `http://localhost:8000`.

| Halaman | URL |
| --- | --- |
| Beranda / Sedang Tayang | `/` |
| Pesan tiket | `/booking/{movieId}` |
| Tiket saya | `/my-tickets` |
| Admin | `/admin` |

Akun demo (password `password123`): `admin@nontonyuk.id`, `satria@nontonyuk.id`, `hafitz@nontonyuk.id`.

Sinkronkan jadwal tayang ke hari ini:

```powershell
php artisan nontonyuk:schedule
```

## Gambar & Aset

Gambar **tidak dikirim lewat API**. API hanya mengembalikan path teks (mis. `/posters/dune2.jpg`); browser lalu mengunduh file statis tersebut langsung dari folder `public/`.

```
public/
├── posters/      204 poster 600x900 (.jpg)
├── backdrops/    204 backdrop 1280x720 (.jpg)
├── favicon.ico
└── assets/js/    api.js ui.js auth.js home.js booking.js tickets.js admin.js
```

Alurnya: `GET /api/movies` → `poster_path: "/posters/dune2.jpg"` → `ui.js` (`posterUrl()`) membentuk URL → `<img src>` memuat `public/posters/dune2.jpg`. Jika file gagal dimuat, UI menampilkan placeholder gradien. Path admin divalidasi (`/posters/…`, `/backdrops/…`, atau `https://`; tanpa `..`).

## Struktur Singkat

```
app/Http/Controllers/Api/   Auth, Bioskop, Booking, Admin (+ BaseApiController)
app/Http/Controllers/WebController.php
app/Http/Middleware/        CorsMiddleware (security headers), ApiAuthMiddleware
app/Support/ApiAuth.php     identitas user dari token
app/Console/Commands/       RefreshSchedule (nontonyuk:schedule)
routes/web.php, routes/api.php
resources/views/            layout, partials, halaman Blade
```

## Keamanan

Query berparameter, token API disimpan sebagai hash SHA-256, rate-limit login/registrasi, email case-insensitive, CORS terkontrol (`CORS_ALLOWED_ORIGINS`), header keamanan, anti-IDOR pada pembatalan tiket, validasi path media.

## Pengujian

```powershell
php vendor/phpunit/phpunit/phpunit
```

Catatan PHP 8.6: peringatan *deprecated* dari vendor Laravel disembunyikan di `public/index.php` dan `artisan`; tidak memengaruhi fungsi.
