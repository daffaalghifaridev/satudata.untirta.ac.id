<?php

namespace App\Ai\Tools;

use App\Ai\Support\FuzzyMatcher;
use App\Services\Integrations\SimpatiService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetSimpatiStats implements Tool
{
    public function description(): Stringable|string
    {
        return 'Mendapatkan data layanan bahasa UNTIRTA dari SIMPATI: statistik pendaftar per tahun, jalur tes/kursus aktif, kuota sesi, dan minimal skor bahasa per prodi.';
    }

    public function handle(Request $request): Stringable|string
    {
        $args = $request->all();
        $tahun = isset($args['tahun']) && is_numeric($args['tahun'])
            ? (int) $args['tahun']
            : (int) now()->year;
        $cari = strtolower(trim((string) ($args['cari'] ?? '')));

        $simpati = app(SimpatiService::class);
        $overview = $simpati->fetchOverview($tahun, false);

        $statistik = $overview['statistik'] ?? null;
        $perBulan = is_array($statistik['pendaftar_per_bulan'] ?? null) ? $statistik['pendaftar_per_bulan'] : [];
        $totalPendaftar = is_array($statistik)
            ? array_sum(array_map(static fn ($r) => (int) ($r['total_pendaftar'] ?? 0), $perBulan))
            : null;
        $totalSudahBayar = is_array($statistik)
            ? array_sum(array_map(static fn ($r) => (int) ($r['sudah_bayar'] ?? 0), $perBulan))
            : null;

        $jalur = array_map(static fn ($j) => [
            'nama' => $j['jalur_nama'] ?? null,
            'kode' => $j['jalur_kode'] ?? null,
            'jenis' => $j['jalur_jenis'] ?? null,
            'biaya' => $j['jalur_biaya'] ?? null,
        ], $overview['jalur'] ?? []);

        $kuota = array_map(static fn ($k) => [
            'jalur_nama' => $k['jalur_nama'] ?? $k['jalur_kode'] ?? null,
            'total_kuota' => $k['total_kuota'] ?? null,
            'total_terisi' => $k['total_terisi'] ?? null,
            'total_sisa' => $k['total_sisa'] ?? null,
            'sesi_tersedia' => $k['jumlah_sesi_tersedia'] ?? null,
        ], $overview['kuota_ringkasan'] ?? []);

        $minimalSkor = $overview['minimal_skor'] ?? [];
        if ($cari !== '') {
            $minimalSkor = FuzzyMatcher::filter($minimalSkor, $cari, static fn ($row) =>
                (string) ($row['prodi_nama'] ?? '')
                . ' ' . (string) ($row['fakultas_nama'] ?? '')
                . ' ' . (string) ($row['jalur_nama'] ?? '')
            );
        }

        return json_encode([
            'source' => 'API SIMPATI (UPA Bahasa UNTIRTA)',
            'tahun' => $tahun,
            'errors' => array_keys($overview['errors'] ?? []),
            'ringkasan_pendaftar' => [
                'total_pendaftar' => $totalPendaftar,
                'sudah_bayar' => $totalSudahBayar,
                'per_jenis_jalur' => $statistik['pendaftar_per_jenis_jalur'] ?? [],
            ],
            'jalur_aktif' => array_slice($jalur, 0, 20),
            'ringkasan_kuota' => array_slice($kuota, 0, 20),
            'minimal_skor_prodi' => array_slice($minimalSkor, 0, 15),
            'total_minimal_skor_cocok' => count($minimalSkor),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'tahun' => $schema->integer()->description('Tahun statistik pendaftar SIMPATI (default tahun berjalan).')->nullable(),
            'cari' => $schema->string()->description('Kata kunci opsional untuk mencari minimal skor prodi atau fakultas (mis. Informatika, Hukum, TOEFL).')->nullable(),
        ];
    }
}
