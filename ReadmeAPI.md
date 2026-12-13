# NontonYuk API

Base URL: `(https://nontonyuk-laravel.onrender.com/api)`

## Format Respons

Sukses:

```json
{ "status": true, "message": "…", "data": { } }
```

Gagal:

```json
{ "status": false, "message": "…", "errors": { "field": "pesan" } }
```

| Kode | Arti |
| --- | --- |
| 200 / 201 | Berhasil / dibuat |
| 400 | JSON rusak |
| 401 | Token tidak ada/tidak valid |
| 403 | Bukan admin |
| 404 | Data atau endpoint tidak ditemukan |
| 409 | Konflik (kursi sudah dipesan, jadwal bentrok, dll.) |
| 422 | Validasi gagal |
| 429 | Terlalu banyak percobaan |
| 500 | Kesalahan server |

## Autentikasi

Login/registrasi mengembalikan `token`. Kirim di header untuk endpoint bertanda 🔒:

```
Authorization: Bearer <token>
Content-Type: application/json
```

Token disimpan di server sebagai hash SHA-256; `logout` mencabutnya. 👑 = khusus admin.

## Gambar

**API tidak mengirim file gambar.** Field `poster_path` / `backdrop_path` hanya berisi path teks:

```json
{ "poster_path": "/posters/dune2.jpg", "backdrop_path": "/backdrops/dune2_bg.jpg" }
```

Gambar diambil browser secara terpisah sebagai file statis:

```
GET http://localhost:8000/posters/dune2.jpg
GET http://localhost:8000/backdrops/dune2_bg.jpg
```

File ada di `public/posters/` dan `public/backdrops/`. Nilai juga boleh URL `https://…`.

## Endpoint Ringkas

| Method | Path | Akses |
| --- | --- | --- |
| POST | `/register` | publik |
| POST | `/login` | publik |
| POST | `/logout` | 🔒 |
| GET | `/me` | 🔒 |
| GET | `/movies/recommendations` | publik |
| GET | `/movies` | publik |
| GET | `/showtimes` | publik |
| GET | `/showtimes/{id}/seats` | publik |
| GET | `/studios` | publik |
| POST | `/bookings` | 🔒 |
| GET | `/my-bookings` | 🔒 |
| POST | `/bookings/{id}/cancel` | 🔒 (pemilik) |
| GET | `/admin/dashboard` | 👑 |
| GET/POST | `/admin/movies` | 👑 |
| PUT/DELETE | `/admin/movies/{id}` | 👑 |
| GET/POST | `/admin/showtimes` | 👑 |
| PUT/DELETE | `/admin/showtimes/{id}` | 👑 |
| GET | `/admin/bookings` | 👑 |
| POST | `/admin/bookings/{id}/cancel` | 👑 |

## Auth

### POST `/register`

```json
{ "full_name": "Budi Santoso", "email": "budi@mail.com", "password": "rahasia123", "phone": "081234567890" }
```

`full_name` 3–100, `email` valid (tidak peka huruf besar/kecil, unik), `password` 8–72. Hasil `201`: `data.token` dan `data.user`. `422` jika email sudah ada.

### POST `/login`

```json
{ "email": "satria@nontonyuk.id", "password": "password123" }
```

`200`: `data.token`, `data.user` (`user_id`, `full_name`, `email`, `role`). `401` jika salah, `429` jika terlalu banyak percobaan (per IP dan per email).

### GET `/me` 🔒 · POST `/logout` 🔒

`me` mengembalikan profil; `logout` mencabut token.

## Katalog

### GET `/movies/recommendations`

Mengambil film rekomendasi secara acak (`ORDER BY RANDOM()`) setiap kali dipanggil, dengan header `Cache-Control: no-store` agar browser selalu memuat pilihan baru. Query opsional: `limit` (default `4`, maks `12`), `age_rating` (`SU|R13+|D17+|D21+`).

### GET `/movies`

Query opsional: `search` (judul/judul asli), `age_rating` (`SU|R13+|D17+|D21+`), `movie_id`, `limit` (default 12, maks 300), `random` (`1` untuk urutan acak).

```json
{ "status": true, "message": "Daftar film berhasil dimuat.",
  "data": { "total": 1, "movies": [ {
    "movie_id": 1, "title": "Dune: Part Two", "original_title": "Dune: Part Two",
    "release_date": "2026-03-01", "original_language": "en", "duration_minutes": 166,
    "age_rating": "R13+", "vote_average": 8.4, "vote_count": 5420, "popularity": 890.5,
    "genre_ids": [1,2,3], "genre_names": ["Action","Sci-Fi","Drama"],
    "poster_path": "/posters/dune2.jpg", "backdrop_path": "/backdrops/dune2_bg.jpg",
    "overview": "…" } ] } }
```

### GET `/showtimes`

Query opsional: `movie_id`, `date` (`YYYY-MM-DD`), `kecamatan`, `cinema` (awalan nama bioskop, mis. `Cinema XXI`, `CGV`, `Cinepolis`), `studio_type`. Tanpa `movie_id` dan `date`, hanya jadwal 7 hari terakhir ke depan (maks 500).

Setiap item: `showtime_id`, `movie_id`, `movie_title`, `age_rating`, `duration_minutes`, `poster_path`, `show_date`, `start_time`, `studio_id`, `cinema_name`, `kecamatan`, `studio_name`, `studio_type`, `ticket_price`, `total_capacity`, `seats_booked`, `seats_available`, `is_started`, `starts_at` (ISO 8601, WIB).

### GET `/showtimes/{id}/seats`

`data.showtime` (seperti di atas) dan `data.seats[]`: `seat_id`, `seat_code`, `row_label`, `seat_number`, `is_booked`. Kursi dari booking `CANCELLED` dianggap kosong. `404` jika jadwal tidak ada.

### GET `/studios`

`data.studios[]`, `data.studio_types[]` (ringkasan harga minimum, jumlah studio/kursi), `data.cinemas[]`, `data.kecamatan[]`.

## Booking

### POST `/bookings` 🔒

```json
{ "showtime_id": 5, "seat_ids": [101, 102] }
```

Maks 6 kursi unik. Proses atomik dalam satu transaksi dengan `FOR UPDATE` pada jadwal.

- `201`: `data.booking` (`booking_id`, `booking_code`, `movie_title`, `seat_codes`, `unit_price`, `total_price`, `payment_status: "PAID"`, dst.)
- `404` jadwal tidak ada · `409` jadwal sudah mulai / kursi sudah dipesan · `422` kursi tidak valid atau kosong

### GET `/my-bookings` 🔒

Daftar tiket milik user. Tiap item memuat `booking_code`, `payment_status`, `movie_title`, `poster_path`, `show_date`, `start_time`, `seat_codes`, `seat_count`, `total_price`, dan `is_cancellable`.

### POST `/bookings/{id}/cancel` 🔒

Hanya pemilik tiket dan sebelum film mulai. Kursi langsung bebas kembali. `403/404` bila bukan miliknya, `409` jika sudah dibatalkan atau film sudah mulai.

## Admin 👑

Customer yang mengakses mendapat `403`.

- **GET `/admin/dashboard`**: statistik pendapatan, tiket, dan film terlaris.
- **GET `/admin/movies`** (`?search=`) daftar film.
- **POST `/admin/movies`** · **PUT `/admin/movies/{id}`**:

```json
{ "title": "…", "original_title": "…", "release_date": "2026-12-01", "original_language": "id",
  "duration_minutes": 120, "age_rating": "R13+", "genre_ids": [1,3],
  "poster_path": "/posters/x.jpg", "backdrop_path": "/backdrops/x_bg.jpg",
  "overview": "Minimal 20 karakter …" }
```

  `genre_ids` wajib minimal satu id valid saat membuat. `poster_path`/`backdrop_path` harus `/posters/…`, `/backdrops/…`, atau `https://…` (tanpa `..`).
- **DELETE `/admin/movies/{id}`** `409` jika masih punya jadwal.
- **GET `/admin/showtimes`** · **POST** · **PUT `/{id}`**:

```json
{ "movie_id": 1, "studio_id": 2, "show_date": "2026-12-20", "start_time": "19:30", "ticket_price": 50000 }
```

  Bentrok jadwal di studio yang sama (durasi film + jeda, termasuk lintas tengah malam) → `409`. Studio tidak boleh diganti jika jadwal sudah punya tiket aktif (`409`).
- **DELETE `/admin/showtimes/{id}`** `409` jika punya riwayat transaksi.
- **GET `/admin/bookings`** seluruh transaksi.
- **POST `/admin/bookings/{id}/cancel`** batalkan tiket siapa pun.

## Contoh cURL

```bash
curl -X POST http://localhost:8000/api/login -H "Content-Type: application/json" \
  -d '{"email":"satria@nontonyuk.id","password":"password123"}'

curl "http://localhost:8000/api/movies?search=dune&limit=5"

curl -X POST http://localhost:8000/api/bookings \
  -H "Authorization: Bearer <token>" -H "Content-Type: application/json" \
  -d '{"showtime_id":5,"seat_ids":[101,102]}'
```
