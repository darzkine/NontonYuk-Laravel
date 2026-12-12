<?php

namespace App\Http\Controllers\Api;

use App\Support\ApiAuth;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customer booking flow: atomic seat reservation, ticket listing, and cancellation.
 */
class BookingController extends BaseApiController
{
    private const MAX_SEATS = 6;

    public function create(Request $request): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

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

        $seatIds = array_values(array_unique(array_filter(
            array_map(static fn ($v) => is_numeric($v) ? (int) $v : 0, $rawSeats),
            static fn (int $id) => $id > 0
        )));
        if ($seatIds === []) {
            return $this->fail('Data pesanan belum lengkap.', ['seat_ids' => 'Kursi yang dipilih tidak valid.'], 422);
        }
        if (count($seatIds) > self::MAX_SEATS) {
            return $this->fail('Terlalu banyak kursi.', [
                'seat_ids' => 'Maksimal '.self::MAX_SEATS.' kursi dalam satu transaksi.',
            ], 422);
        }

        $user = ApiAuth::user();
        if ($user === null) {
            return $this->fail('Sesi tidak valid. Silakan masuk kembali.', [], 401);
        }

        $now = self::jakartaNow();

        try {
            DB::beginTransaction();

            // Lock AND read authoritative showtime data inside the transaction.
            $showtime = DB::selectOne(
                'SELECT sh.showtime_id, sh.show_date, sh.start_time, sh.ticket_price, sh.studio_id,
                        m.title, m.poster_path, m.age_rating, m.duration_minutes,
                        st.cinema_name, st.kecamatan, st.studio_name, st.studio_type
                 FROM public.showtimes sh
                 JOIN public.movies m ON m.id = sh.movie_id
                 JOIN public.studios st ON st.studio_id = sh.studio_id
                 WHERE sh.showtime_id = ?
                 FOR UPDATE OF sh',
                [$showtimeId]
            );

            if ($showtime === null) {
                DB::rollBack();

                return $this->fail('Jadwal tidak ditemukan.', [], 404);
            }

            if (self::startsAt((string) $showtime->show_date, (string) $showtime->start_time) <= $now) {
                DB::rollBack();

                return $this->fail('Jadwal ini sudah dimulai.', [
                    'showtime_id' => 'Pilih jadwal yang belum dimulai.',
                ], 422);
            }

            $seats = DB::table('seats')
                ->select('seat_id', 'seat_code', 'row_label', 'seat_number')
                ->where('studio_id', (int) $showtime->studio_id)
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

            DB::statement(
                "DELETE FROM public.booking_seats bs
                 USING public.bookings b
                 WHERE bs.booking_id = b.booking_id
                   AND bs.showtime_id = ?
                   AND b.payment_status = 'CANCELLED'",
                [$showtimeId]
            );

            $conflicts = DB::table('booking_seats as bs')
                ->select('se.seat_code')
                ->join('seats as se', 'se.seat_id', '=', 'bs.seat_id')
                ->leftJoin('bookings as b', 'b.booking_id', '=', 'bs.booking_id')
                ->where('bs.showtime_id', $showtimeId)
                ->whereIn('bs.seat_id', $seatIds)
                ->where(function ($q) {
                    $q->whereNull('b.booking_id')
                        ->orWhere('b.payment_status', '<>', 'CANCELLED');
                })
                ->orderBy('se.row_label', 'ASC')
                ->orderBy('se.seat_number', 'ASC')
                ->pluck('seat_code')
                ->all();

            if ($conflicts !== []) {
                $codes = array_values(array_unique($conflicts));
                DB::rollBack();

                return $this->fail(
                    'Kursi '.implode(', ', $codes).' baru saja dipesan orang lain.',
                    ['seat_ids' => 'Silakan pilih kursi lain.'],
                    409,
                    ['conflicts' => $codes]
                );
            }

            $price = (float) $showtime->ticket_price;
            $total = round($price * count($seats), 2);
            $code = $this->generateBookingCode($now);

            $bookingId = (int) DB::table('bookings')->insertGetId([
                'booking_code' => $code,
                'user_id' => (int) $user['user_id'],
                'showtime_id' => $showtimeId,
                'customer_name' => (string) $user['full_name'],
                'customer_email' => (string) $user['email'],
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
                    'movie_title' => (string) $showtime->title,
                    'poster_path' => (string) $showtime->poster_path,
                    'age_rating' => (string) $showtime->age_rating,
                    'duration_minutes' => self::toInt($showtime->duration_minutes),
                    'cinema_name' => (string) $showtime->cinema_name,
                    'kecamatan' => (string) $showtime->kecamatan,
                    'studio_name' => (string) $showtime->studio_name,
                    'studio_type' => (string) $showtime->studio_type,
                    'show_date' => (string) $showtime->show_date,
                    'start_time' => substr((string) $showtime->start_time, 0, 5),
                    'seat_codes' => array_column($seats, 'seat_code'),
                    'seat_count' => count($seats),
                    'unit_price' => $price,
                    'total_price' => $total,
                    'payment_status' => 'PAID',
                    'customer_name' => (string) $user['full_name'],
                    'customer_email' => (string) $user['email'],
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
        } catch (\Throwable) {
            DB::rollBack();

            return $this->fail('Pesanan gagal diproses. Silakan coba lagi.', [], 500);
        }
    }

    public function index(): JsonResponse
    {
        $userId = ApiAuth::id();
        $now = self::jakartaNow();

        $rows = DB::select(
            "SELECT b.booking_id, b.booking_code, b.booking_time, b.total_price, b.payment_status,
                    b.customer_name, b.customer_email,
                    sh.show_date, sh.start_time,
                    m.title AS movie_title, m.poster_path, m.age_rating, m.duration_minutes,
                    st.cinema_name, st.kecamatan, st.studio_name, st.studio_type,
                    string_agg(se.seat_code, ', ' ORDER BY se.row_label, se.seat_number) AS seat_codes,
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
             ORDER BY b.booking_time DESC",
            [$userId]
        );

        $bookings = array_map(static function (object $row) use ($now): array {
            $startsAt = self::startsAt((string) $row->show_date, (string) $row->start_time);
            $status = (string) $row->payment_status;

            return [
                'booking_id' => self::toInt($row->booking_id),
                'booking_code' => (string) $row->booking_code,
                'booking_time' => (string) $row->booking_time,
                'total_price' => self::toFloat($row->total_price),
                'payment_status' => $status,
                'customer_name' => (string) $row->customer_name,
                'customer_email' => (string) $row->customer_email,
                'movie_title' => (string) $row->movie_title,
                'poster_path' => (string) $row->poster_path,
                'age_rating' => (string) $row->age_rating,
                'duration_minutes' => self::toInt($row->duration_minutes),
                'cinema_name' => (string) $row->cinema_name,
                'kecamatan' => (string) $row->kecamatan,
                'studio_name' => (string) $row->studio_name,
                'studio_type' => (string) $row->studio_type,
                'show_date' => (string) $row->show_date,
                'start_time' => substr((string) $row->start_time, 0, 5),
                'seat_codes' => self::toList($row->seat_codes),
                'seat_count' => self::toInt($row->seat_count),
                'is_cancellable' => $status !== 'CANCELLED' && $startsAt > $now,
            ];
        }, $rows);

        return $this->ok(['bookings' => $bookings], 'Tiket kamu berhasil dimuat.');
    }

    public function cancel(int $bookingId): JsonResponse
    {
        return $this->cancelBookingRecord($bookingId, ApiAuth::id(), ApiAuth::isAdmin());
    }

    /**
     * Shared atomic cancellation used by both Customer (ownership + start-time checked)
     * and Admin (unconditional override).
     */
    public function cancelBookingRecord(int $bookingId, ?int $actorUserId, bool $isAdmin): JsonResponse
    {
        $now = self::jakartaNow();

        try {
            DB::beginTransaction();

            $booking = DB::selectOne(
                'SELECT b.booking_id, b.booking_code, b.user_id, b.showtime_id, b.payment_status,
                        sh.show_date, sh.start_time
                 FROM public.bookings b
                 JOIN public.showtimes sh ON sh.showtime_id = b.showtime_id
                 WHERE b.booking_id = ?
                 FOR UPDATE OF b',
                [$bookingId]
            );

            if ($booking === null) {
                DB::rollBack();

                return $this->fail('Transaksi tidak ditemukan.', [], 404);
            }

            if (! $isAdmin && ((int) ($booking->user_id ?? 0) !== (int) $actorUserId)) {
                DB::rollBack();

                return $this->fail('Kamu tidak berhak membatalkan tiket milik pengguna lain.', [], 403);
            }

            if ($booking->payment_status === 'CANCELLED') {
                DB::rollBack();

                return $this->fail('Tiket ini sudah dibatalkan sebelumnya.', [], 409);
            }

            if (! $isAdmin && self::startsAt((string) $booking->show_date, (string) $booking->start_time) <= $now) {
                DB::rollBack();

                return $this->fail('Tiket tidak bisa dibatalkan karena jam tayang sudah dimulai.', [], 422);
            }

            DB::selectOne('SELECT showtime_id FROM public.showtimes WHERE showtime_id = ? FOR UPDATE', [(int) $booking->showtime_id]);
            DB::table('booking_seats')->where('booking_id', $bookingId)->delete();
            DB::table('bookings')->where('booking_id', $bookingId)->update(['payment_status' => 'CANCELLED']);
            DB::commit();

            return $this->ok([
                'booking_id' => $bookingId,
                'booking_code' => (string) $booking->booking_code,
            ], 'Tiket berhasil dibatalkan dan kursi telah dikembalikan.');
        } catch (\Throwable) {
            DB::rollBack();

            return $this->fail('Gagal membatalkan transaksi. Silakan coba lagi.', [], 500);
        }
    }

    private function generateBookingCode(\DateTimeImmutable $now): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $prefix = 'TIX-'.$now->format('Ymd').'-';

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = $prefix.$suffix;
            if (! DB::table('bookings')->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        return $prefix.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }
}
