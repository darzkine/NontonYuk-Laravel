-- NontonYuk — verifikasi cepat setelah seed
SELECT 'users' AS tabel, count(*) FROM public.users
UNION ALL SELECT 'genres', count(*) FROM public.genres
UNION ALL SELECT 'movies', count(*) FROM public.movies
UNION ALL SELECT 'movie_genres', count(*) FROM public.movie_genres
UNION ALL SELECT 'studios', count(*) FROM public.studios
UNION ALL SELECT 'seats', count(*) FROM public.seats
UNION ALL SELECT 'showtimes', count(*) FROM public.showtimes
UNION ALL SELECT 'bookings', count(*) FROM public.bookings
UNION ALL SELECT 'booking_seats', count(*) FROM public.booking_seats;

SELECT * FROM public.v_jadwal_bioskop_medan ORDER BY show_date, start_time LIMIT 5;
SELECT * FROM public.v_movies_lengkap_3nf ORDER BY movie_id;
