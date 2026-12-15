<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Proxies read-only & auth requests to partner APIs (AniCine & Soundtrack Catalog)
 * so the Blade frontend avoids browser CORS issues and handles upstream timeouts cleanly.
 */
class PartnerApiController extends Controller
{
    private const ANICINE_BASE = 'https://api-anicine.vulnera.web.id/api/v1';
    private const SOUNDTRACK_BASE = 'https://api-belakanglayar.vulnera.web.id/api';
    private const TIMEOUT_SECONDS = 12;

    public function animeList(Request $request): JsonResponse
    {
        $query = array_filter($request->only([
            'q', 'type_id', 'genre_id', 'year', 'sort', 'page', 'per_page',
        ]), static fn ($v) => $v !== null && $v !== '');

        return $this->forwardGet(self::ANICINE_BASE . '/anime', $query);
    }

    public function animeMeta(): JsonResponse
    {
        $cached = Cache::get('partner_anicine_meta');
        if (is_array($cached)) {
            return response()->json($cached);
        }

        $res = $this->forwardGet(self::ANICINE_BASE . '/anime/meta');
        if ($res->getStatusCode() === 200) {
            Cache::put('partner_anicine_meta', $res->getData(true), 600);
        }

        return $res;
    }

    public function animeTrending(Request $request): JsonResponse
    {
        $query = array_filter($request->only(['type', 'limit']), static fn ($v) => $v !== null && $v !== '');
        $cacheKey = 'partner_anicine_trending_' . md5(json_encode($query));

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json($cached);
        }

        $res = $this->forwardGet(self::ANICINE_BASE . '/anime/trending', $query);
        if ($res->getStatusCode() === 200) {
            Cache::put($cacheKey, $res->getData(true), 300);
        }

        return $res;
    }

    public function animeTheatrical(Request $request): JsonResponse
    {
        $query = array_filter($request->only(['status']), static fn ($v) => $v !== null && $v !== '');

        return $this->forwardGet(self::ANICINE_BASE . '/anime/theatrical', $query);
    }

    public function animeDetail(int $id): JsonResponse
    {
        return $this->forwardGet(self::ANICINE_BASE . '/anime/' . $id);
    }

    public function soundtracks(Request $request): JsonResponse
    {
        $query = array_filter($request->only([
            'page', 'limit', 'q', 'media_type', 'usage_type',
            'partner_source', 'partner_media_id', 'has_audio',
        ]), static fn ($v) => $v !== null && $v !== '');

        return $this->forwardGet(self::SOUNDTRACK_BASE . '/soundtracks', $query);
    }

    public function soundtrackDetail(string $slugOrId): JsonResponse
    {
        return $this->forwardGet(self::SOUNDTRACK_BASE . '/soundtracks/' . rawurlencode($slugOrId));
    }

    public function soundtrackAudio(Request $request, string $slugOrId): JsonResponse
    {
        $auth = $request->header('Authorization');

        if (! $auth) {
            return response()->json([
                'status' => 401,
                'message' => 'Silakan masuk ke akun Soundtrack terlebih dahulu untuk memutar audio.',
            ], 401);
        }

        return $this->forwardGet(
            self::SOUNDTRACK_BASE . '/soundtracks/' . rawurlencode($slugOrId) . '/audio',
            [],
            ['Authorization' => $auth]
        );
    }

    public function soundtrackWorks(Request $request): JsonResponse
    {
        $query = array_filter($request->only([
            'page', 'limit', 'q', 'media_type', 'partner_source', 'release_year',
        ]), static fn ($v) => $v !== null && $v !== '');

        return $this->forwardGet(self::SOUNDTRACK_BASE . '/works', $query);
    }

    public function soundtrackLogin(Request $request): JsonResponse
    {
        return $this->forwardPost(
            self::SOUNDTRACK_BASE . '/auth/login',
            $request->only(['identifier', 'password'])
        );
    }

    public function soundtrackRegister(Request $request): JsonResponse
    {
        return $this->forwardPost(
            self::SOUNDTRACK_BASE . '/auth/register',
            $request->only(['username', 'email', 'password', 'full_name'])
        );
    }

    public function soundtrackRefresh(Request $request): JsonResponse
    {
        return $this->forwardPost(
            self::SOUNDTRACK_BASE . '/auth/refresh',
            $request->only(['refresh_token'])
        );
    }

    /**
     * @param array<string, mixed>  $query
     * @param array<string, string> $headers
     */
    private function forwardGet(string $url, array $query = [], array $headers = []): JsonResponse
    {
        return $this->forwardRequest('GET', $url, $query, $headers);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function forwardPost(string $url, array $body): JsonResponse
    {
        return $this->forwardRequest('POST', $url, $body);
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $headers
     */
    private function forwardRequest(string $method, string $url, array $payload = [], array $headers = []): JsonResponse
    {
        try {
            $client = Http::timeout(self::TIMEOUT_SECONDS)
                ->acceptJson()
                ->withHeaders($headers);

            // Windows PHP installations often lack curl.cainfo/openssl.cafile in local dev.
            if (app()->isLocal() && ! ini_get('curl.cainfo') && ! ini_get('openssl.cafile')) {
                $client = $client->withoutVerifying();
            }

            $response = $method === 'POST'
                ? $client->asJson()->post($url, $payload)
                : $client->get($url, $payload);

            $json = $response->json();

            if (! is_array($json)) {
                return response()->json([
                    'status' => $response->status() ?: 502,
                    'message' => 'Server partner sedang tidak tersedia (HTTP ' . $response->status() . '). Coba lagi nanti.',
                ], $response->status() >= 400 ? $response->status() : 502);
            }

            return response()->json($json, $response->status());
        } catch (ConnectionException $e) {
            return response()->json([
                'status' => 504,
                'message' => 'Tidak dapat terhubung ke server partner. Periksa koneksi atau coba beberapa saat lagi.',
            ], 504);
        }
    }
}
