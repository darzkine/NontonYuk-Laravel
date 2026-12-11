<?php

namespace App\Http\Controllers\Api;

use App\Support\ApiAuth;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customer booking flow: create a booking and list the customer's tickets.
 */
class BookingController extends BaseApiController
{
    private const MAX_SEATS = 6;

    public function create(Request $request): JsonResponse
    {
        $input = $this->payload($request);
        $showtimeId = (int) ($input['showtime_id'] ?? 0);
        $rawSeats = $input['seat_ids'] ?? null;

        $errors = [];
        if ($showtimeId <= 0) {
            $errors['showtime_id'] = 'Jadwal wajib dipilih.';
        }
        if (! is_array($rawSeats) || $rawSeats === []) {
            $errors['seat_ids'] = 'Pilih minimal satu kursi.';
        }
        if ($errors !== []) {
            return $this->fail('Data pesanan belum lengkap.', $errors, 422);
        }

        $seatIds = array_values(array_unique(array_filter(array_map('intval', $rawSeats), static fn (int $id) => $id > 0)));
        if ($seatIds === []) {
            return $this->fail('Data pesanan belum lengkap.', ['seat_ids' => 'Kursi yang dipilih tidak valid.'], 422);
        }
        if (count($seatIds) > self::MAX_SEATS) {
            return $this->fail('Terlalu banyak kursi.', [
                'seat_ids' => 'Maksimal '.self::MAX_SEATS.' kursi dalam satu transaksi.',
            ], 422);
        }

        $showtime = $this->findShowtime($showtimeId);
        if ($showtime === null) {
            return $this->fail('Jadwal tidak ditemukan.', [], 404);
        }

        if (self::startsAt((string) $showtime['show_date'], (string) $showtime['start_time']) <= self::jakartaNow()) {
            return $this->fail('Jadwal ini sudah dimulai.', [
                'showtime_id' => 'Pilih jadwal yang belum dimulai.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $locked = DB::selectOne(
                'SELECT showtime_id FROM public.showtimes WHERE showtime_id = ? FOR UPDATE',
                [$showtimeId]
            );

            if ($locked === null) {
                DB::rollBack();

                return $this->fail('Jadwal tidak ditemukan.', [], 404);
            }

            $seats = DB::table('seats')
                ->select('seat_id', 'seat_code', 'row_label', 'seat_number')
                ->where('studio_id', $showtime['studio_id'])
                ->whereIn('seat_id', $seatIds)
                ->orderBy('row_label', 'ASC')
                ->orderBy('seat_number', 'ASC')
                ->get()
                ->map(static fn (object $s) => (array) $s)
                ->all();

            if (count($seats) !== count($seatIds)) {
                DB::rollBack();

                return $this->fail('Kursi tidak sesuai studio.', [
                    'seat_ids' => 'Sebagian kursi bukan milik studio jadwal ini.',
                ], 422);
            }

            $conflicts = DB::table('booking_seats as bs')
                ->select('se.seat_code')
                ->join('seats as se', 'se.seat_id', '=', 'bs.seat_id')
                ->where('bs.showtime_id', $showtimeId)
                ->whereIn('bs.seat_id', $seatIds)
                ->pluck('seat_code')
                ->all();

            if ($conflicts !== []) {
                DB::rollBack();

                return $this->fail(
                    'Kursi '.implode(', ', $conflicts).' baru saja dipesan orang lain.',
                    ['seat_ids' => 'Silakan pilih kursi lain.'],
                    409,
                    ['conflicts' => $conflicts]
                );
            }

            $user = ApiAuth::user();
            $price = (float) $showtime['ticket_price'];
            $total = $price * count($seats);
            $code = $this->generateBookingCode();
            $now = self::jakartaNow();

            $bookingId = (int) DB::table('bookings')->insertGetId([
                'booking_code' => $code,
                'user_id' => $user['user_id'],
                'showtime_id' => $showtimeId,
                'customer_name' => $user['full_name'],
                'customer_email' => $user['email'],
                'booking_time' => $now->format('Y-m-d H:i:s'),
                'total_price' => $total,
                'payment_status' => 'PAID',
            ], 'booking_id');

            $rows = array_map(static fn (array $seat) => [
                'booking_id' => $bookingId,
                'showtime_id' => $showtimeId,
                'seat_id' => (int) $seat['seat_id'],
            ], $seats);

            DB::table('booking_seats')->insert($rows);
            DB::commit();

            return $this->created([
                'booking' => [
                    'booking_id' => $bookingId,
                    'booking_code' => $code,
                    'booking_time' => $now->format('Y-m-d H:i:s'),
                    'movie_title' => $showtime['title'],
                    'poster_path' => $showtime['poster_path'],
                    'age_rating' => $showtime['age_rating'],
                    'duration_minutes' => self::toInt($showtime['duration_minutes']),
                    'cinema_name' => $showtime['cinema_name'],
                    'kecamatan' => $showtime['kecamatan'],
                    'studio_name' => $showtime['studio_name'],
                    'studio_type' => $showtime['studio_type'],
                    'show_date' => $showtime['show_date'],
                    'start_time' => substr((string) $showtime['start_time'], 0, 5),
                    'seat_codes' => array_column($seats, 'seat_code'),
                    'seat_count' => count($seats),
                    'unit_price' => $price,
                    'total_price' => $total,
                    'payment_status' => 'PAID',
                    'customer_name' => $user['full_name'],
                    'customer_email' => $user['email'],
                ],
            ], 'Tiket berhasil dipesan. Sampai jumpa di bioskop!');
        } catch (QueryException $e) {
            DB::rollBack();

            if (stripos($e->getMessage(), 'uq_showtime_seat') !== false) {
                return $this->fail('Kursi yang kamu pilih baru saja dipesan orang lain.', [
                    'seat_ids' => 'Silakan muat ulang denah dan pilih kursi lain.',
                ], 409);
            }

            return $this->fail('Pesanan gagal diproses. Silakan coba lagi.', [], 500);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->fail('Pesanan gagal diproses. Silakan coba lagi.', [], 500);
        }
    }

    public function index(): JsonResponse
    {
        $userId = ApiAuth::id();

        $rows = DB::select(
            'SELECT b.booking_id, b.booking_code, b.booking_time, b.total_price, b.payment_status,
                    b.customer_name, b.customer_email,
                    sh.show_date, sh.start_time,
                    m.title AS movie_title, m.poster_path, m.age_rating, m.duration_minutes,
                    st.cinema_name, st.kecamatan, st.studio_name, st.studio_type,
                    string_agg(se.seat_code, \', \' ORDER BY se.row_label, se.seat_number) AS seat_codes,
                    count(bs.booking_seat_id) AS seat_count
             FROM public.bookings b
             JOIN public.showtimes sh ON sh.showtime_id = b.showtime_id
             JOIN public.movies m ON m.id = sh.movie_id
             JOIN public.studios st ON st.studio_id = sh.studio_id
             LEFT JOIN public.booking_seats bs ON bs.booking_id = b.booking_id
             LEFT JOIN public.seats se ON se.seat_id = bs.seat_id
             WHERE b.user_id = ?
             GROUP BY b.booking_id, sh.show_date, sh.start_time, m.title, m.poster_path,
                      m.age_rating, m.duration_minutes, st.cinema_name, st.kecamatan,
                      st.studio_name, st.studio_type
             ORDER BY b.booking_time DESC',
            [$userId]
        );

        $bookings = array_map(static fn (object $row): array => [
            'booking_id' => self::toInt($row->booking_id),
            'booking_code' => $row->booking_code,
            'booking_time' => $row->booking_time,
            'total_price' => self::toFloat($row->total_price),
            'payment_status' => $row->payment_status,
            'customer_name' => $row->customer_name,
            'customer_email' => $row->customer_email,
            'movie_title' => $row->movie_title,
            'poster_path' => $row->poster_path,
            'age_rating' => $row->age_rating,
            'duration_minutes' => self::toInt($row->duration_minutes),
            'cinema_name' => $row->cinema_name,
            'kecamatan' => $row->kecamatan,
            'studio_name' => $row->studio_name,
            'studio_type' => $row->studio_type,
            'show_date' => $row->show_date,
            'start_time' => substr((string) $row->start_time, 0, 5),
            'seat_codes' => self::toList($row->seat_codes),
            'seat_count' => self::toInt($row->seat_count),
        ], $rows);

        return $this->ok(['bookings' => $bookings], 'Tiket kamu berhasil dimuat.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findShowtime(int $showtimeId): ?array
    {
        $row = DB::table('showtimes as sh')
            ->select(
                'sh.showtime_id', 'sh.show_date', 'sh.start_time', 'sh.ticket_price', 'sh.studio_id',
                'm.title', 'm.poster_path', 'm.age_rating', 'm.duration_minutes',
                'st.cinema_name', 'st.kecamatan', 'st.studio_name', 'st.studio_type'
            )
            ->join('movies as m', 'm.id', '=', 'sh.movie_id')
            ->join('studios as st', 'st.studio_id', '=', 'sh.studio_id')
            ->where('sh.showtime_id', $showtimeId)
            ->first();

        return $row === null ? null : (array) $row;
    }

    private function generateBookingCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $prefix = 'TIX-'.self::jakartaNow()->format('Ymd').'-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = $prefix.$suffix;
            if (! DB::table('bookings')->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        return $prefix.strtoupper(bin2hex(random_bytes(3)));
    }
}
