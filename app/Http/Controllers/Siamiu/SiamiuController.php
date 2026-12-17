<?php

namespace App\Http\Controllers\Siamiu;

use App\Http\Controllers\Controller;
use App\Services\Integrations\SiamiuService;
use Illuminate\Http\Request;

class SiamiuController extends Controller
{
    public function __construct(
        protected SiamiuService $siamiu
    ) {}

    public function index(Request $request)
    {
        $filterAudit = trim((string) $request->query('filter_audit', ''));
        $filterAudit = $filterAudit !== '' ? $filterAudit : null;
        $fresh = $request->boolean('refresh');

        $overview = $this->siamiu->fetchOverview($filterAudit, $fresh);

        $filters = $overview['filters'];
        $selectedFilterAudit = $overview['selected_filter_audit'];
        $statistics = $overview['statistics'];
        $faculties = $overview['faculties'];
        $errors = $overview['errors'];

        $selectedFilter = collect($filters)->firstWhere('audit_id', $selectedFilterAudit);

        $hasHome = !isset($errors['home']);
        $totalTemuan = is_array($statistics)
            ? (int) ($statistics['tidak_ada_temuan'] ?? 0)
                + (int) ($statistics['temuan_positif'] ?? 0)
                + (int) ($statistics['ob'] ?? 0)
                + (int) ($statistics['kts_minor'] ?? 0)
                + (int) ($statistics['kts_mayor'] ?? 0)
            : null;

        $totalProdi = $hasHome
            ? array_sum(array_map(static fn ($f) => (int) ($f['majors_count'] ?? 0), $faculties))
            : null;

        $totalProdiMengisi = $hasHome
            ? array_sum(array_map(
                static fn ($f) => is_array($f['chart'] ?? null) ? (int) ($f['chart']['prodi_mengisi'] ?? 0) : 0,
                $faculties
            ))
            : null;

        $totalProdiBelumMengisi = $hasHome
            ? array_sum(array_map(
                static fn ($f) => is_array($f['chart'] ?? null) ? (int) ($f['chart']['prodi_belum_mengisi'] ?? 0) : 0,
                $faculties
            ))
            : null;

        return view('Siamiu.index', [
            'title' => 'Audit Mutu (SIAMIU)',
            'filters' => $filters,
            'selectedFilterAudit' => $selectedFilterAudit,
            'selectedFilter' => $selectedFilter,
            'statistics' => $statistics,
            'faculties' => $faculties,
            'errors' => $errors,
            'fetchedAt' => $overview['fetched_at'],
            'kpi' => [
                'total_temuan' => $totalTemuan,
                'total_fakultas' => $hasHome ? count($faculties) : null,
                'total_prodi' => $totalProdi,
                'prodi_mengisi' => $totalProdiMengisi,
                'prodi_belum_mengisi' => $totalProdiBelumMengisi,
            ],
        ]);
    }

    public function fakultasDetail(Request $request, string $fakultasId)
    {
        $filterAudit = trim((string) $request->query('filter_audit', ''));
        $filterAudit = $filterAudit !== '' ? $filterAudit : null;
        $fresh = $request->boolean('refresh');

        $detail = $this->siamiu->fetchFacultyDetail($fakultasId, $filterAudit, $fresh);

        $filters = $detail['filters'];
        $selectedFilterAudit = $detail['selected_filter_audit'];
        $faculty = $detail['faculty'];
        $statistics = $detail['statistics'];
        $majors = $detail['majors'];
        $errors = $detail['errors'];

        $selectedFilter = collect($filters)->firstWhere('audit_id', $selectedFilterAudit);

        $hasDetail = !isset($errors['detail']) && is_array($faculty);
        $totalTemuan = is_array($statistics)
            ? (int) ($statistics['tidak_ada_temuan'] ?? 0)
                + (int) ($statistics['temuan_positif'] ?? 0)
                + (int) ($statistics['ob'] ?? 0)
                + (int) ($statistics['kts_minor'] ?? 0)
                + (int) ($statistics['kts_mayor'] ?? 0)
            : null;

        $prodiLengkap = $hasDetail
            ? count(array_filter(
                $majors,
                static fn ($m) => (int) ($m['laporan_total'] ?? 0) > 0
                    && (int) ($m['laporan_terisi'] ?? 0) >= (int) ($m['laporan_total'] ?? 0)
            ))
            : null;

        $prodiBelumLengkap = $hasDetail
            ? count(array_filter(
                $majors,
                static fn ($m) => (int) ($m['laporan_total'] ?? 0) > 0
                    && (int) ($m['laporan_terisi'] ?? 0) < (int) ($m['laporan_total'] ?? 0)
            ))
            : null;

        $facultyName = $faculty['fakultas_nama_resmi'] ?? 'Detail Fakultas';

        return view('Siamiu.detail', [
            'title' => 'SIAMIU - ' . $facultyName,
            'fakultasId' => $fakultasId,
            'filters' => $filters,
            'selectedFilterAudit' => $selectedFilterAudit,
            'selectedFilter' => $selectedFilter,
            'faculty' => $faculty,
            'statistics' => $statistics,
            'majors' => $majors,
            'errors' => $errors,
            'fetchedAt' => $detail['fetched_at'],
            'kpi' => [
                'total_temuan' => $totalTemuan,
                'total_prodi' => $hasDetail ? count($majors) : null,
                'prodi_lengkap' => $prodiLengkap,
                'prodi_belum_lengkap' => $prodiBelumLengkap,
            ],
        ]);
    }
}
