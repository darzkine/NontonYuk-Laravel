<?php

namespace App\Http\Middleware;

use App\Support\ApiAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-token guard for /api/*.
 *
 * Only the sha256 hash of a token is stored in users.api_token.
 * Optional middleware parameter enforces role: `apiauth:admin`.
 */
class ApiAuthMiddleware
{
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        $header = $request->header('Authorization', '');

        if (! preg_match('/^Bearer\s+([A-Fa-f0-9]{64})$/', $header, $matches)) {
            return $this->deny(401, 'Token tidak ditemukan. Silakan masuk terlebih dahulu.');
        }

        $user = DB::table('users')
            ->select('user_id', 'full_name', 'email', 'phone', 'role')
            ->where('api_token', hash('sha256', $matches[1]))
            ->first();

        if ($user === null) {
            return $this->deny(401, 'Sesi sudah berakhir. Silakan masuk kembali.');
        }

        $userData = (array) $user;

        if ($requiredRole !== null && $userData['role'] !== $requiredRole) {
            return $this->deny(403, 'Akses ditolak. Halaman ini hanya untuk '.$requiredRole.'.');
        }

        $userData['user_id'] = (int) $userData['user_id'];
        ApiAuth::set($userData);

        return $next($request);
    }

    private function deny(int $status, string $message): Response
    {
        return response()->json([
            'status' => false,
            'message' => $message,
            'errors' => new \stdClass(),
        ], $status);
    }
}
