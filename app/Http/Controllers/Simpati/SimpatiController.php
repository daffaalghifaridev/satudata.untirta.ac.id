<?php

namespace App\Http\Controllers\Simpati;

use App\Http\Controllers\Controller;
use App\Services\Integrations\SimpatiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimpatiController extends Controller
{
    public function __construct(
        protected SimpatiService $simpati
    ) {}

    public function index(Request $request)
    {
        $currentYear = (int) now()->year;
        $requestedYear = (int) $request->query('tahun', $currentYear);
        $tahun = ($requestedYear >= 2020 && $requestedYear <= $currentYear + 1)
            ? $requestedYear
            : $currentYear;

        $fresh = $request->boolean('refresh');
        $overview = $this->simpati->fetchOverview($tahun, $fresh);

        $kuotaRingkasan = $overview['kuota_ringkasan'];
        $kuotaByJalurId = [];
        $kuotaByJalurKode = [];
        foreach ($kuotaRingkasan as $kr) {
            if (!empty($kr['jalur_id'])) {
                $kuotaByJalurId[(string) $kr['jalur_id']] = $kr;
            }
            if (!empty($kr['jalur_kode'])) {
                $kuotaByJalurKode[(string) $kr['jalur_kode']] = $kr;
            }
        }

        $jalur = array_map(function (array $item) use ($kuotaByJalurId, $kuotaByJalurKode): array {
            $item['jalur_deskripsi_html'] = $this->sanitizeHtml($item['jalur_deskripsi'] ?? null);
            $item['jalur_benefit_html'] = $this->sanitizeHtml($item['jalur_benefit'] ?? null);
            $idKey = (string) ($item['jalur_id'] ?? '');
            $kodeKey = (string) ($item['jalur_kode'] ?? '');
            $item['kuota_ringkasan'] = $kuotaByJalurId[$idKey] ?? $kuotaByJalurKode[$kodeKey] ?? null;
            return $item;
        }, $overview['jalur']);

        $informasi = array_map(function (array $item): array {
            $item['informasi_html'] = $this->sanitizeHtml($item['informasi'] ?? null);
            return $item;
        }, $overview['informasi']);

        usort($informasi, static fn (array $a, array $b) => ((int) ($a['urutan'] ?? 0)) <=> ((int) ($b['urutan'] ?? 0)));

        $faq = array_map(function (array $item): array {
            $item['jawaban_html'] = $this->sanitizeHtml($item['jawaban'] ?? null);
            return $item;
        }, $overview['faq']);

        $jadwal = $overview['jadwal'];
        $statistik = $overview['statistik'];
        $minimalSkor = $overview['minimal_skor'];
        $bank = $overview['bank'];
        $errors = $overview['errors'];

        // Hitung metrik KPI strictly dari data API (tanpa estimasi/karangan)
        $hasStatistik = is_array($statistik);
        $perBulan = $hasStatistik && is_array($statistik['pendaftar_per_bulan'] ?? null)
            ? $statistik['pendaftar_per_bulan']
            : [];
        $totalPendaftar = $hasStatistik
            ? array_sum(array_map(static fn ($row) => (int) ($row['total_pendaftar'] ?? 0), $perBulan))
            : null;
        $totalSudahBayar = $hasStatistik
            ? array_sum(array_map(static fn ($row) => (int) ($row['sudah_bayar'] ?? 0), $perBulan))
            : null;
        $pctSudahBayar = ($totalPendaftar !== null && $totalPendaftar > 0 && $totalSudahBayar !== null)
            ? round(($totalSudahBayar / $totalPendaftar) * 100, 1)
            : null;

        $hasKuota = !isset($errors['kuota_ringkasan']);
        $totalKuota = $hasKuota
            ? array_sum(array_map(static fn ($row) => (int) ($row['total_kuota'] ?? 0), $kuotaRingkasan))
            : null;
        $totalTerisi = $hasKuota
            ? array_sum(array_map(static fn ($row) => (int) ($row['total_terisi'] ?? 0), $kuotaRingkasan))
            : null;
        $totalSisa = $hasKuota
            ? array_sum(array_map(static fn ($row) => (int) ($row['total_sisa'] ?? 0), $kuotaRingkasan))
            : null;
        $totalSesiTersedia = $hasKuota
            ? array_sum(array_map(static fn ($row) => (int) ($row['jumlah_sesi_tersedia'] ?? 0), $kuotaRingkasan))
            : null;

        $hasJalur = !isset($errors['jalur']);
        $jumlahJalurTes = $hasJalur
            ? count(array_filter($jalur, static fn ($j) => strtolower((string) ($j['jalur_jenis'] ?? '')) === 'tes'))
            : null;
        $jumlahJalurKursus = $hasJalur
            ? count(array_filter($jalur, static fn ($j) => strtolower((string) ($j['jalur_jenis'] ?? '')) === 'kursus'))
            : null;

        // Daftar fakultas unik dari minimal_skor untuk filter dropdown
        $fakultasList = collect($minimalSkor)
            ->map(static fn ($row) => [
                'kode' => (string) ($row['fakultas_kode'] ?? ''),
                'nama' => (string) ($row['fakultas_nama'] ?? '-'),
            ])
            ->filter(static fn ($f) => $f['kode'] !== '')
            ->unique('kode')
            ->sortBy('nama')
            ->values()
            ->all();

        $availableYears = range($currentYear, max(2023, $currentYear - 3));

        return view('Simpati.index', [
            'title' => 'SIMPATI',
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'jalur' => $jalur,
            'kuotaRingkasan' => $kuotaRingkasan,
            'jadwal' => $jadwal,
            'statistik' => $statistik,
            'minimalSkor' => $minimalSkor,
            'fakultasList' => $fakultasList,
            'informasi' => $informasi,
            'faq' => $faq,
            'bank' => $bank,
            'errors' => $errors,
            'fetchedAt' => $overview['fetched_at'],
            'kpi' => [
                'total_pendaftar' => $totalPendaftar,
                'total_sudah_bayar' => $totalSudahBayar,
                'pct_sudah_bayar' => $pctSudahBayar,
                'total_jalur' => $hasJalur ? count($jalur) : null,
                'jalur_tes' => $jumlahJalurTes,
                'jalur_kursus' => $jumlahJalurKursus,
                'total_kuota' => $totalKuota,
                'total_terisi' => $totalTerisi,
                'total_sisa' => $totalSisa,
                'total_sesi_tersedia' => $totalSesiTersedia,
            ],
        ]);
    }

    public function jalurDetail(string $jalurId): JsonResponse
    {
        $detailResp = $this->simpati->jalurDetail($jalurId);
        if (!$detailResp->success || !is_array($detailResp->data) || $detailResp->data === []) {
            return response()->json([
                'status' => false,
                'message' => $detailResp->message ?: 'Gagal mengambil detail jalur dari SIMPATI.',
            ], $detailResp->status >= 400 ? $detailResp->status : 502);
        }

        $detail = $detailResp->data;
        $detail['jalur_deskripsi_html'] = $this->sanitizeHtml($detail['jalur_deskripsi'] ?? null);
        $detail['jalur_benefit_html'] = $this->sanitizeHtml($detail['jalur_benefit'] ?? null);

        $jadwalResp = $this->simpati->jadwal([
            'jalur_id' => $jalurId,
            'limit' => 50,
        ]);

        return response()->json([
            'status' => true,
            'data' => $detail,
            'jadwal' => $jadwalResp->success && is_array($jadwalResp->data)
                ? $jadwalResp->data
                : [],
        ]);
    }

    public function jadwal(Request $request): JsonResponse
    {
        $params = $request->only([
            'jalur_id',
            'jalur_kode',
            'tanggal',
            'tanggal_mulai',
            'tanggal_akhir',
            'lokasi_id',
            'limit',
        ]);
        $params['limit'] = min(200, max(1, (int) ($params['limit'] ?? 100)));

        $resp = $this->simpati->jadwal($params);
        if (!$resp->success) {
            return response()->json([
                'status' => false,
                'message' => $resp->message ?: 'Gagal mengambil data jadwal dari SIMPATI.',
                'data' => [],
            ], $resp->status >= 400 ? $resp->status : 502);
        }

        return response()->json([
            'status' => true,
            'data' => is_array($resp->data) ? $resp->data : [],
        ]);
    }

    public function statistik(Request $request): JsonResponse
    {
        $currentYear = (int) now()->year;
        $requestedYear = (int) $request->query('tahun', $currentYear);
        $tahun = ($requestedYear >= 2020 && $requestedYear <= $currentYear + 1)
            ? $requestedYear
            : $currentYear;

        $resp = $this->simpati->statistik($tahun);
        if (!$resp->success || !is_array($resp->data) || $resp->data === []) {
            return response()->json([
                'status' => false,
                'message' => $resp->message ?: 'Gagal mengambil statistik SIMPATI.',
            ], $resp->status >= 400 ? $resp->status : 502);
        }

        return response()->json([
            'status' => true,
            'data' => $resp->data,
        ]);
    }

    /**
     * Bersihkan HTML dari konten publik SIMPATI (deskripsi jalur, informasi, FAQ)
     * agar aman dirender tanpa risiko XSS.
     */
    private function sanitizeHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $clean = strip_tags($clean, '<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><a>');
        // Hapus atribut event handler (on*) dan skema javascript:
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/href\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', 'href="#"', $clean) ?? $clean;

        return trim($clean);
    }
}
