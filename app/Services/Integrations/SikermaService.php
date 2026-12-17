<?php

namespace App\Services\Integrations;

use App\Services\DTO\ApiResponse;
use Illuminate\Support\Facades\Cache;

class SikermaService extends AbstractApiClient
{
    private const CACHE_VERSION_KEY = 'sikerma_api_cache_version';

    protected function serviceName(): string
    {
        return 'sikerma';
    }

    protected function config(): array
    {
        $token = (string) config('services.sikerma.token', '');

        return [
            'base_url' => config('services.sikerma.base_url'),
            'auth_type' => $token !== '' ? 'token' : null,
            'token' => $token,
            'connect_timeout' => 10,
            'timeout' => 20,
        ];
    }

    public function clearCache(): void
    {
        $next = ((int) Cache::get(self::CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $next);
    }

    private function cacheKey(string $endpoint): string
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        return 'sikerma.v' . $version . '.' . md5($endpoint);
    }

    public function statistikKerjasama(bool $fresh = false): ApiResponse
    {
        $endpoint = '/api/v1/public/statistik-kerjasama';
        $key = $this->cacheKey($endpoint);

        if (!$fresh && Cache::has($key)) {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return new ApiResponse(success: true, status: 200, message: '', data: $cached, rawBody: $cached);
            }
        }

        $response = $this->get($endpoint);
        $payload = (is_array($response->data) && $response->data !== [])
            ? $response->data
            : (is_array($response->rawBody) ? $response->rawBody : null);

        if ($response->success && is_array($payload)) {
            Cache::put($key, $payload, now()->addMinutes(15));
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

    /**
     * Ambil ringkasan statistik kerjasama dari SIKERMA.
     *
     * @return array{
     *     statistik: ?array<string, mixed>,
     *     error: ?string,
     *     fetched_at: string
     * }
     */
    public function fetchStatistik(bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache();
        }

        $resp = $this->statistikKerjasama($fresh);
        $data = ($resp->success && is_array($resp->data) && $resp->data !== []) ? $resp->data : null;

        return [
            'statistik' => $data,
            'error' => $data === null ? ($resp->message ?: 'Gagal memuat statistik kerjasama dari SIKERMA.') : null,
            'fetched_at' => now()->toIso8601String(),
        ];
    }
}
