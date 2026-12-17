<?php

namespace App\Http\Controllers\Kkm;

use App\Http\Controllers\Controller;
use App\Services\Integrations\KkmService;
use Illuminate\Http\Request;

class KkmController extends Controller
{
    public function __construct(
        protected KkmService $kkm
    ) {}

    public function index(Request $request)
    {
        $filterPeriode = trim((string) $request->query('filter_periode', ''));
        $filterPeriode = $filterPeriode !== '' ? $filterPeriode : null;
        $fresh = $request->boolean('refresh');

        $overview = $this->kkm->fetchOverview($filterPeriode, $fresh);

        $filters = $overview['filters'];
        $selectedFilterPeriode = $overview['selected_filter_periode'];
        $statistics = $overview['statistics'];
        $mahasiswaPerFakultas = $overview['mahasiswa_per_fakultas'];
        $jenisKkm = $overview['jenis_kkm'];
        $errors = $overview['errors'];

        $selectedFilter = collect($filters)->firstWhere('periode_id', $selectedFilterPeriode);

        return view('Kkm.index', [
            'title' => 'KKM (Kuliah Kerja Mahasiswa)',
            'filters' => $filters,
            'selectedFilterPeriode' => $selectedFilterPeriode,
            'selectedFilter' => $selectedFilter,
            'statistics' => $statistics,
            'mahasiswaPerFakultas' => $mahasiswaPerFakultas,
            'jenisKkm' => $jenisKkm,
            'errors' => $errors,
            'fetchedAt' => $overview['fetched_at'],
        ]);
    }

    public function jenisDetail(Request $request, string $jenisKkmId)
    {
        $filterPeriode = trim((string) $request->query('filter_periode', ''));
        $filterPeriode = $filterPeriode !== '' ? $filterPeriode : null;
        $fresh = $request->boolean('refresh');

        $detail = $this->kkm->fetchJenisDetail($jenisKkmId, $filterPeriode, $fresh);

        $filters = $detail['filters'];
        $selectedFilterPeriode = $detail['selected_filter_periode'];
        $jenisKkm = $detail['jenis_kkm'];
        $kelompok = $detail['kelompok'];
        $errors = $detail['errors'];

        $selectedFilter = collect($filters)->firstWhere('periode_id', $selectedFilterPeriode);
        $jenisName = $jenisKkm['jenis_kkm_nama'] ?? 'Detail Jenis KKM';

        $totalAnggota = !isset($errors['detail'])
            ? array_sum(array_map(static fn ($k) => (int) ($k['jumlah_anggota'] ?? 0), $kelompok))
            : null;

        return view('Kkm.detail', [
            'title' => 'KKM - ' . $jenisName,
            'jenisKkmId' => $jenisKkmId,
            'filters' => $filters,
            'selectedFilterPeriode' => $selectedFilterPeriode,
            'selectedFilter' => $selectedFilter,
            'jenisKkm' => $jenisKkm,
            'kelompok' => $kelompok,
            'totalAnggota' => $totalAnggota,
            'errors' => $errors,
            'fetchedAt' => $detail['fetched_at'],
        ]);
    }
}
