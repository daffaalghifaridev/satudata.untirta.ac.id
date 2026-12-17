<?php

namespace App\Ai\Tools;

use App\Ai\Support\FuzzyMatcher;
use App\Services\Integrations\KkmService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetKkmStats implements Tool
{
    public function description(): Stringable|string
    {
        return 'Mendapatkan data Kuliah Kerja Mahasiswa (KKM) UNTIRTA: daftar periode, jumlah mahasiswa, kelompok, dosen pembimbing, sebaran mahasiswa per fakultas, daftar jenis KKM, serta pencarian lokasi kelompok atau anggota.';
    }

    public function handle(Request $request): Stringable|string
    {
        $args = $request->all();
        $periodeQuery = strtolower(trim((string) ($args['periode'] ?? '')));
        $jenisQuery = strtolower(trim((string) ($args['jenis_kkm'] ?? '')));
        $cari = strtolower(trim((string) ($args['cari'] ?? '')));

        $kkm = app(KkmService::class);
        $filterResp = $kkm->filterPeriode(false);
        $filters = ($filterResp->success && is_array($filterResp->data)) ? $filterResp->data : [];

        $selectedPeriodeId = null;
        if ($periodeQuery !== '') {
            $matchedPeriode = FuzzyMatcher::filter($filters, $periodeQuery, static fn ($f) =>
                (string) ($f['periode_id'] ?? '') . ' ' . (string) ($f['periode_nama'] ?? '') . ' ' . (string) ($f['label'] ?? '')
            );
            if (!empty($matchedPeriode[0]['periode_id'])) {
                $selectedPeriodeId = (string) $matchedPeriode[0]['periode_id'];
            }
        }

        $overview = $kkm->fetchOverview($selectedPeriodeId, false);
        $activePeriode = collect($overview['filters'])->firstWhere('periode_id', $overview['selected_filter_periode']);

        $jenisSummary = array_map(static fn ($j) => [
            'jenis_kkm_id' => $j['jenis_kkm_id'] ?? null,
            'nama' => $j['jenis_kkm_nama'] ?? null,
            'status' => $j['jenis_kkm_status'] ?? null,
            'jumlah_kelompok' => $j['jumlah_kelompok'] ?? null,
            'jumlah_mahasiswa' => $j['jumlah_mahasiswa'] ?? null,
        ], $overview['jenis_kkm']);

        $detailKelompok = null;
        if ($jenisQuery !== '' || $cari !== '') {
            $targetJenis = null;
            if ($jenisQuery !== '') {
                $matchedJenis = FuzzyMatcher::filter($overview['jenis_kkm'], $jenisQuery, static fn ($j) => (string) ($j['jenis_kkm_nama'] ?? ''));
                $targetJenis = $matchedJenis[0] ?? null;
            }
            if ($targetJenis === null && $cari !== '') {
                foreach ($overview['jenis_kkm'] as $j) {
                    foreach (($j['kelompok'] ?? []) as $k) {
                        if (FuzzyMatcher::matches((string) ($k['jenis_kelompok_lokasi'] ?? ''), $cari)) {
                            $targetJenis = $j;
                            break 2;
                        }
                    }
                }
            }

            if ($targetJenis !== null && !empty($targetJenis['jenis_kkm_id'])) {
                $det = $kkm->fetchJenisDetail((string) $targetJenis['jenis_kkm_id'], $overview['selected_filter_periode'], false);
                $kelompokList = $det['kelompok'];

                if ($cari !== '') {
                    $kelompokList = FuzzyMatcher::filter($kelompokList, $cari, static function ($k) {
                        $parts = [(string) ($k['jenis_kelompok_lokasi'] ?? '')];
                        foreach (($k['anggota'] ?? []) as $a) {
                            $parts[] = (string) ($a['nim'] ?? '') . ' ' . (string) ($a['nama'] ?? '') . ' ' . (string) ($a['prodi'] ?? '');
                        }
                        return implode(' ', $parts);
                    });
                }

                $detailKelompok = [
                    'jenis_kkm' => $det['jenis_kkm'],
                    'total_kelompok_cocok' => count($kelompokList),
                    'kelompok' => array_map(static fn ($k) => [
                        'kelompok' => $k['jenis_kelompok_nama'] ?? null,
                        'lokasi' => $k['jenis_kelompok_lokasi'] ?? null,
                        'jumlah_anggota' => $k['jumlah_anggota'] ?? null,
                        'anggota' => array_slice(array_map(static fn ($a) => [
                            'nim' => $a['nim'] ?? null,
                            'nama' => $a['nama'] ?? null,
                            'fakultas' => $a['fakultas'] ?? null,
                            'prodi' => $a['prodi'] ?? null,
                        ], $k['anggota'] ?? []), 0, 10),
                    ], array_slice($kelompokList, 0, 10)),
                ];
            }
        }

        return json_encode([
            'source' => 'API KKM UNTIRTA',
            'periode_aktif' => $activePeriode['label'] ?? $overview['selected_filter_periode'],
            'daftar_periode' => array_map(static fn ($f) => [
                'label' => $f['label'] ?? null,
                'status' => $f['periode_status'] ?? null,
            ], $overview['filters']),
            'statistics' => $overview['statistics'],
            'mahasiswa_per_fakultas_top15' => array_slice($overview['mahasiswa_per_fakultas'], 0, 15),
            'jenis_kkm' => $jenisSummary,
            'detail_kelompok' => $detailKelompok,
            'errors' => array_keys($overview['errors'] ?? []),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'periode' => $schema->string()->description('Kata kunci opsional periode KKM (mis. "2027", "Juli - Agustus 2026"). Kosongkan untuk periode aktif terbaru.')->nullable(),
            'jenis_kkm' => $schema->string()->description('Kata kunci opsional nama jenis KKM (mis. "Baduy", "Pesantren", "Reguler", "Bilateral").')->nullable(),
            'cari' => $schema->string()->description('Kata kunci opsional untuk mencari lokasi desa/kecamatan, NIM, atau nama mahasiswa KKM.')->nullable(),
        ];
    }
}
