<?php

namespace App\Ai\Tools;

use App\Ai\Support\FuzzyMatcher;
use App\Services\Integrations\PmbCrawlerService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetPmbStats implements Tool
{
    public function description(): Stringable|string
    {
        return 'Mendapatkan statistik Penerimaan Mahasiswa Baru (PMB) UNTIRTA tahun 2020 sampai 2026: tren lintas tahun, jumlah peminat, lulus seleksi, registrasi berkas, mahasiswa diterima, sebaran gender per fakultas, jenjang, jalur masuk, dan rincian program studi.';
    }

    public function handle(Request $request): Stringable|string
    {
        $args = $request->all();
        $pmb = app(PmbCrawlerService::class);
        $years = $pmb->availableYears(false);
        $requestedYear = isset($args['tahun']) && is_numeric($args['tahun']) ? (int) $args['tahun'] : max($years);
        $selectedYear = in_array($requestedYear, $years, true) ? $requestedYear : max($years);
        $fakultasQuery = strtolower(trim((string) ($args['fakultas'] ?? '')));
        $prodiQuery = strtolower(trim((string) ($args['prodi'] ?? '')));

        $dash = $pmb->fetchDashboardData($selectedYear, false);
        $selected = $dash['selected'];

        $prodiMatches = [];
        if ($fakultasQuery !== '' || $prodiQuery !== '') {
            $prodiMatches = $selected['registrasi_prodi'] ?? [];
            if ($fakultasQuery !== '') {
                $prodiMatches = FuzzyMatcher::filter($prodiMatches, $fakultasQuery, static fn ($p) => (string) ($p['fakultas'] ?? ''));
            }
            if ($prodiQuery !== '') {
                $prodiMatches = FuzzyMatcher::filter($prodiMatches, $prodiQuery, static fn ($p) => (string) ($p['label'] ?? ''));
            }
        }

        $formatRegRow = static fn (array $r): array => array_filter([
            'nama' => $r['label'] ?? null,
            'fakultas' => $r['fakultas'] ?? null,
            'jenjang' => $r['jenjang'] ?? null,
            'peminat' => $r['peminat'] ?? null,
            'lulus_seleksi' => $r['lulus'] ?? null,
            'sudah_registrasi_ulang' => $r['ya'] ?? null,
            'belum_registrasi_ulang' => $r['tidak'] ?? null,
            'persen_registrasi_ulang' => $r['ya_pct'] ?? null,
            'diterima' => $r['diterima'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '');

        $summary = $selected['summary'] ?? null;
        $formattedSummary = is_array($summary) ? [
            'peminat' => $summary['peminat'] ?? null,
            'lulus_seleksi' => $summary['lulus'] ?? null,
            'sudah_registrasi_ulang' => $summary['registrasi_ya'] ?? null,
            'belum_registrasi_ulang' => $summary['registrasi_tidak'] ?? null,
            'diterima' => $summary['diterima'] ?? null,
            'laki_laki' => $summary['laki_laki'] ?? null,
            'perempuan' => $summary['perempuan'] ?? null,
        ] : null;

        return json_encode([
            'source' => 'Registrasi UNTIRTA (tirtareg.github.io/20pmb-26pmb)',
            'tahun_dipilih' => $selectedYear,
            'tren_2020_2026' => $dash['trend'],
            'ringkasan_tahun_dipilih' => $formattedSummary,
            'registrasi_per_fakultas' => array_map($formatRegRow, $selected['registrasi_fakultas'] ?? []),
            'gender_per_fakultas' => $selected['gender_fakultas'] ?? [],
            'registrasi_per_jenjang' => array_map($formatRegRow, $selected['registrasi_jenjang'] ?? []),
            'registrasi_per_jalur' => array_map($formatRegRow, $selected['registrasi_jalur'] ?? []),
            'jalur_masuk_total' => $selected['jalur_fakultas']['totals'] ?? [],
            'prodi_terfilter' => array_map($formatRegRow, array_slice($prodiMatches, 0, 20)),
            'total_prodi_terfilter' => count($prodiMatches),
            'errors' => array_keys($dash['errors'] ?? []),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'tahun' => $schema->integer()->description('Tahun PMB antara 2020 sampai 2026 (default 2026).')->nullable(),
            'fakultas' => $schema->string()->description('Kata kunci opsional nama fakultas untuk memfilter daftar program studi (mis. "Teknik", "Hukum").')->nullable(),
            'prodi' => $schema->string()->description('Kata kunci opsional nama program studi (mis. "Informatika", "Kedokteran").')->nullable(),
        ];
    }
}
