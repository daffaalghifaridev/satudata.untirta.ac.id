<?php

namespace App\Http\Controllers\Spmi;

use App\Http\Controllers\Controller;
use App\Services\Integrations\SpmiService;
use Illuminate\Http\Request;

class SpmiController extends Controller
{
    public function __construct(
        protected SpmiService $spmi
    ) {}

    public function index(Request $request)
    {
        $filterPeriode = trim((string) $request->query('filter_periode', ''));
        $filterPeriode = $filterPeriode !== '' ? $filterPeriode : null;
        $fresh = $request->boolean('refresh');

        $overview = $this->spmi->fetchOverview($filterPeriode, $fresh);

        $periods = $overview['periods'];
        $selectedFilterPeriode = $overview['selected_filter_periode'];
        $faculties = $overview['faculties'];
        $errors = $overview['errors'];

        $selectedPeriod = collect($periods)->firstWhere('periode_id', $selectedFilterPeriode);
        $hasData = !isset($errors['statistik']);

        $totalMelampaui = $hasData
            ? array_sum(array_map(static fn ($f) => (int) ($f['melampaui_standar'] ?? 0), $faculties))
            : null;
        $totalSesuai = $hasData
            ? array_sum(array_map(static fn ($f) => (int) ($f['sesuai_standar'] ?? 0), $faculties))
            : null;
        $totalPoint = $hasData
            ? array_sum(array_map(static fn ($f) => (float) ($f['point_total'] ?? 0), $faculties))
            : null;
        $totalProdi = $hasData
            ? array_sum(array_map(static fn ($f) => is_array($f['majors'] ?? null) ? count($f['majors']) : 0, $faculties))
            : null;

        $avgPersentase = null;
        if ($hasData && count($faculties) > 0) {
            $sumPct = array_sum(array_map(static fn ($f) => (float) ($f['precentase'] ?? 0), $faculties));
            $avgPersentase = round($sumPct / count($faculties), 2);
        }

        $facultiesSlim = array_map(static fn ($f) => [
            'fakultas_id' => $f['fakultas_id'] ?? null,
            'fakultas_kode' => $f['fakultas_kode'] ?? null,
            'fakultas_nama_resmi' => $f['fakultas_nama_resmi'] ?? null,
            'melampaui_standar' => (int) ($f['melampaui_standar'] ?? 0),
            'sesuai_standar' => (int) ($f['sesuai_standar'] ?? 0),
            'point_total' => (float) ($f['point_total'] ?? 0),
            'precentase' => (float) ($f['precentase'] ?? 0),
            'majors_count' => is_array($f['majors'] ?? null) ? count($f['majors']) : 0,
        ], $faculties);

        return view('Spmi.index', [
            'title' => 'SPMI (Penjaminan Mutu)',
            'periods' => $periods,
            'selectedFilterPeriode' => $selectedFilterPeriode,
            'selectedPeriod' => $selectedPeriod,
            'periodeTahun' => $overview['periode_tahun'],
            'faculties' => $facultiesSlim,
            'errors' => $errors,
            'fetchedAt' => $overview['fetched_at'],
            'kpi' => [
                'total_melampaui' => $totalMelampaui,
                'total_sesuai' => $totalSesuai,
                'total_point' => $totalPoint,
                'avg_persentase' => $avgPersentase,
                'total_fakultas' => $hasData ? count($faculties) : null,
                'total_prodi' => $totalProdi,
            ],
        ]);
    }

    public function fakultasDetail(Request $request, string $fakultasId)
    {
        $filterPeriode = trim((string) $request->query('filter_periode', ''));
        $filterPeriode = $filterPeriode !== '' ? $filterPeriode : null;
        $fresh = $request->boolean('refresh');

        $detail = $this->spmi->fetchFacultyDetail($fakultasId, $filterPeriode, $fresh);

        $periods = $detail['periods'];
        $selectedFilterPeriode = $detail['selected_filter_periode'];
        $faculty = $detail['faculty'];
        $majors = $detail['majors'];
        $errors = $detail['errors'];

        $selectedPeriod = collect($periods)->firstWhere('periode_id', $selectedFilterPeriode);
        $facultyName = $faculty['fakultas_nama_resmi'] ?? 'Detail Fakultas';

        return view('Spmi.detail', [
            'title' => 'SPMI - ' . $facultyName,
            'fakultasId' => $fakultasId,
            'periods' => $periods,
            'selectedFilterPeriode' => $selectedFilterPeriode,
            'selectedPeriod' => $selectedPeriod,
            'periodeTahun' => $detail['periode_tahun'],
            'faculty' => $faculty,
            'majors' => $majors,
            'errors' => $errors,
            'fetchedAt' => $detail['fetched_at'],
        ]);
    }
}
