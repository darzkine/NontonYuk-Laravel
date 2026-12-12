<?php

namespace App\Http\Controllers\Api;

use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin area: statistics, movie CRUD, race-safe showtime CRUD with cross-midnight
 * overlap detection, transaction logs, and booking cancellation.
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
                    ON b.payment_status = 'PAID'
                   AND b.booking_time >= d::timestamp
                   AND b.booking_time < (d + interval '1 day')::timestamp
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
                'genre_name' => (string) $row->genre_name,
                'genre_description' => (string) $row->genre_description,
            ])->all(),
        ], 'Daftar film berhasil dimuat.');
    }

    public function createMovie(Request $request): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        if (($errors = $this->validateMovie($input, true)) !== []) {
            return $this->fail('Data film belum lengkap.', $errors, 422);
        }

        $movieId = DB::transaction(function () use ($input): int {
            $id = (int) DB::table('movies')->insertGetId($this->movieColumns($input, null), 'id');
            $this->syncGenres($id, $input['genre_ids'] ?? []);

            return $id;
        });

        return $this->created(['movie' => $this->findMovie($movieId)], 'Film berhasil ditambahkan.');
    }

    public function updateMovie(Request $request, int $id): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        $existing = $this->findMovie($id);
        if ($existing === null) {
            return $this->fail('Film tidak ditemukan.', [], 404);
        }

        $requireGenres = array_key_exists('genre_ids', $input);
        if (($errors = $this->validateMovie($input, $requireGenres)) !== []) {
            return $this->fail('Data film belum lengkap.', $errors, 422);
        }

        DB::transaction(function () use ($id, $input, $existing, $requireGenres): void {
            DB::table('movies')->where('id', $id)->update($this->movieColumns($input, $existing));

            if ($requireGenres) {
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
            "SELECT sh.showtime_id, sh.show_date, sh.start_time, sh.ticket_price,
                    sh.movie_id, sh.studio_id,
                    m.title AS movie_title, m.duration_minutes, m.age_rating, m.poster_path,
                    st.cinema_name, st.kecamatan, st.studio_name, st.studio_type,
                    (SELECT count(*) FROM public.bookings b
                     WHERE b.showtime_id = sh.showtime_id AND b.payment_status <> 'CANCELLED') AS bookings_count,
                    (SELECT count(*) FROM public.bookings b
                     WHERE b.showtime_id = sh.showtime_id) AS total_bookings_count
             FROM public.showtimes sh
             JOIN public.movies m ON m.id = sh.movie_id
             JOIN public.studios st ON st.studio_id = sh.studio_id
             ORDER BY sh.show_date DESC, sh.start_time ASC
             LIMIT 400"
        );

        $showtimes = array_map(static fn (object $row) => [
            'showtime_id' => self::toInt($row->showtime_id),
            'movie_id' => self::toInt($row->movie_id),
            'studio_id' => self::toInt($row->studio_id),
            'movie_title' => (string) $row->movie_title,
            'duration_minutes' => self::toInt($row->duration_minutes),
            'age_rating' => (string) $row->age_rating,
            'poster_path' => (string) $row->poster_path,
            'cinema_name' => (string) $row->cinema_name,
            'kecamatan' => (string) $row->kecamatan,
            'studio_name' => (string) $row->studio_name,
            'studio_type' => (string) $row->studio_type,
            'show_date' => (string) $row->show_date,
            'start_time' => substr((string) $row->start_time, 0, 5),
            'ticket_price' => self::toFloat($row->ticket_price),
            'bookings_count' => self::toInt($row->bookings_count),
            'total_bookings_count' => self::toInt($row->total_bookings_count),
        ], $rows);

        return $this->ok(['showtimes' => $showtimes], 'Daftar jadwal berhasil dimuat.');
    }

    public function createShowtime(Request $request): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        $result = $this->prepareShowtime($input);
        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$movie, $studio, $payload] = $result;

        try {
            DB::beginTransaction();
            DB::selectOne('SELECT studio_id FROM public.studios WHERE studio_id = ? FOR UPDATE', [(int) $studio['studio_id']]);

            if (($conflict = $this->findOverlap((int) $studio['studio_id'], $payload['show_date'], $payload['start_time'], (int) $movie['duration_minutes'])) !== null) {
                DB::rollBack();

                return $this->overlapResponse($conflict);
            }

            $showtimeId = (int) DB::table('showtimes')->insertGetId($payload, 'showtime_id');
            DB::commit();

            return $this->created([
                'showtime_id' => $showtimeId,
                'show_date' => $payload['show_date'],
                'start_time' => substr($payload['start_time'], 0, 5),
                'movie_title' => $movie['title'],
                'studio_name' => $studio['studio_name'],
            ], 'Jadwal berhasil ditambahkan.');
        } catch (\Throwable) {
            DB::rollBack();

            return $this->fail('Gagal menyimpan jadwal. Silakan coba lagi.', [], 500);
        }
    }

    public function updateShowtime(Request $request, int $id): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        $result = $this->prepareShowtime($input);
        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$movie, $studio, $payload] = $result;

        try {
            DB::beginTransaction();

            $existing = DB::selectOne('SELECT showtime_id, studio_id FROM public.showtimes WHERE showtime_id = ? FOR UPDATE', [$id]);
            if ($existing === null) {
                DB::rollBack();

                return $this->fail('Jadwal tidak ditemukan.', [], 404);
            }

            $studiosToLock = array_values(array_unique([(int) $existing->studio_id, (int) $studio['studio_id']]));
            sort($studiosToLock);
            foreach ($studiosToLock as $sid) {
                DB::selectOne('SELECT studio_id FROM public.studios WHERE studio_id = ? FOR UPDATE', [$sid]);
            }

            $activeBookings = (int) DB::selectOne(
                "SELECT COUNT(*) AS cnt FROM public.bookings WHERE showtime_id = ? AND payment_status <> 'CANCELLED'",
                [$id]
            )->cnt;

            if ($activeBookings > 0 && (int) $existing->studio_id !== (int) $studio['studio_id']) {
                DB::rollBack();

                return $this->fail(
                    'Studio tidak dapat diubah karena jadwal ini sudah memiliki '.$activeBookings.' tiket aktif.',
                    ['studio_id' => 'Batalkan tiket aktif terlebih dahulu jika ingin memindahkan studio.'],
                    409
                );
            }

            if (($conflict = $this->findOverlap((int) $studio['studio_id'], $payload['show_date'], $payload['start_time'], (int) $movie['duration_minutes'], $id)) !== null) {
                DB::rollBack();

                return $this->overlapResponse($conflict);
            }

            DB::table('showtimes')->where('showtime_id', $id)->update($payload);
            DB::commit();

            return $this->ok([
                'showtime_id' => $id,
                'show_date' => $payload['show_date'],
                'start_time' => substr($payload['start_time'], 0, 5),
                'movie_title' => $movie['title'],
                'studio_name' => $studio['studio_name'],
            ], 'Jadwal berhasil diperbarui.');
        } catch (\Throwable) {
            DB::rollBack();

            return $this->fail('Gagal memperbarui jadwal. Silakan coba lagi.', [], 500);
        }
    }

    public function deleteShowtime(int $id): JsonResponse
    {
        if (! DB::table('showtimes')->where('showtime_id', $id)->exists()) {
            return $this->fail('Jadwal tidak ditemukan.', [], 404);
        }

        $bookings = DB::table('bookings')->where('showtime_id', $id)->count();
        if ($bookings > 0) {
            return $this->fail(
                'Jadwal ini sudah punya '.$bookings.' riwayat transaksi sehingga tidak bisa dihapus.',
                ['showtime_id' => 'Riwayat transaksi dijaga agar laporan keuangan tetap akurat.'],
                409
            );
        }

        DB::table('showtimes')->where('showtime_id', $id)->delete();

        return $this->ok(['showtime_id' => $id], 'Jadwal berhasil dihapus.');
    }

    public function bookings(Request $request): JsonResponse
    {
        $sql = "SELECT b.booking_id, b.booking_code, b.booking_time, b.customer_name, b.customer_email,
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
            $sql .= ' AND b.booking_time >= ?::timestamp AND b.booking_time < (?::date + 1)::timestamp';
            $params[] = $date.' 00:00:00';
            $params[] = $date;
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $sql .= ' AND (b.booking_code ILIKE ? OR b.customer_name ILIKE ? OR b.customer_email ILIKE ?)';
            $needle = '%'.$search.'%';
            $params[] = $needle;
            $params[] = $needle;
            $params[] = $needle;
        }

        $sql .= ' GROUP BY b.booking_id, sh.show_date, sh.start_time, m.title, st.cinema_name, st.studio_name
                  ORDER BY b.booking_time DESC
                  LIMIT 300';

        $rows = DB::select($sql, $params);

        $bookings = array_map(static fn (object $row) => [
            'booking_id' => self::toInt($row->booking_id),
            'booking_code' => (string) $row->booking_code,
            'booking_time' => (string) $row->booking_time,
            'customer_name' => (string) $row->customer_name,
            'customer_email' => (string) $row->customer_email,
            'total_price' => self::toFloat($row->total_price),
            'payment_status' => (string) $row->payment_status,
            'movie_title' => (string) $row->movie_title,
            'cinema_name' => (string) $row->cinema_name,
            'studio_name' => (string) $row->studio_name,
            'show_date' => (string) $row->show_date,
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

    public function cancelBooking(int $id): JsonResponse
    {
        return (new BookingController())->cancelBookingRecord($id, ApiAuth::id(), true);
    }

    /**
     * @return array<string, string>
     */
    private function validateMovie(array $input, bool $requireGenres): array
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

        foreach (['poster_path' => 'Poster', 'backdrop_path' => 'Backdrop'] as $field => $label) {
            $val = trim((string) ($input[$field] ?? ''));
            if ($val !== '' && ! self::isSafeMediaPath($val)) {
                $errors[$field] = $label.' harus berupa path lokal (/posters/... atau /backdrops/...) atau URL HTTPS gambar yang aman.';
            }
        }

        if ($requireGenres) {
            if (! isset($input['genre_ids']) || ! is_array($input['genre_ids']) || $input['genre_ids'] === []) {
                $errors['genre_ids'] = 'Pilih minimal satu genre.';
            } else {
                $ids = array_values(array_unique(array_filter(array_map('intval', $input['genre_ids']), static fn (int $v) => $v > 0)));
                if ($ids === [] || DB::table('genres')->whereIn('genre_id', $ids)->count() !== count($ids)) {
                    $errors['genre_ids'] = 'Ada genre yang tidak dikenal.';
                }
            }
        }

        return $errors;
    }

    public static function isSafeMediaPath(string $path): bool
    {
        if (str_contains($path, '..') || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return false;
        }
        if (str_starts_with($path, '/')) {
            return preg_match('#^/[A-Za-z0-9_\-./]+$#', $path) === 1;
        }
        if (str_starts_with($path, 'https://')) {
            return filter_var($path, FILTER_VALIDATE_URL) !== false;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function movieColumns(array $input, ?array $existing): array
    {
        $defaultPop = $existing !== null ? (float) ($existing['popularity'] ?? 0) : 0.0;
        $pop = array_key_exists('popularity', $input) && $input['popularity'] !== null && $input['popularity'] !== ''
            ? (float) $input['popularity']
            : $defaultPop;

        if ($existing !== null && $pop === 0.0 && $defaultPop > 0.0 && empty($input['keep_zero_popularity'])) {
            $pop = $defaultPop;
        }

        return [
            'title' => trim((string) $input['title']),
            'original_title' => trim((string) $input['original_title']),
            'release_date' => $input['release_date'],
            'original_language' => trim((string) $input['original_language']),
            'duration_minutes' => (int) $input['duration_minutes'],
            'age_rating' => $input['age_rating'],
            'vote_average' => (float) ($input['vote_average'] ?? 0),
            'vote_count' => (int) ($input['vote_count'] ?? 0),
            'popularity' => $pop,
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
        if (isset($input['start_time'])) {
            $input['start_time'] = substr(trim((string) $input['start_time']), 0, 5);
        }

        $errors = $this->validateFields($input, [
            'movie_id' => ['required', 'integer', 'gt:0'],
            'studio_id' => ['required', 'integer', 'gt:0'],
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
            'ticket_price' => round((float) $input['ticket_price'], 2),
        ]];
    }

    /**
     * Checks `[date - 1, date + 1]` so late-night screenings crossing midnight are caught.
     */
    public function findOverlap(int $studioId, string $date, string $time, int $durationMinutes, ?int $ignoreShowtimeId = null): ?array
    {
        $sql = 'SELECT sh.showtime_id, sh.show_date, sh.start_time, m.title, m.duration_minutes
                FROM public.showtimes sh
                JOIN public.movies m ON m.id = sh.movie_id
                WHERE sh.studio_id = ?
                  AND sh.show_date BETWEEN (?::date - 1) AND (?::date + 1)';
        $params = [$studioId, $date, $date];

        if ($ignoreShowtimeId !== null) {
            $sql .= ' AND sh.showtime_id <> ?';
            $params[] = $ignoreShowtimeId;
        }

        $rows = DB::select($sql, $params);
        $start = self::startsAt($date, $time);
        $end = $start->modify('+'.($durationMinutes + self::CLEANUP_MINUTES).' minutes');

        foreach ($rows as $row) {
            $otherDate = (string) $row->show_date;
            $otherStart = self::startsAt($otherDate, (string) $row->start_time);
            $otherEnd = $otherStart->modify('+'.((int) $row->duration_minutes + self::CLEANUP_MINUTES).' minutes');

            if ($start < $otherEnd && $otherStart < $end) {
                return [
                    'movie_title' => (string) $row->title,
                    'show_date' => $otherDate,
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
                'Jadwal bentrok dengan "%s" (%s %s-%s). Beri jeda minimal %d menit antar film.',
                $conflict['movie_title'],
                $conflict['show_date'] ?? '',
                $conflict['start_time'],
                $conflict['end_time'],
                self::CLEANUP_MINUTES
            ),
            ['start_time' => 'Pilih jam lain atau studio berbeda.'],
            409
        );
    }
}
