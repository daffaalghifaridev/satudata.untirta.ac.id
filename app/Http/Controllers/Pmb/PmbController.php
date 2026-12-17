<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Services\Integrations\PmbCrawlerService;
use Illuminate\Http\Request;

class PmbController extends Controller
{
    public function __construct(
        protected PmbCrawlerService $pmb
    ) {}

    public function index(Request $request)
    {
        $fresh = $request->boolean('refresh');
        $availableYears = $this->pmb->availableYears($fresh);
        $defaultYear = max($availableYears);
        $requestedYear = (int) $request->query('tahun', $defaultYear);
        $selectedYear = in_array($requestedYear, $availableYears, true) ? $requestedYear : $defaultYear;

        $dashboard = $this->pmb->fetchDashboardData($selectedYear, $fresh);
        $selected = $dashboard['selected'];
        $summary = $selected['summary'] ?? [];

        $peminat = $summary['peminat'] ?? null;
        $lulus = $summary['lulus'] ?? null;
        $diterima = $summary['diterima'] ?? null;
        $laki = $summary['laki_laki'] ?? null;
        $perempuan = $summary['perempuan'] ?? null;

        $pctLulus = ($peminat !== null && $peminat > 0 && $lulus !== null)
            ? round(($lulus / $peminat) * 100, 1)
            : null;

        $pctRegistrasi = ($lulus !== null && $lulus > 0 && $diterima !== null)
            ? round(($diterima / $lulus) * 100, 1)
            : null;

        $prodiFakultasList = collect($selected['registrasi_prodi'] ?? [])
            ->pluck('fakultas')
            ->filter(static fn ($f) => is_string($f) && $f !== '')
            ->unique()
            ->values()
            ->all();

        $prodiJenjangList = collect($selected['registrasi_prodi'] ?? [])
            ->pluck('jenjang')
            ->filter(static fn ($j) => is_string($j) && $j !== '')
            ->unique()
            ->values()
            ->all();

        return view('Pmb.index', [
            'title' => 'PMB (Penerimaan Mahasiswa Baru)',
            'availableYears' => array_reverse($availableYears),
            'selectedYear' => $selectedYear,
            'trend' => $dashboard['trend'],
            'selected' => $selected,
            'errors' => $dashboard['errors'],
            'prodiFakultasList' => $prodiFakultasList,
            'prodiJenjangList' => $prodiJenjangList,
            'kpi' => [
                'peminat' => $peminat,
                'lulus' => $lulus,
                'pct_lulus' => $pctLulus,
                'registrasi_ya' => $summary['registrasi_ya'] ?? null,
                'registrasi_tidak' => $summary['registrasi_tidak'] ?? null,
                'diterima' => $diterima,
                'pct_registrasi' => $pctRegistrasi,
                'laki_laki' => $laki,
                'perempuan' => $perempuan,
            ],
        ]);
    }
}
