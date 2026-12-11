<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin area: statistics, movie CRUD, showtime CRUD and transaction logs.
 */
class AdminController extends BaseApiController
{
    private const CLEANUP_MINUTES = 15;

    public function dashboard(): JsonResponse
    {
        $today = self::jakartaNow()->format('Y-m-d');

        $revenue = (float) DB::selectOne(
            "SELECT COALESCE(SUM(total_price), 0) AS total FROM public.bookings WHERE payment_status = 'PAID'"
        )->total;

        $tickets = (int) DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM public.booking_seats bs
             JOIN public.bookings b ON b.booking_id = bs.booking_id
             WHERE b.payment_status = 'PAID'"
        )->total;

        $totalMovies = DB::table('movies')->count();
        $todayShowtimes = DB::table('showtimes')->where('show_date', $today)->count();

        $chart = DB::select(
            "SELECT d::date AS day, COALESCE(SUM(b.total_price), 0) AS revenue
             FROM generate_series((?)::date - 6, (?)::date, interval '1 day') AS d
             LEFT JOIN public.bookings b
                    ON b.booking_time::date = d::date AND b.payment_status = 'PAID'
             GROUP BY d
             ORDER BY d ASC",
            [$today, $today]
        );

        $series = array_map(static fn (object $row) => [
            'date' => (string) $row->day,
            'revenue' => self::toFloat($row->revenue),
        ], $chart);

        return $this->ok([
            'stats' => [
                'revenue' => $revenue,
                'tickets_sold' => $tickets,
                'total_movies' => $totalMovies,
                'today_showtimes' => $todayShowtimes,
            ],
            'revenue_7_days' => $series,
            'today' => $today,
        ], 'Ringkasan dashboard berhasil dimuat.');
    }

    public function movies(): JsonResponse
    {
        $rows = DB::select('SELECT * FROM public.v_movies_lengkap_3nf ORDER BY title ASC');
        $genres = DB::table('genres')
            ->select('genre_id', 'genre_name', 'genre_description')
            ->orderBy('genre_name', 'ASC')
            ->get();

        return $this->ok([
            'movies' => array_map(fn (object $row) => $this->presentMovie($row), $rows),
            'genres' => $genres->map(static fn (object $row) => [
                'genre_id' => self::toInt($row->genre_id),
                'genre_name' => $row->genre_name,
                'genre_description' => $row->genre_description,
            ])->all(),
        ], 'Daftar film berhasil dimuat.');
    }

    public function createMovie(Request $request): JsonResponse
    {
        $input = $this->payload($request);

        if (($errors = $this->validateMovie($input)) !== []) {
            return $this->fail('Data film belum lengkap.', $errors, 422);
        }

        $movieId = DB::transaction(function () use ($input): int {
            $id = (int) DB::table('movies')->insertGetId($this->movieColumns($input), 'id');
            $this->syncGenres($id, $input['genre_ids'] ?? []);

            return $id;
        });

        return $this->created(['movie' => $this->findMovie($movieId)], 'Film berhasil ditambahkan.');
    }

    public function updateMovie(Request $request, int $id): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->findMovie($id) === null) {
            return $this->fail('Film tidak ditemukan.', [], 404);
        }

        if (($errors = $this->validateMovie($input)) !== []) {
            return $this->fail('Data film belum lengkap.', $errors, 422);
        }

        DB::transaction(function () use ($id, $input): void {
            DB::table('movies')->where('id', $id)->update($this->movieColumns($input));

            if (array_key_exists('genre_ids', $input)) {
                $this->syncGenres($id, $input['genre_ids']);
            }
        });

        return $this->ok(['movie' => $this->findMovie($id)], 'Film berhasil diperbarui.');
    }

    public function deleteMovie(int $id): JsonResponse
    {
        if ($this->findMovie($id) === null) {
            return $this->fail('Film tidak ditemukan.', [], 404);
        }

        $showtimes = DB::table('showtimes')->where('movie_id', $id)->count();
        if ($showtimes > 0) {
            return $this->fail(
                'Film ini masih punya '.$showtimes.' jadwal. Hapus jadwalnya terlebih dahulu.',
                ['movie_id' => 'Masih ada jadwal aktif.'],
                409
            );
        }

        DB::table('movies')->where('id', $id)->delete();

        return $this->ok(['movie_id' => $id], 'Film berhasil dihapus.');
    }

    public function showtimes(): JsonResponse
    {
        $rows = DB::select(
            'SELECT sh.showtime_id, sh.show_date, sh.start_time, sh.ticket_price,
                    sh.movie_id, sh.studio_id,
                    m.title AS movie_title, m.duration_minutes, m.age_rating, m.poster_path,
                    st.cinema_name, st.kecamatan, st.studio_name, st.studio_type,
                    (SELECT count(*) FROM public.bookings b WHERE b.showtime_id = sh.showtime_id) AS bookings_count
             FROM public.showtimes sh
             JOIN public.movies m ON m.id = sh.movie_id
             JOIN public.studios st ON st.studio_id = sh.studio_id
             ORDER BY sh.show_date DESC, sh.start_time ASC'
        );

        $showtimes = array_map(static fn (object $row) => [
            'showtime_id' => self::toInt($row->showtime_id),
            'movie_id' => self::toInt($row->movie_id),
            'studio_id' => self::toInt($row->studio_id),
            'movie_title' => $row->movie_title,
            'duration_minutes' => self::toInt($row->duration_minutes),
            'age_rating' => $row->age_rating,
            'poster_path' => $row->poster_path,
            'cinema_name' => $row->cinema_name,
            'kecamatan' => $row->kecamatan,
            'studio_name' => $row->studio_name,
            'studio_type' => $row->studio_type,
            'show_date' => $row->show_date,
            'start_time' => substr((string) $row->start_time, 0, 5),
            'ticket_price' => self::toFloat($row->ticket_price),
            'bookings_count' => self::toInt($row->bookings_count),
        ], $rows);

        return $this->ok(['showtimes' => $showtimes], 'Daftar jadwal berhasil dimuat.');
    }

    public function createShowtime(Request $request): JsonResponse
    {
        $input = $this->payload($request);
        $result = $this->prepareShowtime($input);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$movie, $studio, $payload] = $result;

        if (($conflict = $this->findOverlap($studio, $payload['show_date'], $payload['start_time'], $movie)) !== null) {
            return $this->overlapResponse($conflict);
        }

        $showtimeId = (int) DB::table('showtimes')->insertGetId($payload, 'showtime_id');

        return $this->created([
            'showtime_id' => $showtimeId,
            'show_date' => $payload['show_date'],
            'start_time' => substr($payload['start_time'], 0, 5),
            'movie_title' => $movie['title'],
            'studio_name' => $studio['studio_name'],
        ], 'Jadwal berhasil ditambahkan.');
    }

    public function updateShowtime(Request $request, int $id): JsonResponse
    {
        if (! DB::table('showtimes')->where('showtime_id', $id)->exists()) {
            return $this->fail('Jadwal tidak ditemukan.', [], 404);
        }

        $input = $this->payload($request);
        $result = $this->prepareShowtime($input);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$movie, $studio, $payload] = $result;

        if (($conflict = $this->findOverlap($studio, $payload['show_date'], $payload['start_time'], $movie, $id)) !== null) {
            return $this->overlapResponse($conflict);
        }

        DB::table('showtimes')->where('showtime_id', $id)->update($payload);

        return $this->ok([
            'showtime_id' => $id,
            'show_date' => $payload['show_date'],
            'start_time' => substr($payload['start_time'], 0, 5),
            'movie_title' => $movie['title'],
            'studio_name' => $studio['studio_name'],
        ], 'Jadwal berhasil diperbarui.');
    }

    public function deleteShowtime(int $id): JsonResponse
    {
        if (! DB::table('showtimes')->where('showtime_id', $id)->exists()) {
            return $this->fail('Jadwal tidak ditemukan.', [], 404);
        }

        $bookings = DB::table('bookings')->where('showtime_id', $id)->count();
        if ($bookings > 0) {
            return $this->fail(
                'Jadwal ini sudah punya '.$bookings.' transaksi sehingga tidak bisa dihapus.',
                ['showtime_id' => 'Batalkan atau pindahkan transaksi terlebih dahulu.'],
                409
            );
        }

        DB::table('showtimes')->where('showtime_id', $id)->delete();

        return $this->ok(['showtime_id' => $id], 'Jadwal berhasil dihapus.');
    }

    public function bookings(Request $request): JsonResponse
    {
        $sql = "SELECT b.booking_code, b.booking_time, b.customer_name, b.customer_email,
                       b.total_price, b.payment_status,
                       sh.show_date, sh.start_time,
                       m.title AS movie_title,
                       st.cinema_name, st.studio_name,
                       string_agg(se.seat_code, ', ' ORDER BY se.row_label, se.seat_number) AS seat_codes,
                       count(bs.booking_seat_id) AS seat_count
                FROM public.bookings b
                JOIN public.showtimes sh ON sh.showtime_id = b.showtime_id
                JOIN public.movies m ON m.id = sh.movie_id
                JOIN public.studios st ON st.studio_id = sh.studio_id
                LEFT JOIN public.booking_seats bs ON bs.booking_id = b.booking_id
                LEFT JOIN public.seats se ON se.seat_id = bs.seat_id
                WHERE 1 = 1";
        $params = [];

        $date = trim((string) $request->query('date', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $sql .= ' AND b.booking_time::date = ?';
            $params[] = $date;
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $sql .= ' AND b.booking_code ILIKE ?';
            $params[] = '%'.$search.'%';
        }

        $sql .= ' GROUP BY b.booking_id, sh.show_date, sh.start_time, m.title, st.cinema_name, st.studio_name
                  ORDER BY b.booking_time DESC';

        $rows = DB::select($sql, $params);

        $bookings = array_map(static fn (object $row) => [
            'booking_code' => $row->booking_code,
            'booking_time' => $row->booking_time,
            'customer_name' => $row->customer_name,
            'customer_email' => $row->customer_email,
            'total_price' => self::toFloat($row->total_price),
            'payment_status' => $row->payment_status,
            'movie_title' => $row->movie_title,
            'cinema_name' => $row->cinema_name,
            'studio_name' => $row->studio_name,
            'show_date' => $row->show_date,
            'start_time' => substr((string) $row->start_time, 0, 5),
            'seat_codes' => self::toList($row->seat_codes),
            'seat_count' => self::toInt($row->seat_count),
        ], $rows);

        $revenue = 0.0;
        foreach ($bookings as $booking) {
            if ($booking['payment_status'] === 'PAID') {
                $revenue += $booking['total_price'];
            }
        }

        return $this->ok([
            'bookings' => $bookings,
            'summary' => ['total_transactions' => count($bookings), 'revenue' => $revenue],
        ], 'Transaksi berhasil dimuat.');
    }

    /**
     * @return array<string, string>
     */
    private function validateMovie(array $input): array
    {
        $errors = $this->validateFields($input, [
            'title' => ['required', 'string', 'max:255'],
            'original_title' => ['required', 'string', 'max:255'],
            'release_date' => ['required', 'date_format:Y-m-d'],
            'original_language' => ['required', 'string', 'max:10'],
            'duration_minutes' => ['required', 'integer', 'gt:0', 'lt:600'],
            'age_rating' => ['required', 'in:SU,R13+,D17+,D21+'],
            'vote_average' => ['nullable', 'numeric', 'gte:0', 'lte:10'],
            'vote_count' => ['nullable', 'integer', 'gte:0'],
            'popularity' => ['nullable', 'numeric', 'gte:0'],
            'poster_path' => ['nullable', 'string', 'max:255'],
            'backdrop_path' => ['nullable', 'string', 'max:255'],
            'overview' => ['required', 'string', 'min:20'],
        ], [
            'title' => 'Judul film',
            'original_title' => 'Judul asli',
            'release_date' => 'Tanggal rilis',
            'original_language' => 'Bahasa',
            'duration_minutes' => 'Durasi',
            'age_rating' => 'Rating usia',
            'vote_average' => 'Rating',
            'vote_count' => 'Jumlah vote',
            'popularity' => 'Popularitas',
            'poster_path' => 'Poster',
            'backdrop_path' => 'Backdrop',
            'overview' => 'Sinopsis',
        ], [
            'vote_count.gte' => 'Jumlah vote harus bilangan bulat positif.',
        ]);

        if ($errors !== []) {
            return $errors;
        }

        if (array_key_exists('genre_ids', $input)) {
            if (! is_array($input['genre_ids']) || $input['genre_ids'] === []) {
                return ['genre_ids' => 'Pilih minimal satu genre.'];
            }

            $ids = array_values(array_unique(array_map('intval', $input['genre_ids'])));
            $found = DB::table('genres')->whereIn('genre_id', $ids)->count();
            if ($found !== count($ids)) {
                return ['genre_ids' => 'Ada genre yang tidak dikenal.'];
            }
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function movieColumns(array $input): array
    {
        return [
            'title' => trim((string) $input['title']),
            'original_title' => trim((string) $input['original_title']),
            'release_date' => $input['release_date'],
            'original_language' => trim((string) $input['original_language']),
            'duration_minutes' => (int) $input['duration_minutes'],
            'age_rating' => $input['age_rating'],
            'vote_average' => (float) ($input['vote_average'] ?? 0),
            'vote_count' => (int) ($input['vote_count'] ?? 0),
            'popularity' => (float) ($input['popularity'] ?? 0),
            'poster_path' => trim((string) ($input['poster_path'] ?? '')),
            'backdrop_path' => trim((string) ($input['backdrop_path'] ?? '')),
            'overview' => trim((string) $input['overview']),
        ];
    }

    private function syncGenres(int $movieId, array $genreIds): void
    {
        DB::table('movie_genres')->where('movie_id', $movieId)->delete();

        $rows = [];
        foreach (array_unique(array_map('intval', $genreIds)) as $genreId) {
            if ($genreId > 0) {
                $rows[] = ['movie_id' => $movieId, 'genre_id' => $genreId];
            }
        }

        if ($rows !== []) {
            DB::table('movie_genres')->insert($rows);
        }
    }

    private function findMovie(int $movieId): ?array
    {
        $row = DB::table('v_movies_lengkap_3nf')->where('movie_id', $movieId)->first();

        return $row === null ? null : $this->presentMovie($row);
    }

    /**
     * @return array{0: array, 1: array, 2: array}|JsonResponse
     */
    private function prepareShowtime(array $input): array|JsonResponse
    {
        $errors = $this->validateFields($input, [
            'movie_id' => ['required', 'integer'],
            'studio_id' => ['required', 'integer'],
            'show_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'ticket_price' => ['required', 'numeric', 'gt:0'],
        ], [
            'movie_id' => 'Film',
            'studio_id' => 'Studio',
            'show_date' => 'Tanggal',
            'start_time' => 'Jam tayang',
            'ticket_price' => 'Harga tiket',
        ]);

        if ($errors !== []) {
            return $this->fail('Data jadwal belum lengkap.', $errors, 422);
        }

        $movie = DB::table('movies')->select('id', 'title', 'duration_minutes')->where('id', (int) $input['movie_id'])->first();
        $studio = DB::table('studios')->select('studio_id', 'cinema_name', 'studio_name')->where('studio_id', (int) $input['studio_id'])->first();

        $refErrors = [];
        if ($movie === null) {
            $refErrors['movie_id'] = 'Film tidak ditemukan.';
        }
        if ($studio === null) {
            $refErrors['studio_id'] = 'Studio tidak ditemukan.';
        }
        if ($refErrors !== []) {
            return $this->fail('Data jadwal belum lengkap.', $refErrors, 422);
        }

        return [(array) $movie, (array) $studio, [
            'movie_id' => (int) $movie->id,
            'studio_id' => (int) $studio->studio_id,
            'show_date' => $input['show_date'],
            'start_time' => $input['start_time'].':00',
            'ticket_price' => (float) $input['ticket_price'],
        ]];
    }

    private function findOverlap(array $studio, string $date, string $time, array $movie, ?int $ignoreShowtimeId = null): ?array
    {
        $sql = 'SELECT sh.showtime_id, sh.start_time, m.title, m.duration_minutes
                FROM public.showtimes sh
                JOIN public.movies m ON m.id = sh.movie_id
                WHERE sh.studio_id = ? AND sh.show_date = ?';
        $params = [(int) $studio['studio_id'], $date];

        if ($ignoreShowtimeId !== null) {
            $sql .= ' AND sh.showtime_id <> ?';
            $params[] = $ignoreShowtimeId;
        }

        $rows = DB::select($sql, $params);
        $start = self::startsAt($date, $time);
        $end = $start->modify('+'.((int) $movie['duration_minutes'] + self::CLEANUP_MINUTES).' minutes');

        foreach ($rows as $row) {
            $otherStart = self::startsAt($date, (string) $row->start_time);
            $otherEnd = $otherStart->modify('+'.((int) $row->duration_minutes + self::CLEANUP_MINUTES).' minutes');

            if ($start < $otherEnd && $otherStart < $end) {
                return [
                    'movie_title' => $row->title,
                    'start_time' => substr((string) $row->start_time, 0, 5),
                    'end_time' => $otherEnd->format('H:i'),
                ];
            }
        }

        return null;
    }

    private function overlapResponse(array $conflict): JsonResponse
    {
        return $this->fail(
            sprintf(
                'Jadwal bentrok dengan "%s" (%s-%s). Beri jeda minimal %d menit antar film.',
                $conflict['movie_title'],
                $conflict['start_time'],
                $conflict['end_time'],
                self::CLEANUP_MINUTES
            ),
            ['start_time' => 'Pilih jam lain atau studio berbeda.'],
            409
        );
    }
}
