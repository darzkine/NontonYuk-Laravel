<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Public catalogue: movies, showtimes, seat maps and studios.
 */
class BioskopController extends BaseApiController
{
    public function movies(Request $request): JsonResponse
    {
        $random = self::toBool($request->query('random', false))
            || strtolower(trim((string) $request->query('sort', ''))) === 'random';

        return $this->queryMovies($request, $random, 12, 300);
    }

    public function recommendations(Request $request): JsonResponse
    {
        return $this->queryMovies($request, true, 4, 12);
    }

    private function queryMovies(Request $request, bool $random, int $defaultLimit, int $maxLimit): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $age = trim((string) $request->query('age_rating', ''));
        $movieId = (int) $request->query('movie_id', 0);
        $limit = (int) $request->query('limit', $defaultLimit);
        $limit = $limit > 0 ? min($limit, $maxLimit) : $defaultLimit;

        $sql = 'SELECT * FROM public.v_movies_lengkap_3nf WHERE 1 = 1';
        $params = [];

        if ($movieId > 0) {
            $sql .= ' AND movie_id = ?';
            $params[] = $movieId;
        }

        if ($search !== '') {
            $sql .= ' AND (title ILIKE ? OR original_title ILIKE ?)';
            $params[] = '%'.$search.'%';
            $params[] = '%'.$search.'%';
        }

        if (in_array($age, ['SU', 'R13+', 'D17+', 'D21+'], true)) {
            $sql .= ' AND age_rating = ?';
            $params[] = $age;
        }

        $sql .= $random
            ? ' ORDER BY RANDOM() LIMIT ?'
            : ' ORDER BY popularity DESC, title ASC LIMIT ?';
        $params[] = $limit;

        $rows = DB::select($sql, $params);

        $response = $this->ok([
            'movies' => array_map(fn (object $row) => $this->presentMovie($row), $rows),
            'total' => count($rows),
        ], $random ? 'Rekomendasi film acak berhasil dimuat.' : 'Daftar film berhasil dimuat.');

        if ($random) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    public function showtimes(Request $request): JsonResponse
    {
        BookingController::expireStalePendingBookings();
        $sql = 'SELECT * FROM public.v_jadwal_bioskop_medan WHERE 1 = 1';
        $params = [];
        $now = self::jakartaNow();

        $movieId = (int) $request->query('movie_id', 0);
        if ($movieId > 0) {
            $sql .= ' AND movie_id = ?';
            $params[] = $movieId;
        }

        $date = trim((string) $request->query('date', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $sql .= ' AND show_date = ?';
            $params[] = $date;
        } elseif ($movieId === 0) {
            $sql .= ' AND show_date >= ?';
            $params[] = $now->modify('-7 days')->format('Y-m-d');
        }

        $kecamatan = trim((string) $request->query('kecamatan', ''));
        if ($kecamatan !== '') {
            $sql .= ' AND kecamatan = ?';
            $params[] = $kecamatan;
        }

        $studioType = trim((string) $request->query('studio_type', ''));
        if ($studioType !== '') {
            $sql .= ' AND studio_type = ?';
            $params[] = $studioType;
        }

        // Partner network filter, e.g. ?cinema=CGV matches "CGV Focal Point".
        $cinema = trim((string) $request->query('cinema', ''));
        if ($cinema !== '') {
            $cinema = str_replace(['é', 'É'], ['e', 'E'], $cinema);
            $sql .= ' AND cinema_name ILIKE ?';
            $params[] = addcslashes($cinema, '%_\\').'%';
        }

        $sql .= ' ORDER BY show_date ASC, start_time ASC, cinema_name ASC LIMIT 500';

        $rows = DB::select($sql, $params);
        $showtimes = [];

        foreach ($rows as $row) {
            $showtime = $this->presentShowtime($row);
            $startsAt = self::startsAt((string) $row->show_date, (string) $row->start_time);

            $showtime['is_started'] = $startsAt <= $now;
            $showtime['starts_at'] = $startsAt->format(DATE_ATOM);

            $showtimes[] = $showtime;
        }

        return $this->ok(['showtimes' => $showtimes], 'Jadwal berhasil dimuat.');
    }

    public function seats(int $showtimeId): JsonResponse
    {
        BookingController::expireStalePendingBookings($showtimeId);

        $row = DB::table('v_jadwal_bioskop_medan')
            ->where('showtime_id', $showtimeId)
            ->first();

        if ($row === null) {
            return $this->fail('Jadwal tidak ditemukan.', [], 404);
        }

        $showtime = $this->presentShowtime($row);
        $startsAt = self::startsAt((string) $row->show_date, (string) $row->start_time);

        $showtime['is_started'] = $startsAt <= self::jakartaNow();
        $showtime['starts_at'] = $startsAt->format(DATE_ATOM);

        $seats = DB::select(
            "SELECT se.seat_id, se.seat_code, se.row_label, se.seat_number,
                    CASE WHEN active_bs.booking_seat_id IS NULL THEN false ELSE true END AS is_booked
             FROM public.seats se
             LEFT JOIN (
                 SELECT bs.booking_seat_id, bs.seat_id
                 FROM public.booking_seats bs
                 LEFT JOIN public.bookings b ON b.booking_id = bs.booking_id
                 WHERE bs.showtime_id = ?
                   AND (b.booking_id IS NULL OR b.payment_status <> 'CANCELLED')
             ) active_bs ON active_bs.seat_id = se.seat_id
             WHERE se.studio_id = ?
             ORDER BY se.row_label ASC, se.seat_number ASC",
            [$showtimeId, $row->studio_id]
        );

        $normalised = array_map(static fn (object $seat) => [
            'seat_id' => self::toInt($seat->seat_id),
            'seat_code' => (string) $seat->seat_code,
            'row_label' => (string) $seat->row_label,
            'seat_number' => self::toInt($seat->seat_number),
            'is_booked' => self::toBool($seat->is_booked),
        ], $seats);

        return $this->ok([
            'showtime' => $showtime,
            'seats' => $normalised,
        ], 'Denah kursi berhasil dimuat.');
    }

    public function studios(): JsonResponse
    {
        $rows = DB::table('studios')
            ->select('studio_id', 'cinema_name', 'kecamatan', 'address', 'studio_name', 'studio_type', 'capacity', 'base_price')
            ->orderBy('cinema_name', 'ASC')
            ->orderBy('studio_name', 'ASC')
            ->get();

        $studios = $rows->map(static fn (object $row) => [
            'studio_id' => self::toInt($row->studio_id),
            'cinema_name' => (string) $row->cinema_name,
            'kecamatan' => (string) $row->kecamatan,
            'address' => (string) $row->address,
            'studio_name' => (string) $row->studio_name,
            'studio_type' => (string) $row->studio_type,
            'capacity' => self::toInt($row->capacity),
            'base_price' => self::toFloat($row->base_price),
        ])->all();

        $types = [];
        foreach ($studios as $studio) {
            $type = $studio['studio_type'];
            if (! isset($types[$type])) {
                $types[$type] = [
                    'studio_type' => $type,
                    'min_price' => $studio['base_price'],
                    'total_studios' => 0,
                    'total_seats' => 0,
                    'cinemas' => [],
                ];
            }

            $types[$type]['min_price'] = min($types[$type]['min_price'], $studio['base_price']);
            $types[$type]['total_studios']++;
            $types[$type]['total_seats'] += $studio['capacity'];

            if (! in_array($studio['cinema_name'], $types[$type]['cinemas'], true)) {
                $types[$type]['cinemas'][] = $studio['cinema_name'];
            }
        }

        $cinemas = array_values(array_unique(array_column($studios, 'cinema_name')));
        sort($cinemas);

        $kecamatan = array_values(array_unique(array_column($studios, 'kecamatan')));
        sort($kecamatan);

        return $this->ok([
            'studios' => $studios,
            'studio_types' => array_values($types),
            'cinemas' => $cinemas,
            'kecamatan' => $kecamatan,
        ], 'Data studio berhasil dimuat.');
    }
}
