<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlled CORS for `/api/*` + baseline security headers for every response.
 */
class CorsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $securityHeaders = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];

        $isApi = $request->is('api') || $request->is('api/*');
        $corsHeaders = [];

        if ($isApi) {
            $allowedOrigin = $this->resolveAllowedOrigin($request);
            if ($allowedOrigin !== null) {
                $corsHeaders['Access-Control-Allow-Origin'] = $allowedOrigin;
                if ($allowedOrigin !== '*') {
                    $corsHeaders['Vary'] = 'Origin';
                }
            }
            $corsHeaders['Access-Control-Allow-Headers'] = 'Authorization, Content-Type, X-Requested-With, Accept';
            $corsHeaders['Access-Control-Allow-Methods'] = 'GET, POST, PUT, DELETE, OPTIONS';
            $corsHeaders['Access-Control-Max-Age'] = '86400';

            if ($request->isMethod('OPTIONS')) {
                return response('', 204, array_merge($securityHeaders, $corsHeaders));
            }
        }

        $response = $next($request);

        foreach (array_merge($securityHeaders, $corsHeaders) as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }

    private function resolveAllowedOrigin(Request $request): ?string
    {
        $origin = trim((string) $request->header('Origin', ''));
        if ($origin === '') {
            return null;
        }

        $configured = trim((string) env('CORS_ALLOWED_ORIGINS', ''));
        if ($configured === '*') {
            return '*';
        }

        $whitelist = array_values(array_filter(array_map('trim', explode(',', $configured))));
        $parts = parse_url((string) config('app.url'));
        if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
            $whitelist[] = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        }

        if (in_array($origin, $whitelist, true)) {
            return $origin;
        }

        if (! app()->isProduction() && preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#i', $origin) === 1) {
            return $origin;
        }

        return null;
    }
}
