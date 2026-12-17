<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';
        $fmtPct = static fn ($val) => $val !== null ? number_format((float) $val, 2, ',', '.') . '%' : '-';

        $statusBadge = static function (?string $status): string {
            return match (strtolower((string) $status)) {
                'aktif' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                default => 'bg-slate-100 text-slate-700 border-slate-200',
            };
        };

        $refreshUrl = route('spmi.index', array_filter([
            'filter_periode' => $selectedFilterPeriode,
            'refresh' => 1,
        ]));
    @endphp

    <div
        x-data="spmiIndexPage({
            faculties: @js($faculties),
            selectedFilterPeriode: @js($selectedFilterPeriode),
            detailBaseUrl: @js(url('/spmi/fakultas')),
        })"
        class="space-y-6"
    >
        {{-- Header & Filter Periode --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        SPMI: Rekap Standar Penjaminan Mutu
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Rekapitulasi ketercapaian standar (Melampaui Standar, Sesuai Standar, Total Poin, dan Persentase) per fakultas dan program studi dari SPMI UNTIRTA.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <form method="GET" action="{{ route('spmi.index') }}" class="flex items-center gap-2">
                        <label for="spmi-filter-periode" class="sr-only">Pilih Periode SPMI</label>
                        <select
                            id="spmi-filter-periode"
                            name="filter_periode"
                            onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3.5 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                            @if(empty($periods))
                                <option value="">Periode belum tersedia</option>
                            @else
                                @foreach($periods as $p)
                                    <option
                                        value="{{ $p['periode_id'] ?? '' }}"
                                        @selected(($p['periode_id'] ?? '') === $selectedFilterPeriode)
                                    >
                                        Periode {{ $p['periode_tahun'] ?? '-' }}
                                        @if(!empty($p['periode_status']))
                                            ({{ ucfirst($p['periode_status']) }})
                                        @endif
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </form>

                    <a
                        href="{{ $refreshUrl }}"
                        class="inline-flex items-center justify-center gap-2 h-10 rounded-xl bg-[#0071E3] px-4 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                    >
                        <i class="fa-solid fa-rotate text-[11px]"></i>
                        <span>Muat Ulang Data</span>
                    </a>
                </div>
            </div>

            @if(is_array($selectedPeriod))
                <div class="pt-3 border-t border-black/[0.05] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E6E73]">
                    <div class="flex flex-wrap items-center gap-3">
                        <span>
                            Tahun Periode: <strong class="text-[#1D1D1F] tabular-nums">{{ $selectedPeriod['periode_tahun'] ?? '-' }}</strong>
                        </span>
                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium capitalize {{ $statusBadge($selectedPeriod['periode_status'] ?? null) }}">
                            {{ $selectedPeriod['periode_status'] ?? '-' }}
                        </span>
                    </div>
                    <span class="font-medium text-[#1D1D1F]">Sumber: SPMI UNTIRTA</span>
                </div>
            @endif
        </div>

        {{-- Error Banner --}}
        @if(!empty($errors))
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-amber-900 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex items-start gap-3 flex-1 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div class="text-xs sm:text-sm">
                        <p class="font-semibold">Sebagian data dari API SPMI belum dapat dimuat.</p>
                        <p class="text-amber-800 mt-0.5">
                            Endpoint terdampak: {{ implode(', ', array_keys($errors)) }}.
                        </p>
                    </div>
                </div>
                <a
                    href="{{ $refreshUrl }}"
                    class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-amber-200 hover:bg-amber-300 text-amber-950 text-xs font-semibold transition-colors shrink-0"
                >
                    Coba Lagi
                </a>
            </div>
        @endif

        {{-- Info Notice bila periode terpilih masih bernilai 0 --}}
        @if(empty($errors) && ($kpi['total_point'] ?? 0) == 0 && count($periods) > 1)
            <div class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs sm:text-sm text-sky-900 flex items-center gap-3">
                <i class="fa-solid fa-circle-info text-sky-700 shrink-0"></i>
                <p>
                    Periode <strong>{{ $periodeTahun ?? '-' }}</strong> belum memiliki poin evaluasi standar tercatat di SPMI. Anda dapat memilih periode lain melalui dropdown di atas untuk melihat rekap historis.
                </p>
            </div>
        @endif

        {{-- KPI Asimetris --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.08] p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-[#6E6E73]">Total Poin Standar ({{ $periodeTahun ?? '-' }})</span>
                        <h2 class="text-3xl sm:text-4xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                            {{ $fmtNum($kpi['total_point']) }}
                        </h2>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-medium text-[#6E6E73]">Rata-rata Capaian</span>
                        <p class="text-xl sm:text-2xl font-semibold text-[#0071E3] mt-1.5 tabular-nums">
                            {{ $fmtPct($kpi['avg_persentase']) }}
                        </p>
                    </div>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Melampaui Standar: <strong class="text-emerald-700">{{ $fmtNum($kpi['total_melampaui']) }}</strong></span>
                    <span>Sesuai Standar: <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['total_sesuai']) }}</strong></span>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Indikator Melampaui Standar</span>
                    <h2 class="text-2xl sm:text-3xl font-semibold text-emerald-700 mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['total_melampaui']) }}
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-1 tabular-nums">
                        Ditambah {{ $fmtNum($kpi['total_sesuai']) }} indikator sesuai standar
                    </p>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Total indikator terpenuhi</span>
                    <strong class="text-[#1D1D1F]">
                        {{ ($kpi['total_melampaui'] !== null && $kpi['total_sesuai'] !== null) ? $fmtNum($kpi['total_melampaui'] + $kpi['total_sesuai']) : '-' }}
                    </strong>
                </div>
            </div>

            <div class="lg:col-span-3 bg-[#FAFAFB] rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Cakupan Unit</span>
                    <h2 class="text-2xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['total_fakultas']) }} Fakultas
                    </h2>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Program studi</span>
                    <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['total_prodi']) }} prodi</strong>
                </div>
            </div>
        </div>

        {{-- Grafik Capaian Standar per Fakultas --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6">
            <div class="pb-4 border-b border-black/[0.06]">
                <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                    Distribusi Melampaui &amp; Sesuai Standar per Fakultas ({{ $periodeTahun ?? '-' }})
                </h2>
                <p class="text-xs text-[#6E6E73] mt-0.5">
                    Perbandingan jumlah capaian indikator melampaui standar dan sesuai standar di setiap fakultas
                </p>
            </div>

            @if(!empty($faculties))
                <div class="relative w-full mt-5" style="height: 300px;">
                    <canvas id="spmi-fakultas-chart"></canvas>
                </div>
            @else
                <div class="py-12 text-center text-xs text-[#6E6E73]">
                    <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                    <p>Data grafik standar SPMI belum tersedia untuk periode ini.</p>
                </div>
            @endif
        </div>

        {{-- Daftar Fakultas & Tautan ke Detail Prodi --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Rekap Standar SPMI per Fakultas
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Klik Lihat Detail untuk membuka halaman rincian capaian per program studi.
                    </p>
                </div>

                <div class="relative w-full sm:w-64 shrink-0">
                    <label for="spmi-search-faculty" class="sr-only">Cari fakultas</label>
                    <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        id="spmi-search-faculty"
                        type="search"
                        x-model="search"
                        placeholder="Cari fakultas..."
                        class="h-10 w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                    >
                </div>
            </div>

            @if(empty($faculties))
                <div class="px-5 py-12 text-center text-xs text-[#6E6E73]">
                    Belum ada data fakultas untuk periode ini.
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm tabular-nums">
                        <thead>
                            <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                <th class="py-3 px-5">Fakultas</th>
                                <th class="py-3 px-3 text-right">Prodi</th>
                                <th class="py-3 px-3 text-right">Melampaui</th>
                                <th class="py-3 px-3 text-right">Sesuai</th>
                                <th class="py-3 px-3 text-right">Total Poin</th>
                                <th class="py-3 px-4 w-44">Capaian</th>
                                <th class="py-3 px-5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05]">
                            <template x-for="f in filteredFaculties" :key="f.fakultas_id">
                                <tr class="hover:bg-[#FAFAFB] transition-colors">
                                    <td class="py-3.5 px-5">
                                        <p class="font-medium text-[#1D1D1F]" x-text="f.fakultas_nama_resmi || '-'"></p>
                                        <p x-show="f.fakultas_kode" class="text-[11px] text-[#6E6E73]" x-text="'Kode: ' + f.fakultas_kode"></p>
                                    </td>
                                    <td class="py-3.5 px-3 text-right text-[#6E6E73]" x-text="formatNumber(f.majors_count)"></td>
                                    <td class="py-3.5 px-3 text-right font-medium text-emerald-700" x-text="formatNumber(f.melampaui_standar)"></td>
                                    <td class="py-3.5 px-3 text-right text-[#1D1D1F]" x-text="formatNumber(f.sesuai_standar)"></td>
                                    <td class="py-3.5 px-3 text-right font-semibold text-[#1D1D1F]" x-text="formatNumber(f.point_total)"></td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="h-full rounded-full bg-[#0071E3]" :style="'width: ' + Math.min(100, Math.max(0, Number(f.precentase || 0))) + '%'"></div>
                                            </div>
                                            <span class="text-xs font-medium text-[#1D1D1F] w-12 text-right" x-text="formatPercent(f.precentase)"></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-5 text-right">
                                        <a
                                            :href="detailUrl(f.fakultas_id)"
                                            class="inline-flex items-center justify-center h-9 rounded-xl border border-black/[0.1] bg-white px-3.5 text-xs font-medium text-[#0071E3] hover:bg-[#F5F5F7] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                                        >
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-black/[0.06]">
                    <template x-for="f in filteredFaculties" :key="f.fakultas_id">
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-[#1D1D1F]" x-text="f.fakultas_nama_resmi || '-'"></h3>
                                    <p class="text-[11px] text-[#6E6E73]" x-text="formatNumber(f.majors_count) + ' prodi'"></p>
                                </div>
                                <a
                                    :href="detailUrl(f.fakultas_id)"
                                    class="inline-flex items-center justify-center h-10 rounded-xl border border-black/[0.1] bg-white px-3.5 text-xs font-medium text-[#0071E3] hover:bg-[#F5F5F7] shrink-0"
                                >
                                    Detail
                                </a>
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-xs tabular-nums">
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[10px] text-[#6E6E73]">Melampaui</span>
                                    <strong class="text-emerald-700" x-text="formatNumber(f.melampaui_standar)"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[10px] text-[#6E6E73]">Sesuai</span>
                                    <strong class="text-[#1D1D1F]" x-text="formatNumber(f.sesuai_standar)"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[10px] text-[#6E6E73]">Capaian</span>
                                    <strong class="text-[#0071E3]" x-text="formatPercent(f.precentase)"></strong>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="filteredFaculties.length === 0" class="px-5 py-10 text-center text-xs text-[#6E6E73]" style="display: none;">
                    Tidak ada fakultas yang cocok dengan pencarian "<span x-text="search"></span>".
                </div>
            @endif
        </div>
    </div>

    <script>
        function spmiIndexPage(config) {
            return {
                faculties: Array.isArray(config.faculties) ? config.faculties : [],
                selectedFilterPeriode: config.selectedFilterPeriode || '',
                detailBaseUrl: config.detailBaseUrl || '/spmi/fakultas',
                search: '',
                chartInstance: null,

                init() {
                    this.$nextTick(() => this.renderChart());
                },

                get filteredFaculties() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.faculties;
                    return this.faculties.filter((f) =>
                        String(f.fakultas_nama_resmi || '').toLowerCase().includes(q)
                        || String(f.fakultas_kode || '').toLowerCase().includes(q)
                    );
                },

                detailUrl(fakultasId) {
                    const base = this.detailBaseUrl + '/' + encodeURIComponent(fakultasId);
                    if (this.selectedFilterPeriode) {
                        return base + '?filter_periode=' + encodeURIComponent(this.selectedFilterPeriode);
                    }
                    return base;
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },

                formatPercent(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return num.toFixed(1).replace('.', ',') + '%';
                },

                renderChart() {
                    const canvas = document.getElementById('spmi-fakultas-chart');
                    if (!canvas || typeof Chart === 'undefined' || this.faculties.length === 0) return;

                    if (this.chartInstance) this.chartInstance.destroy();

                    this.chartInstance = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: this.faculties.map((f) => f.fakultas_nama_resmi || '-'),
                            datasets: [
                                {
                                    label: 'Melampaui Standar',
                                    data: this.faculties.map((f) => Number(f.melampaui_standar || 0)),
                                    backgroundColor: '#059669',
                                    borderRadius: 4,
                                },
                                {
                                    label: 'Sesuai Standar',
                                    data: this.faculties.map((f) => Number(f.sesuai_standar || 0)),
                                    backgroundColor: '#0071E3',
                                    borderRadius: 4,
                                },
                            ],
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'top',
                                    align: 'end',
                                    labels: {
                                        usePointStyle: true,
                                        pointStyle: 'circle',
                                        boxWidth: 8,
                                        color: '#1D1D1F',
                                        font: { size: 12 },
                                    },
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => ' ' + ctx.dataset.label + ': ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.x),
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    stacked: true,
                                    beginAtZero: true,
                                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                                    ticks: {
                                        color: '#6E6E73',
                                        font: { size: 11 },
                                        callback: (v) => new Intl.NumberFormat('id-ID').format(v),
                                    },
                                },
                                y: {
                                    stacked: true,
                                    grid: { display: false },
                                    ticks: {
                                        color: '#1D1D1F',
                                        font: { size: 11, weight: '500' },
                                    },
                                },
                            },
                        },
                    });
                },
            };
        }
    </script>
</x-layout>
