<?php

namespace App\Services\Integrations;

use App\Services\DTO\ApiResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KkmService extends AbstractApiClient
{
    public const TOKEN_CACHE_KEY = 'kkm_api_bearer_token';
    private const CACHE_VERSION_KEY = 'kkm_api_cache_version';

    protected function serviceName(): string
    {
        return 'kkm';
    }

    protected function config(): array
    {
        return [
            'base_url' => config('services.kkm.base_url'),
            'auth_type' => 'bearer_login',
            'connect_timeout' => 10,
            'timeout' => 25,
        ];
    }

    /**
     * Ambil bearer token KKM (Sanctum) via /api/v1/auth/login dan simpan di cache.
     */
    protected function getBearerToken(array $config): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $email = (string) config('services.kkm.email', '');
        $password = (string) config('services.kkm.password', '');
        $deviceName = (string) (config('services.kkm.device_name') ?: config('app.name') ?: 'satudata');
        $fallbackToken = (string) config('services.kkm.token', '');

        if ($baseUrl === '' || $email === '' || $password === '') {
            if ($fallbackToken !== '') {
                return $fallbackToken;
            }
            Log::error('kkm: Konfigurasi kredensial belum lengkap');
            throw new \RuntimeException('Konfigurasi KKM belum lengkap.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withoutVerifying()
                ->connectTimeout(10)
                ->timeout(15)
                ->post($baseUrl . '/api/v1/auth/login', [
                    'email' => $email,
                    'password' => $password,
                    'device_name' => $deviceName,
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $token = $json['data']['token']
                    ?? $json['token']
                    ?? null;

                if (is_string($token) && $token !== '') {
                    Cache::put(self::TOKEN_CACHE_KEY, $token, now()->addMinutes(55));
                    return $token;
                }
            } else {
                Log::warning('kkm: Gagal memperoleh token', [
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('kkm: Error saat request token', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($fallbackToken !== '') {
            return $fallbackToken;
        }

        throw new \RuntimeException('Autentikasi ke KKM gagal.');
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
        return 'kkm.v' . $version . '.' . md5($endpoint . '|' . json_encode($params));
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

    public function filterPeriode(bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/home/filter-periode', [], 30, $fresh);
    }

    public function home(?string $filterPeriode = null, bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/home', [
            'filter_periode' => $filterPeriode,
        ], 10, $fresh);
    }

    public function detailJenisKkm(string $jenisKkmId, ?string $filterPeriode = null, bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/home/detail/' . urlencode($jenisKkmId), [
            'filter_periode' => $filterPeriode,
        ], 10, $fresh);
    }

    private function resolveDefaultPeriode(array $filters): ?string
    {
        foreach ($filters as $item) {
            if (
                strtolower((string) ($item['periode_status'] ?? '')) === 'aktif'
                && is_string($item['periode_id'] ?? null)
                && $item['periode_id'] !== ''
            ) {
                return $item['periode_id'];
            }
        }

        $first = $filters[0]['periode_id'] ?? null;
        return (is_string($first) && $first !== '') ? $first : null;
    }

    /**
     * Ambil daftar periode dan ringkasan statistik KKM untuk halaman utama.
     *
     * @return array{
     *     filters: array<int, array<string, mixed>>,
     *     selected_filter_periode: ?string,
     *     statistics: ?array<string, mixed>,
     *     mahasiswa_per_fakultas: array<int, array<string, mixed>>,
     *     jenis_kkm: array<int, array<string, mixed>>,
     *     errors: array<string, string>,
     *     fetched_at: string
     * }
     */
    public function fetchOverview(?string $filterPeriode = null, bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache();
        }

        $errors = [];

        $filterResp = $this->filterPeriode($fresh);
        $filters = [];
        if ($filterResp->success && is_array($filterResp->data)) {
            $filters = $filterResp->data;
        } else {
            $errors['filter_periode'] = $filterResp->message ?: 'Gagal memuat daftar periode KKM.';
        }

        $effectiveFilter = $filterPeriode ?? $this->resolveDefaultPeriode($filters);

        $homeResp = $this->home($effectiveFilter, $fresh);
        $homeData = ($homeResp->success && is_array($homeResp->data)) ? $homeResp->data : null;

        if (!$homeResp->success || $homeData === null) {
            $errors['home'] = $homeResp->message ?: 'Gagal memuat statistik KKM.';
        }

        return [
            'filters' => $filters,
            'selected_filter_periode' => is_string($homeData['selected_filter_periode'] ?? null)
                ? $homeData['selected_filter_periode']
                : $effectiveFilter,
            'statistics' => is_array($homeData['statistics'] ?? null) ? $homeData['statistics'] : null,
            'mahasiswa_per_fakultas' => is_array($homeData['mahasiswa_per_fakultas'] ?? null)
                ? $homeData['mahasiswa_per_fakultas']
                : [],
            'jenis_kkm' => is_array($homeData['jenis_kkm'] ?? null) ? $homeData['jenis_kkm'] : [],
            'errors' => $errors,
            'fetched_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Ambil daftar periode dan detail satu jenis KKM beserta kelompok & anggotanya.
     *
     * @return array{
     *     filters: array<int, array<string, mixed>>,
     *     selected_filter_periode: ?string,
     *     jenis_kkm: ?array<string, mixed>,
     *     kelompok: array<int, array<string, mixed>>,
     *     errors: array<string, string>,
     *     fetched_at: string
     * }
     */
    public function fetchJenisDetail(string $jenisKkmId, ?string $filterPeriode = null, bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache();
        }

        $errors = [];

        $filterResp = $this->filterPeriode($fresh);
        $filters = [];
        if ($filterResp->success && is_array($filterResp->data)) {
            $filters = $filterResp->data;
        } else {
            $errors['filter_periode'] = $filterResp->message ?: 'Gagal memuat daftar periode KKM.';
        }

        $effectiveFilter = $filterPeriode ?? $this->resolveDefaultPeriode($filters);

        $detailResp = $this->detailJenisKkm($jenisKkmId, $effectiveFilter, $fresh);
        $detailData = ($detailResp->success && is_array($detailResp->data)) ? $detailResp->data : null;

        if (!$detailResp->success || $detailData === null) {
            $errors['detail'] = $detailResp->message ?: 'Gagal memuat detail jenis KKM.';
        }

        return [
            'filters' => $filters,
            'selected_filter_periode' => is_string($detailData['selected_filter_periode'] ?? null)
                ? $detailData['selected_filter_periode']
                : $effectiveFilter,
            'jenis_kkm' => is_array($detailData['jenis_kkm'] ?? null) ? $detailData['jenis_kkm'] : null,
            'kelompok' => is_array($detailData['kelompok'] ?? null) ? $detailData['kelompok'] : [],
            'errors' => $errors,
            'fetched_at' => now()->toIso8601String(),
        ];
    }
}
