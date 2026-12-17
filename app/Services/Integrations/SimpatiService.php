<?php

namespace App\Services\Integrations;

use App\Services\DTO\ApiResponse;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SimpatiService extends AbstractApiClient
{
    public const TOKEN_CACHE_KEY = 'simpati_api_bearer_token';
    private const CACHE_VERSION_KEY = 'simpati_api_cache_version';

    protected function serviceName(): string
    {
        return 'simpati';
    }

    protected function config(): array
    {
        return [
            'base_url' => config('services.simpati.base_url'),
            'auth_type' => 'bearer_login',
            'connect_timeout' => 10,
            'timeout' => 20,
        ];
    }

    /**
     * Ambil bearer token SIMPATI via /api/v1/request-token dan cache sebelum kedaluwarsa.
     */
    protected function getBearerToken(array $config): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $email = (string) config('services.simpati.email', '');
        $password = (string) config('services.simpati.password', '');
        $fallbackToken = (string) config('services.simpati.token', '');

        if ($baseUrl === '' || $email === '' || $password === '') {
            if ($fallbackToken !== '') {
                return $fallbackToken;
            }
            Log::error('simpati: Konfigurasi kredensial belum lengkap');
            throw new \RuntimeException('Konfigurasi SIMPATI belum lengkap.');
        }

        try {
            $response = Http::acceptJson()
                ->withoutVerifying()
                ->connectTimeout(10)
                ->timeout(15)
                ->asMultipart()
                ->post($baseUrl . '/api/v1/request-token', [
                    ['name' => 'email', 'contents' => $email],
                    ['name' => 'password', 'contents' => $password],
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $token = $json['data']['access_token']
                    ?? $json['data']['token']
                    ?? $json['access_token']
                    ?? $json['token']
                    ?? null;

                if (is_string($token) && $token !== '') {
                    $ttlMinutes = 50;
                    $expiredAt = $json['data']['expired_at'] ?? null;
                    if (is_string($expiredAt) && $expiredAt !== '') {
                        try {
                            $diff = (int) now()->diffInMinutes(Carbon::parse($expiredAt), false) - 5;
                            $ttlMinutes = max(5, min(55, $diff));
                        } catch (\Throwable) {
                            $ttlMinutes = 50;
                        }
                    }

                    Cache::put(self::TOKEN_CACHE_KEY, $token, now()->addMinutes($ttlMinutes));
                    return $token;
                }
            } else {
                Log::warning('simpati: Gagal memperoleh token', [
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('simpati: Error saat request token', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($fallbackToken !== '') {
            return $fallbackToken;
        }

        throw new \RuntimeException('Autentikasi ke SIMPATI gagal.');
    }

    /**
     * Retry sekali dengan token baru bila API mengembalikan 401.
     */
    protected function request(string $method, string $endpoint, array $payload = []): ApiResponse
    {
        $response = parent::request($method, $endpoint, $payload);

        if ($response->status === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            return parent::request($method, $endpoint, $payload);
        }

        return $response;
    }

    public function clearCache(): void
    {
        $next = ((int) Cache::get(self::CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $next);
    }

    private function cacheKey(string $endpoint, array $params = []): string
    {
        ksort($params);
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        return 'simpati.v' . $version . '.' . md5($endpoint . '|' . json_encode($params));
    }

    private function cleanParams(array $params): array
    {
        return array_filter($params, static fn ($v) => $v !== null && $v !== '');
    }

    protected function cachedGet(string $endpoint, array $params = [], int $ttlMinutes = 10, bool $fresh = false): ApiResponse
    {
        $clean = $this->cleanParams($params);
        $key = $this->cacheKey($endpoint, $clean);

        if (!$fresh && Cache::has($key)) {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return new ApiResponse(success: true, status: 200, message: '', data: $cached);
            }
        }

        $response = $this->get($endpoint, $clean);
        if ($response->success && is_array($response->data)) {
            Cache::put($key, $response->data, now()->addMinutes($ttlMinutes));
        }

        return $response;
    }

    public function jalur(array $params = [], bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/jalur', $params, 10, $fresh);
    }

    /**
     * Detail jalur + kuota_ringkasan. Wajib memakai jalur_id (UUID) karena endpoint SIMPATI
     * mencocokkan kolom UUID jalur_id di PostgreSQL.
     */
    public function jalurDetail(string $jalurId, bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/jalur/' . rawurlencode($jalurId), [], 5, $fresh);
    }

    public function jadwal(array $params = [], bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/jadwal', $params, 5, $fresh);
    }

    public function kuotaRingkasan(array $params = [], bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/kuota/ringkasan', $params, 5, $fresh);
    }

    public function statistik(?int $tahun = null, bool $fresh = false): ApiResponse
    {
        $params = $tahun !== null ? ['tahun' => $tahun] : [];
        return $this->cachedGet('/api/v1/public/statistik', $params, 15, $fresh);
    }

    public function minimalSkor(array $params = [], bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/minimal-skor', $params, 30, $fresh);
    }

    public function informasi(bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/informasi', [], 30, $fresh);
    }

    public function faq(array $params = [], bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/faq', $params, 30, $fresh);
    }

    public function bank(bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/public/bank', [], 60, $fresh);
    }

    /**
     * Muat seluruh data awal halaman SIMPATI secara paralel agar cold load cepat.
     *
     * @return array{
     *   jalur: array<int, array<string, mixed>>,
     *   kuota_ringkasan: array<int, array<string, mixed>>,
     *   jadwal: array<int, array<string, mixed>>,
     *   statistik: array<string, mixed>|null,
     *   minimal_skor: array<int, array<string, mixed>>,
     *   informasi: array<int, array<string, mixed>>,
     *   faq: array<int, array<string, mixed>>,
     *   bank: array<int, array<string, mixed>>,
     *   errors: array<string, string>,
     *   fetched_at: string
     * }
     */
    public function fetchOverview(int $tahun, bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache();
        }

        $specs = [
            'jalur' => ['/api/v1/public/jalur', ['limit' => 50], 10],
            'kuota_ringkasan' => ['/api/v1/public/kuota/ringkasan', [], 5],
            'jadwal' => ['/api/v1/public/jadwal', ['limit' => 100], 5],
            'statistik' => ['/api/v1/public/statistik', ['tahun' => $tahun], 15],
            'minimal_skor' => ['/api/v1/public/minimal-skor', [], 30],
            'informasi' => ['/api/v1/public/informasi', [], 30],
            'faq' => ['/api/v1/public/faq', [], 30],
            'bank' => ['/api/v1/public/bank', [], 60],
        ];

        $results = [];
        $missing = [];

        foreach ($specs as $name => [$endpoint, $params, $ttl]) {
            $key = $this->cacheKey($endpoint, $params);
            if (!$fresh && Cache::has($key)) {
                $results[$name] = Cache::get($key);
            } else {
                $missing[$name] = [$endpoint, $params, $ttl, $key];
            }
        }

        $errors = [];

        if ($missing !== []) {
            $config = $this->config();
            $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');

            if ($baseUrl === '') {
                foreach (array_keys($missing) as $name) {
                    $errors[$name] = 'Konfigurasi SIMPATI belum diatur.';
                }
            } else {
                try {
                    $token = $this->getBearerToken($config);
                    $responses = Http::pool(function (Pool $pool) use ($missing, $baseUrl, $token) {
                        $requests = [];
                        foreach ($missing as $name => [$endpoint, $params]) {
                            $requests[$name] = $pool->as($name)
                                ->acceptJson()
                                ->withoutVerifying()
                                ->withToken($token)
                                ->connectTimeout(10)
                                ->timeout(20)
                                ->get($baseUrl . $endpoint, $params);
                        }
                        return $requests;
                    });

                    foreach ($missing as $name => [$endpoint, $params, $ttl, $cacheKey]) {
                        $resp = $responses[$name] ?? null;
                        if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful()) {
                            $json = $resp->json();
                            if (is_array($json) && ($json['status'] ?? true) !== false) {
                                $payload = is_array($json['data'] ?? null) ? $json['data'] : [];
                                Cache::put($cacheKey, $payload, now()->addMinutes($ttl));
                                $results[$name] = $payload;
                                continue;
                            }
                        }

                        // Fallback single request (menangani 401 refresh token otomatis)
                        $retry = $this->cachedGet($endpoint, $params, $ttl, true);
                        if ($retry->success && is_array($retry->data)) {
                            $results[$name] = $retry->data;
                        } else {
                            $errors[$name] = $retry->message ?: 'Gagal mengambil data dari SIMPATI.';
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('simpati: Gagal memuat overview', ['error' => $e->getMessage()]);
                    foreach (array_keys($missing) as $name) {
                        $errors[$name] = 'Tidak dapat terhubung ke server SIMPATI.';
                    }
                }
            }
        }

        return [
            'jalur' => is_array($results['jalur'] ?? null) ? $results['jalur'] : [],
            'kuota_ringkasan' => is_array($results['kuota_ringkasan'] ?? null) ? $results['kuota_ringkasan'] : [],
            'jadwal' => is_array($results['jadwal'] ?? null) ? $results['jadwal'] : [],
            'statistik' => is_array($results['statistik'] ?? null) && $results['statistik'] !== [] ? $results['statistik'] : null,
            'minimal_skor' => is_array($results['minimal_skor'] ?? null) ? $results['minimal_skor'] : [],
            'informasi' => is_array($results['informasi'] ?? null) ? $results['informasi'] : [],
            'faq' => is_array($results['faq'] ?? null) ? $results['faq'] : [],
            'bank' => is_array($results['bank'] ?? null) ? $results['bank'] : [],
            'errors' => $errors,
            'fetched_at' => now()->toIso8601String(),
        ];
    }
}
