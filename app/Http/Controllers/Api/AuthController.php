<?php

namespace App\Http\Controllers\Api;

use App\Support\ApiAuth;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthController extends BaseApiController
{
    private const LOGIN_MAX_ATTEMPTS = 10;
    private const LOGIN_WINDOW_SECONDS = 60;
    private const REG_MAX_ATTEMPTS = 6;
    private const REG_WINDOW_SECONDS = 60;

    // Evaluated on unknown emails so login timing stays uniform.
    private const DUMMY_BCRYPT_HASH = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';

    public function register(Request $request): JsonResponse
    {
        $raw = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        $ipKey = 'reg_ip_'.md5((string) $request->ip());
        $regAttempts = (int) Cache::get($ipKey, 0);
        if ($regAttempts >= self::REG_MAX_ATTEMPTS) {
            return $this->fail('Terlalu banyak pendaftaran dari koneksi ini. Coba lagi dalam satu menit.', [], 429);
        }

        $input = [
            'full_name' => trim((string) ($raw['full_name'] ?? '')),
            'email' => mb_strtolower(trim((string) ($raw['email'] ?? ''))),
            'password' => (string) ($raw['password'] ?? ''),
            'phone' => trim((string) ($raw['phone'] ?? '')) ?: null,
        ];

        $errors = $this->validateFields($input, [
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'phone' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
        ], [
            'full_name' => 'Nama lengkap',
            'email' => 'Email',
            'password' => 'Kata sandi',
            'phone' => 'Nomor HP',
        ]);

        if ($errors !== []) {
            return $this->fail('Data pendaftaran belum lengkap.', $errors, 422);
        }

        if (DB::selectOne('SELECT 1 FROM public.users WHERE LOWER(email) = LOWER(?) LIMIT 1', [$input['email']]) !== null) {
            return $this->fail('Data pendaftaran belum lengkap.', ['email' => 'Email sudah terdaftar.'], 422);
        }

        try {
            $now = self::jakartaNow();
            $userId = (int) DB::table('users')->insertGetId([
                'full_name' => $input['full_name'],
                'email' => $input['email'],
                'password_hash' => password_hash($input['password'], PASSWORD_BCRYPT),
                'phone' => $input['phone'],
                'role' => 'customer',
                'created_at' => $now->format('Y-m-d H:i:s'),
            ], 'user_id');

            Cache::put($ipKey, $regAttempts + 1, self::REG_WINDOW_SECONDS);
            $token = $this->issueToken($userId);

            return $this->created([
                'token' => $token,
                'user' => [
                    'user_id' => $userId,
                    'full_name' => $input['full_name'],
                    'email' => $input['email'],
                    'role' => 'customer',
                ],
            ], 'Selamat datang di NontonYuk! Akun kamu sudah aktif.');
        } catch (QueryException $e) {
            if (stripos($e->getMessage(), 'email') !== false || stripos($e->getMessage(), 'unique') !== false) {
                return $this->fail('Data pendaftaran belum lengkap.', ['email' => 'Email sudah terdaftar.'], 422);
            }

            return $this->fail('Pendaftaran gagal diproses. Silakan coba lagi.', [], 500);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $raw = $this->payload($request);
        if ($this->malformedJson) {
            return $this->fail('Format JSON tidak valid.', [], 400);
        }

        $input = [
            'email' => mb_strtolower(trim((string) ($raw['email'] ?? ''))),
            'password' => (string) ($raw['password'] ?? ''),
        ];

        $errors = $this->validateFields($input, [
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'max:72'],
        ], [
            'email' => 'Email',
            'password' => 'Kata sandi',
        ]);

        if ($errors !== []) {
            return $this->fail('Email dan kata sandi wajib diisi.', $errors, 422);
        }

        $ipKey = 'login_ip_'.md5((string) $request->ip());
        $emailKey = 'login_em_'.md5($input['email']);
        $ipAttempts = (int) Cache::get($ipKey, 0);
        $emailAttempts = (int) Cache::get($emailKey, 0);

        if ($ipAttempts >= self::LOGIN_MAX_ATTEMPTS || $emailAttempts >= self::LOGIN_MAX_ATTEMPTS) {
            return $this->fail('Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.', [], 429);
        }

        $user = DB::selectOne(
            'SELECT user_id, full_name, email, phone, role, password_hash
             FROM public.users
             WHERE LOWER(email) = LOWER(?)
             LIMIT 1',
            [$input['email']]
        );

        $hash = $user !== null ? (string) $user->password_hash : self::DUMMY_BCRYPT_HASH;
        $passwordOk = password_verify($input['password'], $hash);

        if ($user === null || ! $passwordOk) {
            Cache::put($ipKey, $ipAttempts + 1, self::LOGIN_WINDOW_SECONDS);
            Cache::put($emailKey, $emailAttempts + 1, self::LOGIN_WINDOW_SECONDS);

            return $this->fail('Email atau kata sandi salah.', [], 401);
        }

        Cache::forget($ipKey);
        Cache::forget($emailKey);

        $token = $this->issueToken((int) $user->user_id);

        return $this->ok([
            'token' => $token,
            'user' => [
                'user_id' => (int) $user->user_id,
                'full_name' => (string) $user->full_name,
                'email' => (string) $user->email,
                'role' => (string) $user->role,
            ],
        ], 'Berhasil masuk. Selamat menonton!');
    }

    public function logout(): JsonResponse
    {
        $userId = ApiAuth::id();
        if ($userId !== null) {
            DB::table('users')
                ->where('user_id', $userId)
                ->update(['api_token' => null]);
        }

        return $this->ok(null, 'Kamu sudah keluar.');
    }

    public function me(): JsonResponse
    {
        return $this->ok(['user' => ApiAuth::user()], 'Sesi valid');
    }

    private function issueToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));

        DB::table('users')
            ->where('user_id', $userId)
            ->update(['api_token' => hash('sha256', $token)]);

        return $token;
    }
}
