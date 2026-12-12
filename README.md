<div align="center">

# NontonYuk (Laravel 12)

<img src="docs/readme/hero-banner.svg" alt="NontonYuk (Laravel 12) — Sistem Pemesanan Tiket Bioskop Medan" width="100%"/>

[![Laravel 12](https://img.shields.io/badge/Framework-Laravel%2012.x-9EE82A?style=flat-square&logo=laravel&logoColor=FF2D20&labelColor=134E2A)](https://laravel.com)
[![PHP 8.2–8.6](https://img.shields.io/badge/PHP-8.2%20--%208.6-E3F9B5?style=flat-square&logo=php&logoColor=9EE82A&labelColor=1A1D1F)](https://www.php.net)
[![PostgreSQL 3NF](https://img.shields.io/badge/Supabase-PostgreSQL%203NF-0F6B54?style=flat-square&logo=postgresql&logoColor=9EE82A&labelColor=1A1D1F)](sekemadatabse.md)
[![Katalog Film](https://img.shields.io/badge/Katalog-204%20Film%20%C2%B7%20408%20Gambar-E3F9B5?style=flat-square&labelColor=134E2A)](#mekanisme-gambar--aset-statis)
[![REST API](https://img.shields.io/badge/Dokumentasi-REST%20API-9EE82A?style=flat-square&labelColor=1A1D1F)](ReadmeAPI.md)

**Aplikasi web pemesanan tiket bioskop Kota Medan berbasis framework Laravel 12 & arsitektur Client-Server.**  
Berbagi satu basis data **Supabase PostgreSQL (3NF)** yang sama dengan edisi CodeIgniter 4 (`NontonYuk`), dengan kontrak JSON API, antarmuka pengguna, dan perlindungan konkurensi kursi yang identik.

[Implementasi Laravel 12](#implementasi-framework-laravel-12) · [Instalasi Cepat](#instalasi--konfigurasi) · [Anti Double-Booking](#arsitektur--transaksi-anti-double-booking) · [Skema Database 3NF](sekemadatabse.md) · [Referensi REST API](ReadmeAPI.md)

</div>

---

## Gambaran Proyek

**NontonYuk (Laravel)** memisahkan tanggung jawab antara kerangka tampilan (*Blade HTML shell*), logika interaksi sisi klien (*Vanilla JavaScript modules*), layanan data (*stateless JSON REST API*), serta integritas relasional di tingkat database PostgreSQL. Seluruh halaman web dimuat ringan, lalu berinteraksi ke endpoint `/api/*` menggunakan autentikasi token `Bearer` tanpa bergantung pada sesi halaman tradisional.

Karena edisi Laravel ini dan edisi CodeIgniter 4 menunjuk ke cluster Supabase PostgreSQL yang sama (zona waktu `Asia/Jakarta` / WIB), setiap penambahan film, perubahan jadwal tayang, pemesanan kursi, maupun pembatalan tiket pada salah satu aplikasi langsung tercermin secara *real-time* di aplikasi lainnya.

<table>
  <tr>
    <td width="25%" align="center">
      <img src="public/posters/dune2.jpg" alt="Dune: Part Two" width="170"/><br/>
      <sub><b>Dune: Part Two</b><br/>Sci-Fi · Action · 166 mnt</sub>
    </td>
    <td width="25%" align="center">
      <img src="public/posters/agaklaen2.jpg" alt="Agak Laen 2: Misi Medan" width="170"/><br/>
      <sub><b>Agak Laen 2: Misi Medan</b><br/>Comedy · Drama · 118 mnt</sub>
    </td>
    <td width="25%" align="center">
      <img src="public/posters/secretwars.jpg" alt="Avengers: Secret Wars" width="170"/><br/>
      <sub><b>Avengers: Secret Wars</b><br/>Action · Sci-Fi · 155 mnt</sub>
    </td>
    <td width="25%" align="center">
      <img src="public/posters/pengabdi3.jpg" alt="Pengabdi Setan 3: Komuni" width="170"/><br/>
      <sub><b>Pengabdi Setan 3: Komuni</b><br/>Horror · Drama · 124 mnt</sub>
    </td>
  </tr>
</table>

<sub>Contoh 4 dari <b>204 poster resmi (600×900)</b> dan <b>204 backdrop (1280×720)</b> yang tersimpan lokal di dalam repositori ini.</sub>

---

## Implementasi Framework Laravel 12

<div align="center">
  <img src="docs/readme/laravel-stack.svg" alt="Komponen Framework Laravel 12 pada NontonYuk" width="100%"/>
</div>

Proyek ini dibangun di atas **`laravel/framework ^12.0`** dengan struktur modern yang ramping tanpa *boilerplate* berlebih. Seluruh fitur inti Laravel dimanfaatkan secara langsung untuk menjaga paritas penuh terhadap versi CodeIgniter 4 sekaligus mempertahankan konvensi idiomatik Laravel:

| Komponen Laravel 12 | Lokasi File | Peran Teknis di NontonYuk-Laravel |
| :--- | :--- | :--- |
| **Streamlined Bootstrap** | `bootstrap/app.php` | Mengonfigurasi routing (`web`, `api`, `console`, healthcheck `/up`), pendaftaran middleware global/alias, serta *exception renderer* khusus agar route `/api/*` yang tidak ditemukan selalu membalas amplop JSON `404` (bukan halaman HTML). |
| **Blade Templating Engine** | `resources/views/` | Merender kerangka halaman menggunakan pewarisan layout (`@extends('layouts.main')`, `@include('layouts.navbar')`, `@yield('content')`) untuk 4 halaman utama: Beranda, Pemilihan Kursi, Tiket Saya, dan Admin Dashboard. |
| **Database Facade (`DB`)** | `app/Http/Controllers/Api/` | Mengeksekusi transaksi PostgreSQL (`DB::beginTransaction()`, `DB::commit()`, `DB::rollBack()`), penguncian baris `SELECT ... FOR UPDATE`, serta pembacaan SQL View 3NF berparameter (`?`) ke Supabase Transaction Pooler (`sslmode=require`). |
| **HTTP Middleware Pipeline** | `app/Http/Middleware/` | `CorsMiddleware` menyuntikkan security headers & allowlist Origin di setiap respons; `ApiAuthMiddleware` (`apiauth` & `apiauth:admin`) memvalidasi hash SHA-256 token `Bearer` dan membatasi hak akses administrator (`401` / `403`). |
| **Validator & RateLimiter** | `BaseApiController.php` & `AuthController.php` | `Illuminate\Support\Facades\Validator` menghasilkan pesan validasi terstruktur dalam Bahasa Indonesia (`422`), sementara `RateLimiter` membatasi percobaan login/registrasi berulang per kombinasi IP dan email (`429`). |
| **Artisan Console & Schedule** | `app/Console/Commands/RefreshSchedule.php` | Menyediakan perintah CLI `php artisan nontonyuk:schedule` (terdaftar di `routes/console.php`) yang memelihara ketersediaan jadwal tayang harian secara otomatis menggunakan algoritma anti-bentrok yang sama dengan panel Admin. |
| **HTTP Testing & PHPUnit 11** | `tests/Feature/ExampleTest.php` | Memakai `Illuminate\Foundation\Testing\TestCase` untuk menguji halaman Blade, header keamanan, respons JSON `404`/`400`/`401`, serta validator keamanan path media tanpa memerlukan server web terpisah. |

---

## Arsitektur & Transaksi Anti *Double-Booking*

<div align="center">
  <img src="docs/readme/architecture-flow.svg" alt="Alur Arsitektur Client-Server NontonYuk" width="100%"/>
</div>

Tantangan utama sistem tiket bioskop adalah **kondisi balapan (*race condition*)** ketika dua pengguna menekan tombol bayar pada kursi dan jadwal yang sama di detik yang bersamaan. NontonYuk menutup celah tersebut di dua lapis sekaligus — tingkat transaksi aplikasi dan tingkat *constraint* mesin PostgreSQL:

1. **Penguncian Baris Jadwal (`FOR UPDATE OF sh`)**  
   Saat `POST /api/bookings` dipanggil, `BookingController::create()` membuka `DB::beginTransaction()` terlebih dahulu, kemudian membaca data jadwal dengan klausa `SELECT ... FROM public.showtimes sh ... WHERE sh.showtime_id = ? FOR UPDATE OF sh`. Permintaan paralel pada jadwal yang sama otomatis mengantre hingga transaksi pertama selesai (`COMMIT` atau `ROLLBACK`).
2. **Validasi Waktu Tayang di Dalam Kunci Transaksi**  
   Pemeriksaan apakah film sudah dimulai (`startsAt <= jakartaNow()`) dievaluasi di dalam blok transaksi yang sudah terkunci, mencegah pemesanan masuk pada jadwal yang baru saja melewati jam tayang atau diubah admin.
3. **Validasi Kepemilikan Kursi terhadap Studio & Pembersihan Tiket Batal**  
   Seluruh `seat_id` (maksimal **6 kursi unik** per transaksi) diverifikasi berasal dari `studio_id` milik jadwal tersebut. Baris `booking_seats` lama yang berasal dari transaksi berstatus `CANCELLED` dibersihkan secara atomik sebelum pengecekan kursi aktif dilakukan.
4. **Sabuk Pengaman Terakhir di Mesin PostgreSQL**  
   Tabel `booking_seats` dilindungi oleh *unique constraint* `uq_showtime_seat (showtime_id, seat_id)` serta *composite foreign key* `fk_booking_seats_booking_showtime (booking_id, showtime_id) -> bookings (booking_id, showtime_id)`. Sekalipun terjadi percobaan penulisan serentak di luar kode aplikasi, PostgreSQL menolak duplikasi kursi dan kode menangkapnya sebagai respons `409 Conflict`.

### Aturan Bisnis Jadwal & Pembatalan Tiket

| Area Bisnis | Aturan yang Ditegakkan di Server |
| :--- | :--- |
| **Deteksi Jadwal Bentrok** | `AdminController::findOverlap()` memeriksa rentang tanggal `[show_date - 1, show_date + 1]` pada studio yang sama (dengan kunci `SELECT ... FOR UPDATE` pada baris studio) menggunakan rumus `durasi_film + 15 menit jeda pembersihan`. Penayangan larut malam yang melewati pukul `00:00` tetap terdeteksi akurat (`409 Conflict`). |
| **Proteksi Pindah Studio** | Jadwal yang sudah memiliki tiket aktif (`payment_status <> 'CANCELLED'`) tidak dapat dipindahkan ke `studio_id` lain (`409 Conflict`) agar kursi pada e-ticket pelanggan tetap valid terhadap denah fisik studio. |
| **Proteksi Riwayat Keuangan** | Film yang masih memiliki jadwal tayang atau jadwal yang sudah memiliki riwayat transaksi tidak dapat dihapus sembarangan (`409 Conflict`) demi menjaga konsistensi laporan pendapatan. |
| **Pembatalan Tiket (`Cancel`)** | Pelanggan hanya dapat membatalkan tiket miliknya sendiri (anti-IDOR) selama waktu saat ini masih sebelum jam mulai film (`starts_at > now WIB`). Saat dibatalkan, status berubah menjadi `CANCELLED` dan kursi langsung bebas di denah. Admin memiliki hak pembatalan darurat lewat endpoint khusus admin. |

---

## Mekanisme Gambar & Aset Statis

**File gambar tidak dikirim sebagai binary/base64 melalui REST API.** Pemisahan ini menjaga ukuran respons JSON katalog (`204` film sekaligus) tetap kecil dan memungkinkan browser melakukan *caching* gambar secara paralel.

```text
GET /api/movies  ──►  JSON mengembalikan teks:  "poster_path": "/posters/dune2.jpg"
                                                               │
Browser (ui.js)  ──►  NyUI.posterUrl(path) memvalidasi path ◄──┘
                      dan merender <img src="http://localhost:8000/posters/dune2.jpg" loading="lazy">
                                                               │
Web Server       ──►  Menyajikan file statis langsung dari public/posters/dune2.jpg
```

- **Koleksi Lengkap Lokal**: Tersedia **204 poster** (`public/posters/*.jpg`, rasio `2:3`, `600×900` px) dan **204 backdrop** (`public/backdrops/*.jpg`, rasio `16:9`, `1280×720` px) yang berpasangan dengan seluruh data film di database.
- **Fallback Anti Gambar Pecah**: Apabila koneksi terputus atau URL gambar eksternal gagal dimuat (`onerror="window.nyPosterFallback(this)"`), `NyUI.posterFrame()` di `public/assets/js/ui.js` menggantinya dengan kartu placeholder bergradien hijau khas NontonYuk lengkap dengan ikon pita film dan judul.
- **Sanitasi Path Media Berlapis**: Baik `posterUrl()` di sisi klien maupun `AdminController::isSafeMediaPath()` di sisi server menolak karakter *directory traversal* (`..`), skema berbahaya (`javascript:`, `data:`, `file:`, `vbscript:`), dan URL HTTP non-lokal; hanya path `/posters/...`, `/backdrops/...`, atau URL `https://...` yang diizinkan.

### Identitas Visual Antarmuka

<div align="center">
  <img src="docs/readme/palette-strip.svg" alt="Palet Warna Antarmuka NontonYuk" width="100%"/>
</div>

Seluruh halaman Blade (`resources/views/layouts/main.blade.php`) menggunakan tipografi lokal **Plus Jakarta Sans** (`woff2`), komponen berbentuk *pill* dengan sudut membulat lembut, aksen *Forest Green* (`#134E2A`) dan *Ticket Lime* (`#9EE82A`), efek pendar layar studio (*screen glow*), serta gaya cetak khusus (`@media print`) yang menyembunyikan navigasi saat pelanggan mencetak e-ticket.

---

## Skema Database PostgreSQL (3NF)

Basis data dirancang memenuhi **Bentuk Normal Ketiga (3NF)** di skema `public` PostgreSQL/Supabase, terdiri atas **9 tabel utama** dan **2 SQL View** pembacaan cepat. Dokumentasi kolom, tipe data, indeks, dan relasi selengkapnya tersedia di **[sekemadatabse.md](sekemadatabse.md)**.

| Objek Database | Jenis | Peran dalam Sistem |
| :--- | :--- | :--- |
| `users` | Tabel | Akun `customer` & `admin`, `password_hash` (bcrypt), hash SHA-256 `api_token`, indeks unik `LOWER(email)`. |
| `movies` | Tabel | Master 204 film (judul, rilis, bahasa, durasi, rating usia `SU`/`R13+`/`D17+`/`D21+`, skor, popularitas, path poster/backdrop, sinopsis). |
| `genres` | Tabel | Master 19 genre film beserta deskripsinya. |
| `movie_genres` | Tabel | Tabel jembatan *many-to-many* (`568` relasi) antara `movies` dan `genres`. |
| `studios` | Tabel | Data 4 studio bioskop di Medan (Cinema XXI Centre Point, CGV Focal Point, Cinepolis Sun Plaza) lengkap dengan kecamatan, tipe studio, kapasitas, dan harga dasar. |
| `seats` | Tabel | Master kursi fisik per studio (`row_label`, `seat_number`, `seat_code` seperti `A1`–`D5`). |
| `showtimes` | Tabel | Jadwal penayangan film pada studio, tanggal, jam mulai, dan harga tiket tertentu (`uq_studio_showtime_slot`). |
| `bookings` | Tabel | Header transaksi pemesanan (`booking_code`, waktu pesan, total bayar, status `PAID`/`PENDING`/`CANCELLED`, snapshot nama & email pemesan). |
| `booking_seats` | Tabel | Detail kursi per transaksi dengan *unique constraint* `uq_showtime_seat` dan *composite FK* ke `(booking_id, showtime_id)`. |
| `v_movies_lengkap_3nf` | View | Menggabungkan `movies` + agregasi `genre_ids` & `genre_names` untuk katalog publik dan pencarian cepat. |
| `v_jadwal_bioskop_medan` | View | Menggabungkan jadwal, film, studio, serta perhitungan kursi terpesan aktif (`payment_status <> 'CANCELLED'`) dan sisa kursi tersedia (`security_invoker = true`). |

### Urutan Eksekusi Skrip SQL (Inisialisasi Database Baru)

Apabila Anda menyiapkan instance PostgreSQL/Supabase baru dari nol, jalankan keenam file di folder **[database/sql/](database/sql/)** secara berurutan melalui **Supabase SQL Editor**:

| Urutan | File SQL | Isi & Fungsi |
| :---: | :--- | :--- |
| `1` | [01_schema.sql](database/sql/01_schema.sql) | Ekstensi `pgcrypto`, pembuatan 9 tabel 3NF, constraint dasar, dan 2 SQL View. |
| `2` | [02_seed.sql](database/sql/02_seed.sql) | Akun demo (`admin` & `customer`), studio bioskop Medan, denah kursi, film awal, dan jadwal contoh. |
| `3` | [03_security.sql](database/sql/03_security.sql) | Pengaturan hak akses skema dan kebijakan keamanan Supabase. |
| `4` | [04_verify.sql](database/sql/04_verify.sql) | Query pemeriksaan cepat integritas tabel dan jumlah baris awal. |
| `5` | [05_seed_200_movies.sql](database/sql/05_seed_200_movies.sql) | Seeding tambahan 200 film lintas negara/genre hingga total **204 film** & **19 genre**. |
| `6` | [06_audit_fixes.sql](database/sql/06_audit_fixes.sql) | Indeks performa (`LOWER(email)`, popularitas, waktu transaksi), composite FK kursi, dan pembaruan view `v_jadwal_bioskop_medan` agar mengabaikan tiket `CANCELLED`. |

---

## Instalasi & Konfigurasi

### Prasyarat Lingkungan

- **PHP 8.2 hingga 8.6** dengan ekstensi aktif: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `json`
- **Composer 2.x**
- Koneksi internet ke cluster **Supabase PostgreSQL** (menggunakan SSL)

### 1. Pasang Dependensi & Siapkan `.env`

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

### 2. Konfigurasi Koneksi Supabase PostgreSQL

Buka file `.env` dan isi kredensial **Transaction Pooler** (`port 6543`) dari dashboard Supabase (*Project Settings → Database → Connect*):

```env
APP_NAME=NontonYuk
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=pgsql
DB_HOST=aws-0-REGION.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF
DB_PASSWORD=ISI_PASSWORD_SUPABASE_ANDA
DB_SSLMODE=require

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

# Opsional: daftar origin frontend tambahan (pisahkan dengan koma)
CORS_ALLOWED_ORIGINS=
```

### 3. Sinkronkan Jadwal Tayang & Jalankan Server

Agar selalu terdapat jadwal tayang aktif untuk hari ini dan hari-hari ke depan (WIB), jalankan perintah Artisan berikut kapan saja:

```powershell
php artisan nontonyuk:schedule
php artisan serve
```

Buka **`http://localhost:8000`** di browser.

### Peta Halaman Web & Akun Demo

| Halaman | Route URL | Keterangan |
| :--- | :--- | :--- |
| **Beranda & Katalog** | `/` | Hero film unggulan, pencarian + filter rating usia, daftar 204 film, filter jadwal per kecamatan/tanggal/studio, dan informasi tipe studio. |
| **Pemilihan Kursi** | `/booking/{movieId}` | Detail film, pilihan tanggal & jam tayang, denah kursi interaktif (maks. 6 kursi), ringkasan harga, dan penerbitan kode e-ticket instan. |
| **Tiket Saya** | `/my-tickets` | Riwayat e-ticket lengkap dengan barcode, fitur cetak tiket (`Print`), dan tombol **Batalkan Tiket** untuk jadwal yang belum dimulai. |
| **Dashboard Admin** | `/admin` | Statistik pendapatan & okupansi, film terlaris, CRUD film, CRUD jadwal anti-bentrok, serta pemantauan & pembatalan transaksi. |

Gunakan akun bawaan berikut untuk mencoba alur pelanggan maupun administrator:

| Peran | Email | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@nontonyuk.id` | `password123` | Akses penuh `/admin`, CRUD film & jadwal, laporan pendapatan, batalkan transaksi mana pun. |
| **Customer** | `satria@nontonyuk.id` | `password123` | Pesan kursi, lihat & cetak e-ticket di `/my-tickets`, batalkan tiket milik sendiri sebelum film mulai. |
| **Customer** | `hafitz@nontonyuk.id` | `password123` | Akun pelanggan kedua untuk menguji skenario *double-booking* / kursi terkunci antar-user. |

---

## Ringkasan Endpoint REST API

Seluruh endpoint mengembalikan amplop JSON seragam `{ "status": bool, "message": string, "data" | "errors": ... }`. Penjelasan detail parameter query, contoh *request body*, struktur respons lengkap, serta contoh perintah `curl` terdokumentasi di **[ReadmeAPI.md](ReadmeAPI.md)**.

| Kelompok | Method & Path | Otorisasi | Fungsi Singkat |
| :--- | :--- | :--- | :--- |
| **Auth** | `POST /api/register` | Publik | Registrasi pelanggan baru (email *case-insensitive*, rate-limited) & terbitkan token. |
| **Auth** | `POST /api/login` | Publik | Autentikasi email/password (proteksi *timing-attack* + batas percobaan IP & email). |
| **Auth** | `POST /api/logout` · `GET /api/me` | Bearer | Cabut hash token aktif di database / ambil profil pengguna saat ini. |
| **Katalog** | `GET /api/movies/recommendations` | Publik | 4 film rekomendasi acak (`ORDER BY RANDOM()`, `Cache-Control: no-store`) setiap halaman dibuka. |
| **Katalog** | `GET /api/movies` | Publik | Pencarian & filter katalog hingga 204 film dari `v_movies_lengkap_3nf` (mendukung `?random=1`). |
| **Katalog** | `GET /api/showtimes` | Publik | Daftar jadwal Medan per film/tanggal/kecamatan/tipe studio + status `is_started`. |
| **Katalog** | `GET /api/showtimes/{id}/seats` | Publik | Detail jadwal beserta status seluruh kursi studio (`is_booked`). |
| **Katalog** | `GET /api/studios` | Publik | Daftar studio, ringkasan tipe studio, daftar bioskop, dan kecamatan di Medan. |
| **Booking** | `POST /api/bookings` | Bearer | Pemesanan kursi atomik (`FOR UPDATE` + maks. 6 kursi) dan penerbitan kode tiket. |
| **Booking** | `GET /api/my-bookings` | Bearer | Daftar tiket milik pengguna beserta penanda `is_cancellable`. |
| **Booking** | `POST /api/bookings/{id}/cancel` | Bearer | Pembatalan tiket milik sendiri sebelum jam tayang dimulai; kursi langsung dilepas. |
| **Admin** | `GET /api/admin/dashboard` | Admin | Ringkasan total pendapatan `PAID`, tiket terjual, jadwal hari ini, & top film. |
| **Admin** | `GET · POST · PUT · DELETE /api/admin/movies*` | Admin | Pencarian, tambah, ubah (menjaga skor popularitas), dan hapus film. |
| **Admin** | `GET · POST · PUT · DELETE /api/admin/showtimes*` | Admin | Manajemen jadwal dengan kunci studio `FOR UPDATE` & deteksi bentrok lintas tengah malam. |
| **Admin** | `GET /api/admin/bookings` · `POST .../cancel` | Admin | Daftar seluruh transaksi pelanggan & pembatalan tiket oleh admin. |

---

## Struktur Direktori Proyek

```text
NontonYuk-Laravel/
├── app/
│   ├── Console/Commands/
│   │   └── RefreshSchedule.php          # Command `php artisan nontonyuk:schedule`
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── WebController.php        # Penampil halaman Blade (/, /booking/{id}, /my-tickets, /admin)
│   │   │   └── Api/
│   │   │       ├── BaseApiController.php# Amplop JSON, pembacaan payload aman, helper WIB & validator
│   │   │       ├── AuthController.php   # Register, login, logout, me + rate-limiter & SHA-256 token
│   │   │       ├── BioskopController.php# Katalog film, jadwal Medan, denah kursi, dan data studio
│   │   │       ├── BookingController.php# Transaksi kursi atomik FOR UPDATE & pembatalan tiket
│   │   │       └── AdminController.php  # Statistik dashboard, CRUD film, CRUD jadwal anti-bentrok
│   │   └── Middleware/
│   │       ├── ApiAuthMiddleware.php    # Verifikasi Bearer token SHA-256 & pembatasan role admin
│   │       └── CorsMiddleware.php       # Security headers & pengaturan allowlist Origin CORS
│   └── Support/
│       └── ApiAuth.php                  # Penyimpan konteks pengguna terautentikasi per-request
├── bootstrap/
│   └── app.php                          # Registrasi middleware, JSON 404 API, kompatibilitas PHP 8.6
├── database/sql/                        # Skrip SQL PostgreSQL 01_schema.sql s/d 06_audit_fixes.sql
├── docs/readme/                         # Ilustrasi SVG vektor kustom untuk dokumentasi ini
├── public/
│   ├── assets/
│   │   ├── fonts/                       # Plus Jakarta Sans (woff2 lokal)
│   │   └── js/                          # api.js, ui.js, auth.js, home.js, booking.js, tickets.js, admin.js
│   ├── posters/                         # 204 poster film resmi (600x900 JPG)
│   ├── backdrops/                       # 204 gambar latar film (1280x720 JPG)
│   ├── favicon.ico
│   └── index.php                        # Entrypoint HTTP aplikasi
├── resources/views/
│   ├── layouts/                         # main, navbar, footer, auth_modal (Blade)
│   ├── admin/dashboard.blade.php        # Antarmuka panel administrasi
│   ├── home.blade.php                   # Halaman utama katalog & jadwal
│   ├── booking.blade.php                # Halaman pemilihan kursi & pembayaran
│   └── my_tickets.blade.php             # Halaman e-ticket & cetak tiket
├── routes/
│   ├── web.php                          # 4 route tampilan web
│   ├── api.php                          # 19 route REST API (/api/*)
│   └── console.php                      # Registrasi penjadwalan command Artisan
├── tests/Feature/ExampleTest.php        # Pengujian halaman web, security headers, envelope API, & validator media
├── ReadmeAPI.md                         # Dokumentasi lengkap kontrak REST API
└── sekemadatabse.md                     # Dokumentasi skema tabel, kolom, relasi, dan view PostgreSQL
```

---

## Ringkasan Lapisan Keamanan

- **Penyimpanan Kredensial & Token**: Kata sandi di-hash dengan `bcrypt`; token sesi API dibuat sepanjang 64 karakter heksadesimal (`random_bytes(32)`) dan hanya nilai hash **SHA-256**-nya yang disimpan di kolom `users.api_token`, sementara perbandingan token memakai `hash_equals()`.
- **Mitigasi *Enumeration* & *Brute-Force***: Pencarian email bersifat *case-insensitive* (`LOWER(email)`). Saat email tidak ditemukan pada proses login, server tetap mengeksekusi `password_verify()` terhadap *dummy bcrypt hash* agar waktu respons setara, disertai pembatasan laju (*rate limiting*) berbasis kombinasi IP dan alamat email (`429 Too Many Requests`).
- **Keamanan Query & Input**: Seluruh interaksi SQL menggunakan *parameterized bindings* (`?`), JSON rusak ditolak tegas dengan `400 Bad Request` tanpa jatuh diam-diam ke payload kosong, dan `escapeHtml()` diterapkan di seluruh modul JavaScript saat merender teks dinamis ke DOM.
- **Proteksi HTTP & Otorisasi**: Setiap respons menyertakan header `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Permissions-Policy`. Seluruh endpoint `/api/admin/*` dijaga middleware `apiauth:admin`, sedangkan pembatalan tiket pelanggan memverifikasi kepemilikan `user_id` di dalam transaksi terkunci (anti-IDOR).

---

## Pengujian & Verifikasi

Jalankan rangkaian pengujian fitur otomatis dengan PHPUnit:

```powershell
php vendor/phpunit/phpunit/phpunit
```

Jika Anda menggunakan **PHP 8.6**, Anda juga dapat menekan pesan *deprecated* internal dari paket vendor Laravel saat menjalankan PHPUnit melalui:

```powershell
php -d "error_reporting=E_ALL & ~E_DEPRECATED" vendor/phpunit/phpunit/phpunit
```

> **Catatan kompatibilitas PHP 8.6:** Pada runtime web (`public/index.php`), CLI (`artisan`), dan bootstrap (`bootstrap/app.php`), penyesuaian pra-inisialisasi sudah disertakan secara bawaan sehingga aplikasi berjalan bersih pada PHP 8.2, 8.3, 8.4, 8.5, maupun 8.6 tanpa perlu mengubah `php.ini` sistem.
