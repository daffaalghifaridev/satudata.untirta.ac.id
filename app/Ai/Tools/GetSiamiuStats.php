<?php

namespace App\Ai\Tools;

use App\Ai\Support\FuzzyMatcher;
use App\Services\Integrations\SiamiuService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetSiamiuStats implements Tool
{
    public function description(): Stringable|string
    {
        return 'Mendapatkan data Audit Mutu Internal (AMI) UNTIRTA dari SIAMIU: daftar siklus audit, statistik temuan (Tidak Ada Temuan, Temuan Positif, OB, KTS Minor, KTS Mayor), keterisian per fakultas, serta detail kelengkapan laporan program studi per fakultas.';
    }

    public function handle(Request $request): Stringable|string
    {
        $args = $request->all();
        $siklusQuery = strtolower(trim((string) ($args['siklus'] ?? '')));
        $fakultasQuery = strtolower(trim((string) ($args['fakultas'] ?? '')));

        $siamiu = app(SiamiuService::class);
        $filterResp = $siamiu->filterAudit(false);
        $filters = ($filterResp->success && is_array($filterResp->data)) ? $filterResp->data : [];

        $selectedFilterId = null;
        if ($siklusQuery !== '') {
            $matchedFilters = FuzzyMatcher::filter($filters, $siklusQuery, static fn ($f) =>
                (string) ($f['audit_id'] ?? '')
                . ' ' . (string) ($f['label'] ?? '')
                . ' ' . (string) ($f['audit_siklus_angka'] ?? '')
                . ' ' . (string) ($f['audit_siklus'] ?? '')
            );
            if (!empty($matchedFilters[0]['audit_id'])) {
                $selectedFilterId = (string) $matchedFilters[0]['audit_id'];
            }
        }

        $overview = $siamiu->fetchOverview($selectedFilterId, false);
        $activeFilter = collect($overview['filters'])->firstWhere('audit_id', $overview['selected_filter_audit']);

        $faculties = array_map(static fn ($f) => [
            'fakultas_id' => $f['fakultas_id'] ?? null,
            'nama' => $f['fakultas_nama_resmi'] ?? null,
            'singkatan' => $f['fakultas_nama_singkat'] ?? null,
            'jumlah_prodi' => $f['majors_count'] ?? null,
            'prodi_mengisi' => $f['chart']['prodi_mengisi'] ?? null,
            'prodi_belum_mengisi' => $f['chart']['prodi_belum_mengisi'] ?? null,
        ], $overview['faculties']);

        $detailFakultas = null;
        if ($fakultasQuery !== '') {
            $matchedFaculties = FuzzyMatcher::filter($overview['faculties'], $fakultasQuery, static fn ($f) =>
                (string) ($f['fakultas_nama_resmi'] ?? '') . ' ' . (string) ($f['fakultas_nama_singkat'] ?? '')
            );
            if (!empty($matchedFaculties[0]['fakultas_id'])) {
                $det = $siamiu->fetchFacultyDetail((string) $matchedFaculties[0]['fakultas_id'], $overview['selected_filter_audit'], false);
                $detailFakultas = [
                    'faculty' => $det['faculty'],
                    'statistics' => $det['statistics'],
                    'majors' => array_map(static fn ($m) => [
                        'prodi' => $m['prodi_nama_resmi'] ?? null,
                        'laporan_terisi' => $m['laporan_terisi'] ?? null,
                        'laporan_total' => $m['laporan_total'] ?? null,
                    ], $det['majors']),
                ];
            }
        }

        return json_encode([
            'source' => 'API SIAMIU (Audit Mutu Internal UNTIRTA)',
            'siklus_aktif' => $activeFilter['label'] ?? $overview['selected_filter_audit'],
            'daftar_siklus_tersedia' => array_map(static fn ($f) => $f['label'] ?? null, array_slice($overview['filters'], 0, 12)),
            'statistics' => $overview['statistics'],
            'faculties' => $faculties,
            'detail_fakultas' => $detailFakultas,
            'errors' => array_keys($overview['errors'] ?? []),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'siklus' => $schema->string()->description('Kata kunci opsional siklus audit (mis. "Siklus 13", "Siklus 11", "2025"). Kosongkan untuk siklus terbaru.')->nullable(),
            'fakultas' => $schema->string()->description('Nama atau singkatan fakultas opsional (mis. "Teknik", "FT", "FKIP") untuk mengambil rincian temuan dan laporan prodi.')->nullable(),
        ];
    }
}
