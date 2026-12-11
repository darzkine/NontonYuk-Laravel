<?php

namespace App\Http\Controllers\Api;

use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthController extends BaseApiController
{
    private const LOGIN_MAX_ATTEMPTS = 10;
    private const LOGIN_WINDOW_SECONDS = 60;

    public function register(Request $request): JsonResponse
    {
        $input = $this->payload($request);
        if (isset($input['email'])) {
            $input['email'] = mb_strtolower(trim((string) $input['email']));
        }

        $errors = $this->validateFields($input, [
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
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

        $now = self::jakartaNow();
        $fullName = trim((string) $input['full_name']);
        $email = (string) $input['email'];

        $userId = (int) DB::table('users')->insertGetId([
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => password_hash((string) $input['password'], PASSWORD_BCRYPT),
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'role' => 'customer',
            'created_at' => $now->format('Y-m-d H:i:s'),
        ], 'user_id');

        $token = $this->issueToken($userId);

        return $this->created([
            'token' => $token,
            'user' => [
                'user_id' => $userId,
                'full_name' => $fullName,
                'email' => $email,
                'role' => 'customer',
            ],
        ], 'Selamat datang di NontonYuk! Akun kamu sudah aktif.');
    }

    public function login(Request $request): JsonResponse
    {
        $input = $this->payload($request);

        $errors = $this->validateFields($input, [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email' => 'Email',
            'password' => 'Kata sandi',
        ]);

        if ($errors !== []) {
            return $this->fail('Email dan kata sandi wajib diisi.', $errors, 422);
        }

        $throttleKey = 'login_'.md5((string) $request->ip());
        $attempts = (int) Cache::get($throttleKey, 0);

        if ($attempts >= self::LOGIN_MAX_ATTEMPTS) {
            return $this->fail('Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.', [], 429);
        }

        $email = mb_strtolower(trim((string) $input['email']));
        $user = DB::table('users')
            ->select('user_id', 'full_name', 'email', 'phone', 'role', 'password_hash')
            ->where('email', $email)
            ->first();

        if ($user === null || ! password_verify((string) $input['password'], $user->password_hash)) {
            Cache::put($throttleKey, $attempts + 1, self::LOGIN_WINDOW_SECONDS);

            return $this->fail('Email atau kata sandi salah.', [], 401);
        }

        Cache::forget($throttleKey);

        $token = $this->issueToken((int) $user->user_id);

        return $this->ok([
            'token' => $token,
            'user' => [
                'user_id' => (int) $user->user_id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 'Berhasil masuk. Selamat menonton!');
    }

    public function logout(): JsonResponse
    {
        $user = ApiAuth::user();

        DB::table('users')
            ->where('user_id', $user['user_id'])
            ->update(['api_token' => null]);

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
