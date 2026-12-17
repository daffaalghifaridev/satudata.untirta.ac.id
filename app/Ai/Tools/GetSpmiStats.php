<?php

namespace App\Ai\Tools;

use App\Ai\Support\FuzzyMatcher;
use App\Services\Integrations\SpmiService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetSpmiStats implements Tool
{
    public function description(): Stringable|string
    {
        return 'Mendapatkan data Sistem Penjaminan Mutu Internal (SPMI) UNTIRTA: daftar periode, rekap capaian standar (Melampaui Standar, Sesuai Standar, Total Poin, Persentase) per fakultas dan rincian per program studi.';
    }

    public function handle(Request $request): Stringable|string
    {
        $args = $request->all();
        $tahunQuery = trim((string) ($args['tahun'] ?? ''));
        $fakultasQuery = trim((string) ($args['fakultas'] ?? ''));
        $prodiQuery = trim((string) ($args['prodi'] ?? ''));

        $spmi = app(SpmiService::class);
        $periodsResp = $spmi->periods(false);
        $periods = ($periodsResp->success && is_array($periodsResp->data)) ? $periodsResp->data : [];

        $selectedPeriodeId = null;
        if ($tahunQuery !== '') {
            $matched = FuzzyMatcher::filter($periods, $tahunQuery, static fn ($p) =>
                (string) ($p['periode_tahun'] ?? '') . ' ' . (string) ($p['periode_id'] ?? '')
            );
            if (!empty($matched[0]['periode_id'])) {
                $selectedPeriodeId = (string) $matched[0]['periode_id'];
            }
        }

        $overview = $spmi->fetchOverview($selectedPeriodeId, false);
        $faculties = $overview['faculties'];

        $facultySummary = array_map(static fn ($f) => [
            'fakultas' => $f['fakultas_nama_resmi'] ?? null,
            'melampaui_standar' => (int) ($f['melampaui_standar'] ?? 0),
            'sesuai_standar' => (int) ($f['sesuai_standar'] ?? 0),
            'point_total' => (float) ($f['point_total'] ?? 0),
            'persentase' => (float) ($f['precentase'] ?? 0),
            'jumlah_prodi' => is_array($f['majors'] ?? null) ? count($f['majors']) : 0,
        ], $faculties);

        $prodiDetail = [];
        if ($fakultasQuery !== '' || $prodiQuery !== '') {
            $targetFaculties = $fakultasQuery !== ''
                ? FuzzyMatcher::filter($faculties, $fakultasQuery, static fn ($f) => (string) ($f['fakultas_nama_resmi'] ?? ''))
                : $faculties;

            $allMajors = [];
            foreach ($targetFaculties as $f) {
                $fName = (string) ($f['fakultas_nama_resmi'] ?? '');
                foreach (($f['majors'] ?? []) as $m) {
                    $allMajors[] = [
                        'fakultas' => $fName,
                        'prodi' => $m['prodi_nama_resmi'] ?? null,
                        'melampaui_standar' => (int) ($m['melampaui_standar'] ?? 0),
                        'sesuai_standar' => (int) ($m['sesuai_standar'] ?? 0),
                        'point_total' => (float) ($m['point_total'] ?? 0),
                        'persentase' => (float) ($m['precentase'] ?? 0),
                    ];
                }
            }

            if ($prodiQuery !== '') {
                $allMajors = FuzzyMatcher::filter($allMajors, $prodiQuery, static fn ($m) => (string) ($m['prodi'] ?? ''));
            }

            $prodiDetail = array_slice($allMajors, 0, 25);
        }

        return json_encode([
            'source' => 'API SPMI UNTIRTA (/api/v1/statistik/standar-spmi)',
            'periode_tahun' => $overview['periode_tahun'],
            'daftar_periode' => array_map(static fn ($p) => [
                'tahun' => $p['periode_tahun'] ?? null,
                'status' => $p['periode_status'] ?? null,
            ], $overview['periods']),
            'ringkasan_fakultas' => $facultySummary,
            'rincian_prodi' => $prodiDetail,
            'errors' => array_keys($overview['errors'] ?? []),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'tahun' => $schema->string()->description('Tahun periode SPMI opsional (mis. "2025", "2027"). Kosongkan untuk periode aktif.')->nullable(),
            'fakultas' => $schema->string()->description('Nama atau singkatan fakultas opsional (mis. "Teknik", "FT", "Hukum").')->nullable(),
            'prodi' => $schema->string()->description('Nama program studi opsional (mis. "Informatika", "Statistika").')->nullable(),
        ];
    }
}
