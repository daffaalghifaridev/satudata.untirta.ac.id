<?php

namespace App\Http\Controllers\Kerjasama;

use App\Http\Controllers\Controller;
use App\Services\Integrations\SikermaService;
use Illuminate\Http\Request;

class KerjasamaController extends Controller
{
    public function __construct(
        protected SikermaService $sikerma
    ) {}

    public function index(Request $request)
    {
        $fresh = $request->boolean('refresh');
        $result = $this->sikerma->fetchStatistik($fresh);

        $statistik = $result['statistik'];
        $error = $result['error'];

        $klasifikasiRows = [];
        if (is_array($statistik['klasifikasi'] ?? null)) {
            $labels = is_array($statistik['klasifikasi']['labels'] ?? null) ? $statistik['klasifikasi']['labels'] : [];
            $values = is_array($statistik['klasifikasi']['values'] ?? null) ? $statistik['klasifikasi']['values'] : [];
            $colors = is_array($statistik['klasifikasi']['colors'] ?? null) ? $statistik['klasifikasi']['colors'] : [];

            foreach ($labels as $i => $label) {
                $klasifikasiRows[] = [
                    'label' => (string) $label,
                    'value' => isset($values[$i]) ? (int) $values[$i] : 0,
                    'color' => isset($colors[$i]) ? (string) $colors[$i] : '#64748b',
                ];
            }
        }

        return view('Kerjasama.index', [
            'title' => 'Kerjasama (SIKERMA)',
            'statistik' => $statistik,
            'klasifikasiRows' => $klasifikasiRows,
            'error' => $error,
            'fetchedAt' => $result['fetched_at'],
        ]);
    }
}
