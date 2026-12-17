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
    private const PAYMENT_WINDOW_MINUTES = 10;
    private const PAYMENT_METHODS = [
        'QRIS',
        'VA_BCA',
        'VA_MANDIRI',
        'VA_BNI',
        'EWALLET_GOPAY',
        'EWALLET_OVO',
        'EWALLET_DANA',
    ];

    /**
     * Releases seats held by PENDING bookings whose payment window has elapsed.
     */
    public static function expireStalePendingBookings(?int $showtimeId = null): void
    {
        $nowStr = self::jakartaNow()->format('Y-m-d H:i:s');

        $query = DB::table('bookings')
            ->where('payment_status', 'PENDING')
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', $nowStr);

        if ($showtimeId !== null) {
            $query->where('showtime_id', $showtimeId);
        }

        $expiredIds = $query->pluck('booking_id')->all();
        if ($expiredIds === []) {
            return;
        }

        DB::transaction(static function () use ($expiredIds): void {
            DB::table('booking_seats')->whereIn('booking_id', $expiredIds)->delete();
            DB::table('bookings')
                ->whereIn('booking_id', $expiredIds)
                ->where('payment_status', 'PENDING')
                ->update(['payment_status' => 'CANCELLED']);
        });
    }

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
        self::expireStalePendingBookings($showtimeId);

        try {
            DB::beginTransaction();

            // Lock AND read authoritative showtime data inside the transaction.
            $showtime = DB::selectOne(
                'SELECT sh.showtime_id, sh.movie_id, sh.show_date, sh.start_time, sh.ticket_price, sh.studio_id,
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
            $expiresAt = $now->modify('+'.self::PAYMENT_WINDOW_MINUTES.' minutes');

            $bookingId = (int) DB::table('bookings')->insertGetId([
                'booking_code' => $code,
                'user_id' => (int) $user['user_id'],
                'showtime_id' => $showtimeId,
                'customer_name' => (string) $user['full_name'],
                'customer_email' => (string) $user['email'],
                'booking_time' => $now->format('Y-m-d H:i:s'),
                'total_price' => $total,
                'payment_status' => 'PENDING',
                'payment_expires_at' => $expiresAt->format('Y-m-d H:i:s'),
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
                    'movie_id' => self::toInt($showtime->movie_id ?? 0),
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
                    'payment_status' => 'PENDING',
                    'payment_method' => null,
                    'payment_code' => null,
                    'payment_expires_at' => $expiresAt->format(DATE_ATOM),
                    'paid_at' => null,
                    'customer_name' => (string) $user['full_name'],
                    'customer_email' => (string) $user['email'],
                ],
            ], 'Kursi berhasil dikunci. Selesaikan pembayaran sebelum waktu habis.');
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
        self::expireStalePendingBookings();
        $userId = ApiAuth::id();
        $now = self::jakartaNow();

        $rows = DB::select(
            "SELECT b.booking_id, b.booking_code, b.booking_time, b.total_price, b.payment_status,
                    b.payment_method, b.payment_code, b.payment_expires_at, b.paid_at,
                    b.customer_name, b.customer_email,
                    sh.movie_id, sh.show_date, sh.start_time,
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
             GROUP BY b.booking_id, sh.movie_id, sh.show_date, sh.start_time, m.title, m.poster_path,
                      m.age_rating, m.duration_minutes, st.cinema_name, st.kecamatan,
                      st.studio_name, st.studio_type
             ORDER BY b.booking_time DESC",
            [$userId]
        );

        $bookings = array_map(static function (object $row) use ($now): array {
            return self::formatBookingRow($row, $now);
        }, $rows);

        return $this->ok(['bookings' => $bookings], 'Tiket kamu berhasil dimuat.');
    }

    public function show(string $bookingCode): JsonResponse
    {
        self::expireStalePendingBookings();
        $now = self::jakartaNow();
        $code = strtoupper(trim($bookingCode));

        $row = $this->findBookingByCode($code);
        if ($row === null) {
            return $this->fail('Transaksi tidak ditemukan.', [], 404);
        }

        if (! ApiAuth::isAdmin() && ((int) ($row->user_id ?? 0) !== (int) ApiAuth::id())) {
            return $this->fail('Kamu tidak berhak mengakses transaksi milik pengguna lain.', [], 403);
        }

        return $this->ok([
            'booking' => self::formatBookingRow($row, $now),
            'server_now' => $now->format(DATE_ATOM),
        ], 'Detail pembayaran berhasil dimuat.');
    }

    public function pay(Request $request, int $bookingId): JsonResponse
    {
        $input = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        $method = strtoupper(trim((string) ($input['payment_method'] ?? '')));
        if (! in_array($method, self::PAYMENT_METHODS, true)) {
            return $this->fail('Metode pembayaran tidak valid.', [
                'payment_method' => 'Pilih metode pembayaran yang tersedia (QRIS, VA, atau E-Wallet).',
            ], 422);
        }

        self::expireStalePendingBookings();
        $now = self::jakartaNow();
        $userId = ApiAuth::id();
        $isAdmin = ApiAuth::isAdmin();

        try {
            DB::beginTransaction();

            $booking = DB::selectOne(
                'SELECT b.booking_id, b.booking_code, b.user_id, b.showtime_id, b.payment_status, b.payment_expires_at,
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

            if (! $isAdmin && ((int) ($booking->user_id ?? 0) !== (int) $userId)) {
                DB::rollBack();

                return $this->fail('Kamu tidak berhak membayar transaksi milik pengguna lain.', [], 403);
            }

            if ($booking->payment_status === 'PAID') {
                DB::rollBack();

                return $this->fail('Tiket ini sudah dibayar sebelumnya.', [], 409);
            }

            if ($booking->payment_status === 'CANCELLED') {
                DB::rollBack();

                return $this->fail('Transaksi ini sudah dibatalkan atau kedaluwarsa.', [], 409);
            }

            $expiresAt = self::parseJakartaTimestamp($booking->payment_expires_at);
            $startsAt = self::startsAt((string) $booking->show_date, (string) $booking->start_time);

            if (($expiresAt !== null && $expiresAt <= $now) || $startsAt <= $now) {
                DB::selectOne('SELECT showtime_id FROM public.showtimes WHERE showtime_id = ? FOR UPDATE', [(int) $booking->showtime_id]);
                DB::table('booking_seats')->where('booking_id', $bookingId)->delete();
                DB::table('bookings')->where('booking_id', $bookingId)->update(['payment_status' => 'CANCELLED']);
                DB::commit();

                return $this->fail('Waktu pembayaran telah habis. Kursi telah dilepas kembali.', [], 410);
            }

            $paymentCode = $this->generatePaymentCode($method, (string) $booking->booking_code);

            DB::table('bookings')
                ->where('booking_id', $bookingId)
                ->update([
                    'payment_status' => 'PAID',
                    'payment_method' => $method,
                    'payment_code' => $paymentCode,
                    'paid_at' => $now->format('Y-m-d H:i:s'),
                ]);

            DB::commit();

            $updated = $this->findBookingByCode((string) $booking->booking_code);

            return $this->ok([
                'booking' => $updated !== null ? self::formatBookingRow($updated, $now) : null,
                'server_now' => $now->format(DATE_ATOM),
            ], 'Pembayaran berhasil! E-Ticket kamu sudah terbit.');
        } catch (\Throwable) {
            DB::rollBack();

            return $this->fail('Pembayaran gagal diproses. Silakan coba lagi.', [], 500);
        }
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
        self::expireStalePendingBookings();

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

    private function findBookingByCode(string $bookingCode): ?object
    {
        return DB::selectOne(
            "SELECT b.booking_id, b.booking_code, b.user_id, b.booking_time, b.total_price, b.payment_status,
                    b.payment_method, b.payment_code, b.payment_expires_at, b.paid_at,
                    b.customer_name, b.customer_email,
                    sh.movie_id, sh.show_date, sh.start_time, sh.ticket_price,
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
             WHERE UPPER(b.booking_code) = ?
             GROUP BY b.booking_id, sh.movie_id, sh.show_date, sh.start_time, sh.ticket_price,
                      m.title, m.poster_path, m.age_rating, m.duration_minutes,
                      st.cinema_name, st.kecamatan, st.studio_name, st.studio_type",
            [$bookingCode]
        );
    }

    private static function formatBookingRow(object $row, \DateTimeImmutable $now): array
    {
        $startsAt = self::startsAt((string) $row->show_date, (string) $row->start_time);
        $status = (string) $row->payment_status;
        $expiresAt = self::parseJakartaTimestamp($row->payment_expires_at ?? null);
        $paidAt = self::parseJakartaTimestamp($row->paid_at ?? null);

        return [
            'booking_id' => self::toInt($row->booking_id),
            'booking_code' => (string) $row->booking_code,
            'booking_time' => (string) $row->booking_time,
            'total_price' => self::toFloat($row->total_price),
            'unit_price' => isset($row->ticket_price) ? self::toFloat($row->ticket_price) : null,
            'payment_status' => $status,
            'payment_method' => $row->payment_method !== null ? (string) $row->payment_method : null,
            'payment_code' => $row->payment_code !== null ? (string) $row->payment_code : null,
            'payment_expires_at' => $expiresAt?->format(DATE_ATOM),
            'paid_at' => $paidAt?->format(DATE_ATOM),
            'customer_name' => (string) $row->customer_name,
            'customer_email' => (string) $row->customer_email,
            'movie_id' => isset($row->movie_id) ? self::toInt($row->movie_id) : null,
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
            'is_payable' => $status === 'PENDING' && $startsAt > $now && ($expiresAt === null || $expiresAt > $now),
            'is_cancellable' => $status !== 'CANCELLED' && $startsAt > $now,
        ];
    }

    private static function parseJakartaTimestamp(?string $value): ?\DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($value, new \DateTimeZone('Asia/Jakarta'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function generatePaymentCode(string $method, string $bookingCode): string
    {
        $digits = str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);

        return match ($method) {
            'QRIS' => 'QRIS-'.$bookingCode,
            'VA_BCA' => '880108'.$digits,
            'VA_MANDIRI' => '890108'.$digits,
            'VA_BNI' => '870108'.$digits,
            'EWALLET_GOPAY' => 'GP-'.$digits,
            'EWALLET_OVO' => 'OVO-'.$digits,
            'EWALLET_DANA' => 'DANA-'.$digits,
            default => 'PAY-'.$digits,
        };
    }
}
