-- NontonYuk — demo seed (password untuk semua akun: password123)
-- Tanggal tayang relatif terhadap hari ini (Asia/Jakarta).
INSERT INTO public.users (full_name, email, password_hash, phone, role) VALUES
('Admin NontonYuk', 'admin@nontonyuk.id',  extensions.crypt('password123', extensions.gen_salt('bf', 10)), '081260001111', 'admin'),
('Satria Darzkine', 'satria@nontonyuk.id',  extensions.crypt('password123', extensions.gen_salt('bf', 10)), '081260002222', 'customer'),
('Hafitz Maulana',  'hafitz@nontonyuk.id',  extensions.crypt('password123', extensions.gen_salt('bf', 10)), '081260003333', 'customer');

INSERT INTO public.genres (genre_name, genre_description) VALUES
('Action', 'Film dengan adegan laga, pertarungan, dan ketegangan tinggi'),
('Sci-Fi', 'Fiksi ilmiah bertema teknologi masa depan dan luar angkasa'),
('Drama', 'Cerita emosional dan konflik kehidupan manusia'),
('Horror', 'Film bertema supranatural dan ketegangan psikologis'),
('Comedy', 'Film hiburan yang mengundang tawa'),
('Animation', 'Film animasi 2D maupun 3D untuk berbagai kalangan');

INSERT INTO public.movies (title, original_title, release_date, original_language, duration_minutes, age_rating, vote_average, vote_count, popularity, poster_path, backdrop_path, overview) VALUES
('Dune: Part Two', 'Dune: Part Two', '2026-03-01', 'en', 166, 'R13+', 8.400, 5420, 890.5000, '/posters/dune2.jpg', '/backdrops/dune2_bg.jpg', 'Paul Atreides bersatu dengan Chani dan bangsa Fremen untuk membalas dendam terhadap konspirator yang menghancurkan keluarganya.'),
('Agak Laen 2: Misi Medan', 'Agak Laen 2: Misi Medan', '2026-11-15', 'id', 118, 'R13+', 8.750, 3120, 950.2500, '/posters/agaklaen2.jpg', '/backdrops/agaklaen2_bg.jpg', 'Empat sekawan penjaga rumah hantu di Medan kembali terjebak dalam kekacauan baru saat mengelola bioskop tua.'),
('Avengers: Secret Wars', 'Avengers: Secret Wars', '2026-05-01', 'en', 155, 'R13+', 8.600, 8900, 1250.8000, '/posters/secretwars.jpg', '/backdrops/secretwars_bg.jpg', 'Para pahlawan dari berbagai semesta bersatu menghadapi ancaman kehancuran multiverse.'),
('Pengabdi Setan 3: Komuni', 'Pengabdi Setan 3: Komuni', '2026-10-20', 'id', 124, 'D17+', 7.950, 2150, 640.1000, '/posters/pengabdi3.jpg', '/backdrops/pengabdi3_bg.jpg', 'Teror sekte pemuja kembali menghantui keluarga Rini di rumah susun tua.');

INSERT INTO public.movie_genres (movie_id, genre_id)
SELECT m.id, g.genre_id
FROM (VALUES
  ('Dune: Part Two','Action'), ('Dune: Part Two','Sci-Fi'), ('Dune: Part Two','Drama'),
  ('Agak Laen 2: Misi Medan','Comedy'), ('Agak Laen 2: Misi Medan','Drama'),
  ('Avengers: Secret Wars','Action'), ('Avengers: Secret Wars','Sci-Fi'),
  ('Pengabdi Setan 3: Komuni','Horror'), ('Pengabdi Setan 3: Komuni','Drama')
) AS v(title, genre)
JOIN public.movies m ON m.title = v.title
JOIN public.genres g ON g.genre_name = v.genre;

INSERT INTO public.studios (cinema_name, kecamatan, address, studio_name, studio_type, capacity, base_price) VALUES
('Cinema XXI Centre Point', 'Medan Timur', 'Jl. Jawa No. 8, Gang Buntu, Medan Timur', 'CP-Studio 1', 'Regular 2D', 20, 45000.00),
('Cinema XXI Centre Point', 'Medan Timur', 'Jl. Jawa No. 8, Gang Buntu, Medan Timur', 'CP-Premiere 1', 'The Premiere', 12, 100000.00),
('CGV Focal Point', 'Medan Selayang', 'Jl. Ring Road Gagak Hitam, Medan Selayang', 'CGV-Regular 1', 'Regular 2D', 20, 40000.00),
('Cinepolis Sun Plaza', 'Medan Polonia', 'Jl. KH. Zainul Arifin No. 7, Medan Polonia', 'SUN-MacroXE', 'Macro XE', 20, 55000.00);

-- 20 kursi (baris A-D, nomor 1-5) untuk tiga studio reguler
INSERT INTO public.seats (studio_id, seat_code, row_label, seat_number)
SELECT s.studio_id, r.row_char || n.num::text, r.row_char, n.num
FROM public.studios s
CROSS JOIN (VALUES ('A'), ('B'), ('C'), ('D')) AS r(row_char)
CROSS JOIN generate_series(1, 5) AS n(num)
WHERE s.studio_name IN ('CP-Studio 1', 'CGV-Regular 1', 'SUN-MacroXE');

-- 12 kursi (baris A-C, nomor 1-4) untuk studio Premiere
INSERT INTO public.seats (studio_id, seat_code, row_label, seat_number)
SELECT s.studio_id, r.row_char || n.num::text, r.row_char, n.num
FROM public.studios s
CROSS JOIN (VALUES ('A'), ('B'), ('C')) AS r(row_char)
CROSS JOIN generate_series(1, 4) AS n(num)
WHERE s.studio_name = 'CP-Premiere 1';

INSERT INTO public.showtimes (movie_id, studio_id, show_date, start_time, ticket_price)
SELECT m.id, st.studio_id, (now() AT TIME ZONE 'Asia/Jakarta')::date + v.day_offset, v.start_time::time, v.price
FROM (VALUES
  ('Agak Laen 2: Misi Medan',  'CP-Studio 1',   0, '14:30',  45000),
  ('Agak Laen 2: Misi Medan',  'CP-Studio 1',   0, '19:15',  50000),
  ('Dune: Part Two',           'CP-Premiere 1', 0, '16:00', 100000),
  ('Dune: Part Two',           'CP-Premiere 1', 0, '20:00', 100000),
  ('Avengers: Secret Wars',    'CGV-Regular 1', 0, '13:00',  40000),
  ('Avengers: Secret Wars',    'CGV-Regular 1', 0, '18:45',  40000),
  ('Pengabdi Setan 3: Komuni', 'SUN-MacroXE',   0, '16:30',  50000),
  ('Pengabdi Setan 3: Komuni', 'SUN-MacroXE',   0, '21:00',  55000),
  ('Agak Laen 2: Misi Medan',  'CGV-Regular 1', 1, '15:00',  40000),
  ('Avengers: Secret Wars',    'CGV-Regular 1', 1, '18:45',  40000),
  ('Avengers: Secret Wars',    'CP-Studio 1',   1, '14:00',  45000),
  ('Agak Laen 2: Misi Medan',  'CP-Studio 1',   1, '19:15',  50000),
  ('Pengabdi Setan 3: Komuni', 'SUN-MacroXE',   1, '20:00',  55000),
  ('Dune: Part Two',           'CP-Premiere 1', 1, '16:00', 100000),
  ('Dune: Part Two',           'CP-Premiere 1', 2, '18:00', 100000),
  ('Agak Laen 2: Misi Medan',  'SUN-MacroXE',   2, '19:00',  55000),
  ('Pengabdi Setan 3: Komuni', 'CGV-Regular 1', 2, '20:30',  40000)
) AS v(title, studio, day_offset, start_time, price)
JOIN public.movies m ON m.title = v.title
JOIN public.studios st ON st.studio_name = v.studio;

-- Satu transaksi contoh: Satria menonton Dune di Premiere, kursi B3 & B4
WITH target AS (
  SELECT sh.showtime_id, sh.studio_id, sh.ticket_price
  FROM public.showtimes sh
  JOIN public.movies m ON m.id = sh.movie_id
  JOIN public.studios st ON st.studio_id = sh.studio_id
  WHERE m.title = 'Dune: Part Two' AND st.studio_name = 'CP-Premiere 1'
    AND sh.show_date = (now() AT TIME ZONE 'Asia/Jakarta')::date
  ORDER BY sh.start_time
  LIMIT 1
),
new_booking AS (
  INSERT INTO public.bookings (booking_code, user_id, showtime_id, customer_name, customer_email, total_price, payment_status)
  SELECT 'TIX-' || to_char((now() AT TIME ZONE 'Asia/Jakarta')::date, 'YYYYMMDD') || '-00001',
         u.user_id, t.showtime_id, u.full_name, u.email, t.ticket_price * 2, 'PAID'
  FROM target t JOIN public.users u ON u.email = 'satria@nontonyuk.id'
  RETURNING booking_id, showtime_id
)
INSERT INTO public.booking_seats (booking_id, showtime_id, seat_id)
SELECT nb.booking_id, nb.showtime_id, se.seat_id
FROM new_booking nb
JOIN target t ON t.showtime_id = nb.showtime_id
JOIN public.seats se ON se.studio_id = t.studio_id AND se.seat_code IN ('B3', 'B4');
