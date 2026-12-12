<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Shared JSON response envelope, safe JSON payload reader, and PostgreSQL normalisation.
 */
abstract class BaseApiController extends Controller
{
    protected bool $malformedJson = false;

    protected function ok(mixed $data = null, string $message = 'Berhasil', int $code = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    protected function created(mixed $data = null, string $message = 'Berhasil dibuat'): JsonResponse
    {
        return $this->ok($data, $message, 201);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed>  $extra
     */
    protected function fail(string $message, array $errors = [], int $code = 422, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'status' => false,
            'message' => $message,
            'errors' => $errors === [] ? new \stdClass() : $errors,
        ], $extra), $code);
    }

    protected static function toFloat(mixed $value): float
    {
        return $value === null ? 0.0 : (float) $value;
    }

    protected static function toInt(mixed $value): int
    {
        return $value === null ? 0 : (int) $value;
    }

    protected static function toBool(mixed $value): bool
    {
        return $value === true || $value === 't' || $value === 'true' || $value === 1 || $value === '1';
    }

    /**
     * @return list<string>
     */
    protected static function toList(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $v) => $v !== ''));
    }

    protected function presentMovie(object|array $row): array
    {
        $row = (array) $row;

        return [
            'movie_id' => self::toInt($row['movie_id']),
            'title' => (string) $row['title'],
            'original_title' => (string) $row['original_title'],
            'release_date' => (string) $row['release_date'],
            'original_language' => (string) $row['original_language'],
            'duration_minutes' => self::toInt($row['duration_minutes']),
            'age_rating' => (string) $row['age_rating'],
            'vote_average' => self::toFloat($row['vote_average']),
            'vote_count' => self::toInt($row['vote_count']),
            'popularity' => self::toFloat($row['popularity']),
            'genre_ids' => array_map('intval', self::toList($row['genre_ids'] ?? null)),
            'genre_names' => self::toList($row['genre_names'] ?? null),
            'poster_path' => (string) $row['poster_path'],
            'backdrop_path' => (string) $row['backdrop_path'],
            'overview' => (string) $row['overview'],
        ];
    }

    protected function presentShowtime(object|array $row): array
    {
        $row = (array) $row;

        return [
            'showtime_id' => self::toInt($row['showtime_id']),
            'movie_id' => self::toInt($row['movie_id']),
            'movie_title' => (string) $row['movie_title'],
            'age_rating' => (string) $row['age_rating'],
            'duration_minutes' => self::toInt($row['duration_minutes']),
            'poster_path' => (string) $row['poster_path'],
            'show_date' => (string) $row['show_date'],
            'start_time' => substr((string) $row['start_time'], 0, 5),
            'studio_id' => self::toInt($row['studio_id']),
            'cinema_name' => (string) $row['cinema_name'],
            'kecamatan' => (string) $row['kecamatan'],
            'studio_name' => (string) $row['studio_name'],
            'studio_type' => (string) $row['studio_type'],
            'ticket_price' => self::toFloat($row['ticket_price']),
            'total_capacity' => self::toInt($row['total_capacity']),
            'seats_booked' => self::toInt($row['seats_booked']),
            'seats_available' => self::toInt($row['seats_available']),
        ];
    }

    /**
     * Reads JSON body safely without silently swallowing invalid JSON syntax.
     *
     * @return array<string, mixed>
     */
    protected function payload(Request $request): array
    {
        $this->malformedJson = false;
        $rawBody = (string) $request->getContent();
        $contentType = strtolower((string) $request->header('Content-Type', ''));

        if ($rawBody !== '' && (str_contains($contentType, 'application/json') || str_starts_with(ltrim($rawBody), '{') || str_starts_with(ltrim($rawBody), '['))) {
            try {
                $decoded = json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR);

                return is_array($decoded) ? $decoded : [];
            } catch (\JsonException) {
                $this->malformedJson = true;

                return [];
            }
        }

        return $request->post();
    }

    protected static function jakartaNow(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    }

    protected static function startsAt(string $date, string $time): DateTimeImmutable
    {
        return new DateTimeImmutable(
            trim($date).' '.substr(trim($time), 0, 8),
            new DateTimeZone('Asia/Jakarta')
        );
    }

    /**
     * @param array<string, mixed>  $input
     * @param array<string, mixed>  $rules
     * @param array<string, string> $attributes
     * @param array<string, string> $customMessages
     * @return array<string, string>
     */
    protected function validateFields(array $input, array $rules, array $attributes = [], array $customMessages = []): array
    {
        $messages = array_merge([
            'required' => ':attribute wajib diisi.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => 'Format email tidak valid.',
            'unique' => ':attribute sudah terdaftar.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'gt' => ':attribute harus lebih besar dari :value.',
            'lt' => ':attribute harus lebih kecil dari :value.',
            'gte' => ':attribute minimal :value.',
            'lte' => ':attribute maksimal :value.',
            'in' => ':attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
            'date_format' => 'Format :attribute tidak valid.',
        ], $customMessages);

        $validator = Validator::make($input, $rules, $messages, $attributes);

        if (! $validator->fails()) {
            return [];
        }

        $errors = [];
        foreach ($validator->errors()->toArray() as $field => $msgs) {
            $errors[$field] = $msgs[0] ?? 'Input tidak valid.';
        }

        return $errors;
    }
}
