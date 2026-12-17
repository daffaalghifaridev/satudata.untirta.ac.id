<?php

namespace App\Services\Integrations;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PmbCrawlerService
{
    public const START_YEAR = 2020;
    public const KNOWN_YEARS = [2020, 2021, 2022, 2023, 2024, 2025, 2026];
    public const AVAILABLE_YEARS = self::KNOWN_YEARS;
    private const BASE_URL = 'https://tirtareg.github.io';
    private const CACHE_VERSION_KEY = 'pmb_crawler_cache_version';
    private const YEARS_CACHE_KEY = 'pmb_crawler_available_years';

    public function sourceUrl(int $year): string
    {
        $short = substr((string) $year, -2);
        return self::BASE_URL . "/{$short}pmb/";
    }

    /**
     * Deteksi otomatis daftar tahun PMB yang tersedia di tirtareg.github.io (2020 s.d. tahun berjalan + 1).
     *
     * @return array<int, int>
     */
    public function availableYears(bool $fresh = false): array
    {
        if (!$fresh && Cache::has(self::YEARS_CACHE_KEY)) {
            $cached = Cache::get(self::YEARS_CACHE_KEY);
            if (is_array($cached) && $cached !== []) {
                return $cached;
            }
        }

        $years = self::KNOWN_YEARS;
        $maxKnown = max($years);
        $probeUntil = max($maxKnown, (int) now()->year + 1);

        $candidates = [];
        for ($y = $maxKnown + 1; $y <= $probeUntil; $y++) {
            $candidates[] = $y;
        }

        if ($candidates !== []) {
            try {
                $responses = Http::pool(function (Pool $pool) use ($candidates) {
                    $reqs = [];
                    foreach ($candidates as $year) {
                        $reqs[(string) $year] = $pool->as((string) $year)
                            ->withoutVerifying()
                            ->connectTimeout(5)
                            ->timeout(8)
                            ->head($this->sourceUrl($year));
                    }
                    return $reqs;
                });

                foreach ($candidates as $year) {
                    $resp = $responses[(string) $year] ?? null;
                    if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful()) {
                        $years[] = $year;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('pmb: Gagal mendeteksi tahun PMB baru', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $years = array_values(array_unique($years));
        sort($years);

        // Cache daftar tahun selama 24 jam (diperbarui juga saat refresh manual).
        Cache::put(self::YEARS_CACHE_KEY, $years, now()->addHours(24));

        return $years;
    }

    public function clearCache(?int $year = null): void
    {
        Cache::forget(self::YEARS_CACHE_KEY);

        if ($year !== null) {
            Cache::forget($this->cacheKey($year));
            return;
        }

        $next = ((int) Cache::get(self::CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $next);
    }

    private function cacheKey(int $year): string
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        return "pmb.crawler.v{$version}.{$year}";
    }

    private function ttlMinutes(int $year, ?int $latestYear = null): int
    {
        $latest = $latestYear ?? max($this->availableYears());
        // Tahun historis bersifat statis (cache 7 hari); tahun terbaru di-cache 30 menit.
        return $year < $latest ? 10080 : 30;
    }

    /**
     * Ambil data PMB untuk satu tahun (dari cache bila tersedia).
     *
     * @return array<string, mixed>
     */
    public function fetchYear(int $year, bool $fresh = false): array
    {
        $key = $this->cacheKey($year);

        if (!$fresh && Cache::has($key)) {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $url = $this->sourceUrl($year);

        try {
            $response = Http::withoutVerifying()
                ->connectTimeout(10)
                ->timeout(20)
                ->get($url);

            if (!$response->successful()) {
                Log::warning("pmb: Gagal mengunduh halaman {$year}", [
                    'url' => $url,
                    'status' => $response->status(),
                ]);
                return $this->emptyYearResult($year, "Gagal mengambil data PMB {$year} (HTTP {$response->status()}).");
            }

            $parsed = $this->parseHtml($year, $response->body());
            Cache::put($key, $parsed, now()->addMinutes($this->ttlMinutes($year)));

            return $parsed;
        } catch (\Throwable $e) {
            Log::warning("pmb: Error crawl {$year}", [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            return $this->emptyYearResult($year, "Koneksi ke sumber PMB {$year} gagal.");
        }
    }

    /**
     * Ambil ringkasan lintas tahun (2020-2026) secara paralel untuk tahun yang belum di-cache.
     *
     * @return array{
     *     trend: array<int, array<string, mixed>>,
     *     selected: array<string, mixed>,
     *     errors: array<int, string>
     * }
     */
    public function fetchDashboardData(int $selectedYear, bool $fresh = false): array
    {
        if ($fresh) {
            $this->clearCache($selectedYear);
        }

        $availableYears = $this->availableYears($fresh);
        $latestYear = max($availableYears);

        $results = [];
        $missingYears = [];

        foreach ($availableYears as $year) {
            $key = $this->cacheKey($year);
            if (Cache::has($key)) {
                $cached = Cache::get($key);
                if (is_array($cached)) {
                    $results[$year] = $cached;
                    continue;
                }
            }
            $missingYears[] = $year;
        }

        if ($missingYears !== []) {
            $responses = Http::pool(function (Pool $pool) use ($missingYears) {
                $reqs = [];
                foreach ($missingYears as $year) {
                    $reqs[(string) $year] = $pool->as((string) $year)
                        ->withoutVerifying()
                        ->connectTimeout(10)
                        ->timeout(25)
                        ->get($this->sourceUrl($year));
                }
                return $reqs;
            });

            foreach ($missingYears as $year) {
                $resp = $responses[(string) $year] ?? null;
                if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful()) {
                    $parsed = $this->parseHtml($year, $resp->body());
                    Cache::put($this->cacheKey($year), $parsed, now()->addMinutes($this->ttlMinutes($year, $latestYear)));
                    $results[$year] = $parsed;
                } else {
                    $status = $resp instanceof \Illuminate\Http\Client\Response ? $resp->status() : 0;
                    $msg = $status > 0
                        ? "Gagal mengambil data PMB {$year} (HTTP {$status})."
                        : "Koneksi ke sumber PMB {$year} gagal.";
                    $results[$year] = $this->emptyYearResult($year, $msg);
                }
            }
        }

        ksort($results);

        $trend = [];
        $errors = [];

        foreach ($availableYears as $year) {
            $data = $results[$year] ?? $this->emptyYearResult($year, "Data PMB {$year} tidak tersedia.");
            if (!empty($data['error'])) {
                $errors[$year] = (string) $data['error'];
            }
            $trend[] = [
                'year' => $year,
                'peminat' => $data['summary']['peminat'] ?? null,
                'lulus' => $data['summary']['lulus'] ?? null,
                'registrasi_ya' => $data['summary']['registrasi_ya'] ?? null,
                'diterima' => $data['summary']['diterima'] ?? null,
                'laki_laki' => $data['summary']['laki_laki'] ?? null,
                'perempuan' => $data['summary']['perempuan'] ?? null,
            ];
        }

        $selected = $results[$selectedYear] ?? $this->emptyYearResult($selectedYear, "Data PMB {$selectedYear} tidak tersedia.");

        return [
            'trend' => $trend,
            'selected' => $selected,
            'errors' => $errors,
        ];
    }

    private function emptyYearResult(int $year, string $error): array
    {
        return [
            'year' => $year,
            'source_url' => $this->sourceUrl($year),
            'fetched_at' => now()->toIso8601String(),
            'error' => $error,
            'summary' => [
                'peminat' => null,
                'lulus' => null,
                'registrasi_ya' => null,
                'registrasi_tidak' => null,
                'diterima' => null,
                'laki_laki' => null,
                'perempuan' => null,
            ],
            'gender_fakultas' => [],
            'registrasi_fakultas' => [],
            'registrasi_jenjang' => [],
            'registrasi_jalur' => [],
            'registrasi_prodi' => [],
            'jalur_fakultas' => ['columns' => [], 'rows' => [], 'totals' => []],
        ];
    }

    private function parseHtml(int $year, string $html): array
    {
        $result = $this->emptyYearResult($year, '');
        $result['error'] = null;

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        foreach ($xpath->query('//table') as $table) {
            if (!$table instanceof DOMElement) {
                continue;
            }

            $theadRows = $xpath->query('.//thead/tr', $table);
            if ($theadRows->length === 0) {
                continue;
            }

            $topHeaders = [];
            if ($theadRows->length > 1) {
                foreach ($xpath->query('./th|./td', $theadRows->item(0)) as $cell) {
                    $topHeaders[] = strtolower($this->cleanText($cell->textContent));
                }
            }

            $headers = [];
            $lastHead = $theadRows->item($theadRows->length - 1);
            foreach ($xpath->query('./th|./td', $lastHead) as $cell) {
                $headers[] = $this->cleanText($cell->textContent);
            }

            if ($headers === []) {
                continue;
            }

            $hLower = array_map(static fn ($h) => strtolower($h), $headers);
            $firstCol = $hLower[0] ?? '';
            $hasPeminat = in_array('peminat', $hLower, true) && in_array('lulus', $hLower, true);
            $hasGender = in_array('laki-laki', $hLower, true) && in_array('perempuan', $hLower, true);
            $hasJalurGroup = in_array('jalur masuk', $topHeaders, true);

            if ($firstCol === 'fakultas' && $hasGender && $result['gender_fakultas'] === []) {
                $parsed = $this->parseGenderFakultas($xpath, $table, $hLower);
                $result['gender_fakultas'] = $parsed['rows'];
                if ($parsed['totals'] !== null) {
                    $result['summary']['laki_laki'] = $parsed['totals']['laki_laki'];
                    $result['summary']['perempuan'] = $parsed['totals']['perempuan'];
                    if ($result['summary']['diterima'] === null) {
                        $result['summary']['diterima'] = $parsed['totals']['total'];
                    }
                }
                continue;
            }

            if ($firstCol === 'fakultas' && $hasPeminat && $result['registrasi_fakultas'] === []) {
                $parsed = $this->parseRegistrasiTable($xpath, $table, $hLower, false);
                $result['registrasi_fakultas'] = $parsed['rows'];
                if ($parsed['totals'] !== null) {
                    $result['summary']['peminat'] = $parsed['totals']['peminat'];
                    $result['summary']['lulus'] = $parsed['totals']['lulus'];
                    $result['summary']['registrasi_ya'] = $parsed['totals']['ya'];
                    $result['summary']['registrasi_tidak'] = $parsed['totals']['tidak'];
                    $result['summary']['diterima'] = $parsed['totals']['diterima'];
                }
                continue;
            }

            if ($firstCol === 'jenjang' && $hasPeminat && $result['registrasi_jenjang'] === []) {
                $parsed = $this->parseRegistrasiTable($xpath, $table, $hLower, false);
                $result['registrasi_jenjang'] = $parsed['rows'];
                continue;
            }

            if ($firstCol === 'jalur masuk' && $hasPeminat && $result['registrasi_jalur'] === []) {
                $parsed = $this->parseRegistrasiTable($xpath, $table, $hLower, false);
                $result['registrasi_jalur'] = $parsed['rows'];
                continue;
            }

            if (str_contains($firstCol, 'fakultas/') && $hasPeminat && $result['registrasi_prodi'] === []) {
                $parsed = $this->parseRegistrasiTable($xpath, $table, $hLower, true);
                $result['registrasi_prodi'] = $parsed['rows'];
                continue;
            }

            if ($firstCol === 'fakultas' && $hasJalurGroup && $result['jalur_fakultas']['columns'] === []) {
                $result['jalur_fakultas'] = $this->parseJalurFakultas($xpath, $table, $headers);
                continue;
            }
        }

        return $result;
    }

    private function parseGenderFakultas(DOMXPath $xpath, DOMElement $table, array $hLower): array
    {
        $idxLaki = array_search('laki-laki', $hLower, true);
        $idxPerempuan = array_search('perempuan', $hLower, true);
        $idxTotal = array_search('jml', $hLower, true);
        if ($idxTotal === false) {
            $idxTotal = array_search('jumlah', $hLower, true);
        }
        if ($idxTotal === false) {
            $idxTotal = count($hLower) - 1;
        }

        $rows = [];
        $totals = null;

        foreach ($xpath->query('.//tbody/tr', $table) as $tr) {
            $cells = $this->extractRowCells($xpath, $tr);
            if (count($cells) < 3) {
                continue;
            }

            $name = $this->cleanLabel($cells[0] ?? '');
            $laki = $this->toInt($cells[$idxLaki] ?? null);
            $perempuan = $this->toInt($cells[$idxPerempuan] ?? null);
            $total = $this->toInt($cells[$idxTotal] ?? null);

            if ($this->isTotalLabel($name)) {
                $totals = [
                    'laki_laki' => $laki,
                    'perempuan' => $perempuan,
                    'total' => $total,
                ];
                continue;
            }

            if ($name === '') {
                continue;
            }

            $rows[] = [
                'fakultas' => $name,
                'laki_laki' => $laki,
                'perempuan' => $perempuan,
                'total' => $total,
            ];
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    private function parseRegistrasiTable(DOMXPath $xpath, DOMElement $table, array $hLower, bool $isProdi): array
    {
        $idxJenjang = $isProdi ? array_search('jenjang', $hLower, true) : false;
        $idxPeminat = array_search('peminat', $hLower, true);
        $idxLulus = array_search('lulus', $hLower, true);
        $idxYa = array_search('ya', $hLower, true);
        if ($idxYa === false) {
            $idxYa = array_search('sudah', $hLower, true);
        }
        $idxTidak = array_search('tidak', $hLower, true);
        if ($idxTidak === false) {
            $idxTidak = array_search('belum', $hLower, true);
        }
        $idxYaPct = array_search('ya (%)', $hLower, true);
        if ($idxYaPct === false) {
            $idxYaPct = array_search('sudah (%)', $hLower, true);
        }
        $idxDiterima = array_search('diterima', $hLower, true);
        if ($idxDiterima === false) {
            $idxDiterima = array_search('bayar ukt', $hLower, true);
        }
        if ($idxDiterima === false) {
            $idxDiterima = count($hLower) - 1;
        }

        $rows = [];
        $totals = null;
        $currentGroup = '';

        foreach ($xpath->query('.//tbody/tr', $table) as $tr) {
            $cells = $this->extractRowCells($xpath, $tr);
            if ($cells === []) {
                continue;
            }

            // Pada tabel prodi, baris header grup fakultas hanya memiliki 1 sel (colspan).
            if ($isProdi && count($cells) === 1) {
                $grp = $this->cleanLabel($cells[0]);
                if ($grp !== '' && !$this->isTotalLabel($grp)) {
                    $currentGroup = $grp;
                }
                continue;
            }

            if (count($cells) < 5) {
                continue;
            }

            $rawLabel = $cells[0] ?? '';
            $label = $this->cleanLabel($rawLabel);

            $row = [
                'label' => $label,
                'peminat' => $idxPeminat !== false ? $this->toInt($cells[$idxPeminat] ?? null) : null,
                'lulus' => $idxLulus !== false ? $this->toInt($cells[$idxLulus] ?? null) : null,
                'ya' => $idxYa !== false ? $this->toInt($cells[$idxYa] ?? null) : null,
                'tidak' => $idxTidak !== false ? $this->toInt($cells[$idxTidak] ?? null) : null,
                'ya_pct' => $idxYaPct !== false ? $this->toFloat($cells[$idxYaPct] ?? null) : null,
                'diterima' => $this->toInt($cells[$idxDiterima] ?? null),
            ];

            if ($isProdi) {
                $row['fakultas'] = $currentGroup;
                $row['jenjang'] = $idxJenjang !== false ? strtoupper($this->cleanText($cells[$idxJenjang] ?? '')) : '';
            }

            if ($this->isTotalLabel($label) || ($rawLabel === '' && $row['peminat'] !== null)) {
                $totals = $row;
                continue;
            }

            if ($label === '') {
                continue;
            }

            $rows[] = $row;
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    private function parseJalurFakultas(DOMXPath $xpath, DOMElement $table, array $headers): array
    {
        $columns = array_slice($headers, 1);
        $rows = [];
        $totals = [];

        foreach ($xpath->query('.//tbody/tr', $table) as $tr) {
            $cells = $this->extractRowCells($xpath, $tr);
            if (count($cells) < 2) {
                continue;
            }

            $name = $this->cleanLabel($cells[0] ?? '');
            $values = [];
            foreach ($columns as $i => $colName) {
                $values[$colName] = $this->toInt($cells[$i + 1] ?? null);
            }

            if ($this->isTotalLabel($name)) {
                $totals = $values;
                continue;
            }

            if ($name === '') {
                continue;
            }

            $rows[] = [
                'fakultas' => $name,
                'values' => $values,
            ];
        }

        return [
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    private function extractRowCells(DOMXPath $xpath, DOMElement $tr): array
    {
        $cells = [];
        foreach ($xpath->query('./td|./th', $tr) as $cell) {
            $cells[] = $this->cleanText($cell->textContent);
        }
        return $cells;
    }

    private function cleanText(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)) ?? '');
    }

    private function cleanLabel(string $label): string
    {
        $clean = $this->cleanText($label);
        // Bersihkan prefix angka pengurut seperti "1_HUKUM" -> "HUKUM"
        $clean = preg_replace('/^\d+_/', '', $clean) ?? $clean;
        return trim($clean);
    }

    private function isTotalLabel(string $label): bool
    {
        $lower = strtolower(trim($label));
        return in_array($lower, ['total', 'jml', 'jumlah'], true);
    }

    private function toInt(?string $val): ?int
    {
        if ($val === null) {
            return null;
        }
        $clean = preg_replace('/[^\d\-]/', '', $val);
        if ($clean === '' || $clean === '-' || $clean === null) {
            return null;
        }
        return (int) $clean;
    }

    private function toFloat(?string $val): ?float
    {
        if ($val === null) {
            return null;
        }
        $clean = str_replace(',', '.', preg_replace('/[^\d.,\-]/', '', $val) ?? '');
        if ($clean === '' || !is_numeric($clean)) {
            return null;
        }
        return (float) $clean;
    }
}
