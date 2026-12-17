<?php

namespace App\Services\Integrations;

use App\Services\DTO\ApiResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SpmiService extends AbstractApiClient
{
    public const TOKEN_CACHE_KEY = 'spmi_api_bearer_token';
    private const CACHE_VERSION_KEY = 'spmi_api_cache_version';

    protected function serviceName(): string
    {
        return 'spmi';
    }

    protected function config(): array
    {
        return [
            'base_url' => config('services.spmi.base_url'),
            'auth_type' => 'bearer_login',
            'connect_timeout' => 10,
            'timeout' => 20,
        ];
    }

    /**
     * Ambil bearer token SPMI via /api/v1/auth/client-token dan simpan di cache.
     */
    protected function getBearerToken(array $config): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $clientId = (string) config('services.spmi.client_id', '');
        $clientSecret = (string) config('services.spmi.client_secret', '');
        $fallbackToken = (string) config('services.spmi.token', '');

        if ($baseUrl === '' || $clientId === '' || $clientSecret === '') {
            if ($fallbackToken !== '') {
                return $fallbackToken;
            }
            Log::error('spmi: Konfigurasi kredensial belum lengkap');
            throw new \RuntimeException('Konfigurasi SPMI belum lengkap.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withoutVerifying()
                ->connectTimeout(10)
                ->timeout(15)
                ->post($baseUrl . '/api/v1/auth/client-token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $token = $json['data']['token']
                    ?? $json['token']
                    ?? null;

                if (is_string($token) && $token !== '') {
                    $ttlMinutes = 50;
                    $expiresAt = $json['data']['expires_at'] ?? null;
                    if (is_string($expiresAt) && $expiresAt !== '') {
                        try {
                            $diff = (int) now()->diffInMinutes(Carbon::parse($expiresAt), false) - 5;
                            $ttlMinutes = max(5, min(1440, $diff));
                        } catch (\Throwable) {
                            $ttlMinutes = 50;
                        }
                    }

                    Cache::put(self::TOKEN_CACHE_KEY, $token, now()->addMinutes($ttlMinutes));
                    return $token;
                }
            } else {
                Log::warning('spmi: Gagal memperoleh token', [
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('spmi: Error saat request token', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($fallbackToken !== '') {
            return $fallbackToken;
        }

        throw new \RuntimeException('Autentikasi ke SPMI gagal.');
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
        return 'spmi.v' . $version . '.' . md5($endpoint . '|' . json_encode($params));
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
                return new ApiResponse(success: true, status: 200, message: '', data: $cached, rawBody: $cached);
            }
        }

        $response = $this->get($endpoint, $clean);
        $payload = (is_array($response->data) && $response->data !== [])
            ? $response->data
            : (is_array($response->rawBody) ? $response->rawBody : null);

        if ($response->success && is_array($payload)) {
            Cache::put($key, $payload, now()->addMinutes($ttlMinutes));
            return new ApiResponse(
                success: true,
                status: $response->status,
                message: $response->message,
                data: $payload,
                rawBody: $payload,
            );
        }

        return $response;
    }

    public function periods(bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/periods', [], 30, $fresh);
    }

    public function statistikStandar(?string $filterPeriode = null, bool $fresh = false): ApiResponse
    {
        return $this->cachedGet('/api/v1/statistik/standar-spmi', [
            'filter_periode' => $filterPeriode,
        ], 10, $fresh);
    }

    private function resolveDefaultPeriode(array $periods): ?string
    {
        foreach ($periods as $p) {
            if (
                strtolower((string) ($p['periode_status'] ?? '')) === 'aktif'
                && is_string($p['periode_id'] ?? null)
                && $p['periode_id'] !== ''
            ) {
                return $p['periode_id'];
            }
        }

        $last = end($periods);
        return (is_array($last) && is_string($last['periode_id'] ?? null) && $last['periode_id'] !== '')
            ? $last['periode_id']
            : null;
    }

    /**
     * Ambil daftar periode dan rekap statistik standar SPMI per fakultas.
     *
     * @return array{
     *     periods: array<int, array<string, mixed>>,
     *     selected_filter_periode: ?string,
     *     periode_tahun: ?string,
     *     faculties: array<int, array<string, mixed>>,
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

        $periodsResp = $this->periods($fresh);
        $periods = [];
        if ($periodsResp->success && is_array($periodsResp->data)) {
            $periods = $periodsResp->data;
            usort($periods, static fn ($a, $b) => strcmp((string) ($b['periode_tahun'] ?? ''), (string) ($a['periode_tahun'] ?? '')));
        } else {
            $errors['periods'] = $periodsResp->message ?: 'Gagal memuat daftar periode SPMI.';
        }

        $effectivePeriode = $filterPeriode ?? $this->resolveDefaultPeriode($periods);

        $statResp = $this->statistikStandar($effectivePeriode, $fresh);
        $statData = ($statResp->success && is_array($statResp->data)) ? $statResp->data : null;

        if (!$statResp->success || $statData === null) {
            $errors['statistik'] = $statResp->message ?: 'Gagal memuat statistik standar SPMI.';
        }

        return [
            'periods' => $periods,
            'selected_filter_periode' => is_string($statData['periode_id'] ?? null)
                ? $statData['periode_id']
                : $effectivePeriode,
            'periode_tahun' => isset($statData['periode_tahun']) ? (string) $statData['periode_tahun'] : null,
            'faculties' => is_array($statData['faculties'] ?? null) ? $statData['faculties'] : [],
            'errors' => $errors,
            'fetched_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Ambil detail satu fakultas beserta daftar program studi dari rekap standar SPMI.
     *
     * @return array{
     *     periods: array<int, array<string, mixed>>,
     *     selected_filter_periode: ?string,
     *     periode_tahun: ?string,
     *     faculty: ?array<string, mixed>,
     *     majors: array<int, array<string, mixed>>,
     *     errors: array<string, string>,
     *     fetched_at: string
     * }
     */
    public function fetchFacultyDetail(string $fakultasId, ?string $filterPeriode = null, bool $fresh = false): array
    {
        $overview = $this->fetchOverview($filterPeriode, $fresh);
        $faculty = null;

        foreach ($overview['faculties'] as $f) {
            if ((string) ($f['fakultas_id'] ?? '') === $fakultasId) {
                $faculty = $f;
                break;
            }
        }

        $errors = $overview['errors'];
        if ($faculty === null && !isset($errors['statistik'])) {
            $errors['detail'] = 'Fakultas tidak ditemukan pada periode terpilih.';
        }

        return [
            'periods' => $overview['periods'],
            'selected_filter_periode' => $overview['selected_filter_periode'],
            'periode_tahun' => $overview['periode_tahun'],
            'faculty' => $faculty,
            'majors' => is_array($faculty['majors'] ?? null) ? $faculty['majors'] : [],
            'errors' => $errors,
            'fetched_at' => $overview['fetched_at'],
        ];
    }
}
