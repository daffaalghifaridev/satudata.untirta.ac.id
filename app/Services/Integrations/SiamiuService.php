<?php

namespace App\Services\Integrations;

use App\Services\DTO\ApiResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SiamiuService extends AbstractApiClient
{
    public const TOKEN_CACHE_KEY = 'siamiu_api_bearer_token';
    private const CACHE_VERSION_KEY = 'siamiu_api_cache_version';

    protected function serviceName(): string
    {
        return 'siamiu';
    }

    protected function config(): array
    {
        return [
            'base_url' => config('services.siamiu.base_url'),
            'auth_type' => 'bearer_login',
            'connect_timeout' => 10,
            'timeout' => 20,
        ];
    }

    /**
     * Ambil bearer token SIAMIU (Sanctum) via /api/v1/auth/login dan simpan di cache.
     */
    protected function getBearerToken(array $config): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $email = (string) config('services.siamiu.email', '');
        $password = (string) config('services.siamiu.password', '');
        $deviceName = (string) (config('services.siamiu.device_name') ?: config('app.name') ?: 'satudata');
        $fallbackToken = (string) config('services.siamiu.token', '');

        if ($baseUrl === '' || $email === '' || $password === '') {
            if ($fallbackToken !== '') {
                return $fallbackToken;
            }
            Log::error('siamiu: Konfigurasi kredensial belum lengkap');
            throw new \RuntimeException('Konfigurasi SIAMIU belum lengkap.');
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
                Log::warning('siamiu: Gagal memperoleh token', [
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('siamiu: Error saat request token', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($fallbackToken !== '') {
            return $fallbackToken;
        }

        throw new \RuntimeException('Autentikasi ke SIAMIU gagal.');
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
        return 'siamiu.v' . $version . '.' . md5($endpoint . '|' . json_encode($params));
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

    public function filterAudit(bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/home/filter-audit', [], 30, $fresh);
    }

    public function home(?string $filterAudit = null, bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/home', [
            'filter_audit' => $filterAudit,
        ], 10, $fresh);
    }

    public function detailFakultas(string $fakultasId, ?string $filterAudit = null, bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/home/detail/' . urlencode($fakultasId), [
            'filter_audit' => $filterAudit,
        ], 10, $fresh);
    }

    /**
     * Ambil daftar siklus audit dan ringkasan statistik + daftar fakultas untuk halaman utama SIAMIU.
     *
     * @return array{
     *     filters: array<int, array<string, mixed>>,
     *     selected_filter_audit: ?string,
     *     statistics: ?array<string, mixed>,
     *     faculties: array<int, array<string, mixed>>,
     *     errors: array<string, string>,
     *     fetched_at: string
     * }
     */
    public function fetchOverview(?string $filterAudit = null, bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache();
        }

        $errors = [];

        $filterResp = $this->filterAudit($fresh);
        $filters = [];
        if ($filterResp->success && is_array($filterResp->data)) {
            $filters = $filterResp->data;
        } else {
            $errors['filter_audit'] = $filterResp->message ?: 'Gagal memuat daftar siklus audit.';
        }

        $effectiveFilter = $filterAudit;
        if ($effectiveFilter === null && isset($filters[0]['audit_id']) && is_string($filters[0]['audit_id'])) {
            $effectiveFilter = $filters[0]['audit_id'];
        }

        $homeResp = $this->home($effectiveFilter, $fresh);
        $homeData = ($homeResp->success && is_array($homeResp->data)) ? $homeResp->data : null;

        if (!$homeResp->success || $homeData === null) {
            $errors['home'] = $homeResp->message ?: 'Gagal memuat statistik audit mutu internal.';
        }

        return [
            'filters' => $filters,
            'selected_filter_audit' => is_string($homeData['selected_filter_audit'] ?? null)
                ? $homeData['selected_filter_audit']
                : $effectiveFilter,
            'statistics' => is_array($homeData['statistics'] ?? null) ? $homeData['statistics'] : null,
            'faculties' => is_array($homeData['faculties'] ?? null) ? $homeData['faculties'] : [],
            'errors' => $errors,
            'fetched_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Ambil daftar siklus audit dan detail fakultas (statistik temuan & daftar prodi) untuk halaman detail.
     *
     * @return array{
     *     filters: array<int, array<string, mixed>>,
     *     selected_filter_audit: ?string,
     *     faculty: ?array<string, mixed>,
     *     statistics: ?array<string, mixed>,
     *     majors: array<int, array<string, mixed>>,
     *     errors: array<string, string>,
     *     fetched_at: string
     * }
     */
    public function fetchFacultyDetail(string $fakultasId, ?string $filterAudit = null, bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache();
        }

        $errors = [];

        $filterResp = $this->filterAudit($fresh);
        $filters = [];
        if ($filterResp->success && is_array($filterResp->data)) {
            $filters = $filterResp->data;
        } else {
            $errors['filter_audit'] = $filterResp->message ?: 'Gagal memuat daftar siklus audit.';
        }

        $effectiveFilter = $filterAudit;
        if ($effectiveFilter === null && isset($filters[0]['audit_id']) && is_string($filters[0]['audit_id'])) {
            $effectiveFilter = $filters[0]['audit_id'];
        }

        $detailResp = $this->detailFakultas($fakultasId, $effectiveFilter, $fresh);
        $detailData = ($detailResp->success && is_array($detailResp->data)) ? $detailResp->data : null;

        if (!$detailResp->success || $detailData === null) {
            $errors['detail'] = $detailResp->message ?: 'Gagal memuat detail fakultas.';
        }

        return [
            'filters' => $filters,
            'selected_filter_audit' => is_string($detailData['selected_filter_audit'] ?? null)
                ? $detailData['selected_filter_audit']
                : $effectiveFilter,
            'faculty' => is_array($detailData['faculty'] ?? null) ? $detailData['faculty'] : null,
            'statistics' => is_array($detailData['statistics'] ?? null) ? $detailData['statistics'] : null,
            'majors' => is_array($detailData['majors'] ?? null) ? $detailData['majors'] : [],
            'errors' => $errors,
            'fetched_at' => now()->toIso8601String(),
        ];
    }
}
