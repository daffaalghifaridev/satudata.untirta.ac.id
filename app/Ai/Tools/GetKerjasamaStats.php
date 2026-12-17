<?php

namespace App\Ai\Tools;

use App\Ai\Support\FuzzyMatcher;
use App\Services\Integrations\SikermaService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetKerjasamaStats implements Tool
{
    public function description(): Stringable|string
    {
        return 'Mendapatkan statistik kerjasama UNTIRTA dari SIKERMA: total dokumen MoU, PKS, IA (aktif dan pasif), Laporan, distribusi dalam negeri vs luar negeri, tren tahunan, dan klasifikasi mitra kerjasama.';
    }

    public function handle(Request $request): Stringable|string
    {
        $args = $request->all();
        $cariKlasifikasi = strtolower(trim((string) ($args['cari_klasifikasi'] ?? '')));

        $sikerma = app(SikermaService::class);
        $res = $sikerma->fetchStatistik(false);
        $stat = $res['statistik'];

        if ($stat === null) {
            return json_encode([
                'source' => 'API SIKERMA UNTIRTA',
                'error' => $res['error'] ?? 'Data kerjasama belum tersedia.',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $klasifikasi = [];
        $labels = $stat['klasifikasi']['labels'] ?? [];
        $values = $stat['klasifikasi']['values'] ?? [];
        foreach ($labels as $i => $lbl) {
            $klasifikasi[] = [
                'kategori' => (string) $lbl,
                'jumlah' => $values[$i] ?? 0,
            ];
        }
        if ($cariKlasifikasi !== '') {
            $klasifikasi = FuzzyMatcher::filter($klasifikasi, $cariKlasifikasi, static fn ($row) => $row['kategori']);
        }

        return json_encode([
            'source' => 'API SIKERMA UNTIRTA',
            'updated_at' => $stat['updated_at'] ?? null,
            'total_dokumen' => $stat['total'] ?? null,
            'cards' => $stat['cards'] ?? null,
            'dalam_negeri' => [
                'total' => $stat['dalam']['total'] ?? null,
                'persen' => $stat['dalam']['persen'] ?? null,
                'rincian' => array_map(
                    static fn ($lbl, $cnt, $pct) => ['jenis' => $lbl, 'jumlah' => $cnt, 'persen' => $pct],
                    $stat['dalam']['labels'] ?? [],
                    $stat['dalam']['counts'] ?? [],
                    $stat['dalam']['values'] ?? [],
                ),
            ],
            'luar_negeri' => [
                'total' => $stat['luar']['total'] ?? null,
                'persen' => $stat['luar']['persen'] ?? null,
                'rincian' => array_map(
                    static fn ($lbl, $cnt, $pct) => ['jenis' => $lbl, 'jumlah' => $cnt, 'persen' => $pct],
                    $stat['luar']['labels'] ?? [],
                    $stat['luar']['counts'] ?? [],
                    $stat['luar']['values'] ?? [],
                ),
            ],
            'tren_tahunan' => $stat['tren'] ?? null,
            'klasifikasi_mitra' => $klasifikasi,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'cari_klasifikasi' => $schema->string()->description('Kata kunci opsional untuk memfilter klasifikasi mitra (mis. "UMKM", "Pemerintah", "Rumah Sakit", "QS200").')->nullable(),
        ];
    }
}
