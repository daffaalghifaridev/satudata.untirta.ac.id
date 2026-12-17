<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';
        $fmtPct = static fn ($val) => $val !== null ? number_format((float) $val, 1, ',', '.') . '%' : '-';

        $cards = is_array($statistik['cards'] ?? null) ? $statistik['cards'] : [];
        $dalam = is_array($statistik['dalam'] ?? null) ? $statistik['dalam'] : null;
        $luar = is_array($statistik['luar'] ?? null) ? $statistik['luar'] : null;
        $tren = is_array($statistik['tren'] ?? null) ? $statistik['tren'] : null;

        $docCards = [
            [
                'label' => 'MoU',
                'desc' => 'Memorandum of Understanding',
                'total' => $cards['mou']['total'] ?? null,
                'aktif' => $cards['mou']['aktif'] ?? null,
                'pasif' => $cards['mou']['pasif'] ?? null,
            ],
            [
                'label' => 'PKS',
                'desc' => 'Perjanjian Kerja Sama',
                'total' => $cards['pks']['total'] ?? null,
                'aktif' => $cards['pks']['aktif'] ?? null,
                'pasif' => $cards['pks']['pasif'] ?? null,
            ],
            [
                'label' => 'IA',
                'desc' => 'Implementation Arrangement',
                'total' => $cards['ia']['total'] ?? null,
                'aktif' => $cards['ia']['aktif'] ?? null,
                'pasif' => $cards['ia']['pasif'] ?? null,
            ],
        ];

        $refreshUrl = route('kerjasama.index', ['refresh' => 1]);
    @endphp

    <div
        x-data="kerjasamaPage({
            dalam: @js($dalam),
            luar: @js($luar),
            tren: @js($tren),
            klasifikasiRows: @js($klasifikasiRows),
        })"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        SIKERMA: Statistik Kerjasama
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Ringkasan dokumen MoU, PKS, IA, Laporan, distribusi dalam dan luar negeri, tren tahunan, serta klasifikasi mitra UNTIRTA.
                    </p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <a
                        href="{{ $refreshUrl }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-[#0071E3] px-4 py-2 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                    >
                        <i class="fa-solid fa-rotate text-[11px]"></i>
                        <span>Muat Ulang Data</span>
                    </a>
                </div>
            </div>

            @if(!empty($statistik['updated_at']))
                <div class="pt-3 border-t border-black/[0.05] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E6E73]">
                    <span>
                        Pembaruan terakhir SIKERMA:
                        <strong class="text-[#1D1D1F] tabular-nums">{{ $statistik['updated_at'] }}</strong>
                    </span>
                    <span class="font-medium text-[#1D1D1F]">Sumber: SIKERMA UNTIRTA</span>
                </div>
            @endif
        </div>

        {{-- Error Banner --}}
        @if(!empty($error))
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-amber-900 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex items-start gap-3 flex-1 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div class="text-xs sm:text-sm">
                        <p class="font-semibold">Data statistik kerjasama dari API SIKERMA belum dapat dimuat.</p>
                        <p class="text-amber-800 mt-0.5">{{ $error }}</p>
                    </div>
                </div>
                <a
                    href="{{ $refreshUrl }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-amber-200 hover:bg-amber-300 text-amber-950 text-xs font-semibold transition-colors shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-1"
                >
                    Coba Lagi
                </a>
            </div>
        @endif

        {{-- Hierarki Ringkasan KPI: Total + Proporsi (4 col) & Rincian Dokumen (8 col) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Total Kerjasama & Proporsi Dalam/Luar Negeri --}}
            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.08] p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Total Dokumen Kerjasama</span>
                    <h2 class="text-3xl sm:text-4xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($statistik['total'] ?? null) }}
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-1">
                        Akumulasi seluruh dokumen kerjasama tercatat di SIKERMA
                    </p>
                </div>

                @if($dalam !== null || $luar !== null)
                    @php
                        $pctDalam = isset($dalam['persen']) ? min(100, max(0, (float) $dalam['persen'])) : 0;
                    @endphp
                    <div class="space-y-2.5 pt-4 border-t border-black/[0.06]">
                        <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                            <div
                                class="h-full bg-[#141b3d]"
                                style="width: {{ $pctDalam }}%;"
                                title="Dalam Negeri: {{ $fmtPct($dalam['persen'] ?? null) }}"
                            ></div>
                            <div
                                class="h-full bg-[#7b3fe4] flex-1"
                                title="Luar Negeri: {{ $fmtPct($luar['persen'] ?? null) }}"
                            ></div>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-xs tabular-nums">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#141b3d] shrink-0" aria-hidden="true"></span>
                                <span class="text-[#6E6E73]">Dalam:</span>
                                <strong class="text-[#1D1D1F]">{{ $fmtNum($dalam['total'] ?? null) }}</strong>
                                <span class="text-[#6E6E73]">({{ $fmtPct($dalam['persen'] ?? null) }})</span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs tabular-nums">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#7b3fe4] shrink-0" aria-hidden="true"></span>
                                <span class="text-[#6E6E73]">Luar:</span>
                                <strong class="text-[#1D1D1F]">{{ $fmtNum($luar['total'] ?? null) }}</strong>
                                <span class="text-[#6E6E73]">({{ $fmtPct($luar['persen'] ?? null) }})</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Rincian MoU, PKS, IA, Laporan --}}
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($docCards as $card)
                    <div class="bg-white rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="text-sm font-semibold text-[#1D1D1F]">{{ $card['label'] }}</span>
                                <p class="text-[11px] text-[#6E6E73] mt-0.5">{{ $card['desc'] }}</p>
                            </div>
                            <span class="text-2xl font-semibold text-[#1D1D1F] tracking-tight tabular-nums">
                                {{ $fmtNum($card['total']) }}
                            </span>
                        </div>

                        <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between gap-3 text-xs tabular-nums">
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-medium text-emerald-800">
                                Aktif: <strong>{{ $fmtNum($card['aktif']) }}</strong>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1 font-medium text-slate-700">
                                Pasif: <strong>{{ $fmtNum($card['pasif']) }}</strong>
                            </span>
                        </div>
                    </div>
                @endforeach

                <div class="bg-[#FAFAFB] rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-sm font-semibold text-[#1D1D1F]">Laporan</span>
                            <p class="text-[11px] text-[#6E6E73] mt-0.5">Laporan pelaksanaan kerjasama</p>
                        </div>
                        <span class="text-2xl font-semibold text-[#1D1D1F] tracking-tight tabular-nums">
                            {{ $fmtNum($cards['laporan'] ?? null) }}
                        </span>
                    </div>

                    <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73]">
                        <span>Dokumen pelaporan</span>
                        <strong class="text-[#1D1D1F]">Tercatat</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tren Kerjasama Tahunan --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-black/[0.06]">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Tren Dokumen Kerjasama per Tahun
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Perkembangan jumlah MoU, PKS, dan IA dari tahun ke tahun
                    </p>
                </div>
                @if(!empty($tren['proyeksiTerakhir']))
                    <span class="text-[11px] font-medium text-[#6E6E73]">
                        * Tahun terakhir merupakan data berjalan / proyeksi
                    </span>
                @endif
            </div>

            @if(is_array($tren) && !empty($tren['labels']) && !empty($tren['series']))
                <div class="relative w-full mt-5" style="height: 300px;">
                    <canvas id="kerjasama-tren-chart"></canvas>
                </div>
            @else
                <div class="py-12 text-center text-xs text-[#6E6E73]">
                    <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                    <p>Data tren tahunan belum tersedia.</p>
                </div>
            @endif
        </div>

        {{-- Distribusi Dalam Negeri vs Luar Negeri --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Dalam Negeri --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col gap-5">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-black/[0.06]">
                    <div>
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Kerjasama Dalam Negeri
                        </h2>
                        <p class="text-xs text-[#6E6E73] mt-0.5">
                            Proporsi jenis dokumen kerjasama nasional
                        </p>
                    </div>
                    <div class="text-right tabular-nums shrink-0">
                        <strong class="block text-lg font-semibold text-[#1D1D1F]">{{ $fmtNum($dalam['total'] ?? null) }}</strong>
                        <span class="text-xs text-[#6E6E73]">{{ $fmtPct($dalam['persen'] ?? null) }} dari total</span>
                    </div>
                </div>

                @if(is_array($dalam) && !empty($dalam['labels']))
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                        <div class="sm:col-span-5 relative mx-auto w-full max-w-[190px]" style="height: 190px;">
                            <canvas id="kerjasama-dalam-chart"></canvas>
                        </div>
                        <div class="sm:col-span-7 divide-y divide-black/[0.05]">
                            @foreach($dalam['labels'] as $i => $lbl)
                                <div class="py-2 flex items-center justify-between gap-3 text-xs sm:text-sm tabular-nums">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span
                                            class="w-2.5 h-2.5 rounded-full shrink-0"
                                            style="background-color: {{ $dalam['colors'][$i] ?? '#64748b' }};"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="text-[#1D1D1F] font-medium truncate">{{ $lbl }}</span>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <span class="text-xs text-[#6E6E73]">{{ $fmtPct($dalam['values'][$i] ?? null) }}</span>
                                        <strong class="text-[#1D1D1F] min-w-[48px] text-right">{{ $fmtNum($dalam['counts'][$i] ?? null) }}</strong>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="py-10 text-center text-xs text-[#6E6E73]">
                        Data kerjasama dalam negeri belum tersedia.
                    </div>
                @endif
            </div>

            {{-- Luar Negeri --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col gap-5">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-black/[0.06]">
                    <div>
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Kerjasama Luar Negeri
                        </h2>
                        <p class="text-xs text-[#6E6E73] mt-0.5">
                            Proporsi jenis dokumen kerjasama internasional
                        </p>
                    </div>
                    <div class="text-right tabular-nums shrink-0">
                        <strong class="block text-lg font-semibold text-[#1D1D1F]">{{ $fmtNum($luar['total'] ?? null) }}</strong>
                        <span class="text-xs text-[#6E6E73]">{{ $fmtPct($luar['persen'] ?? null) }} dari total</span>
                    </div>
                </div>

                @if(is_array($luar) && !empty($luar['labels']))
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                        <div class="sm:col-span-5 relative mx-auto w-full max-w-[190px]" style="height: 190px;">
                            <canvas id="kerjasama-luar-chart"></canvas>
                        </div>
                        <div class="sm:col-span-7 divide-y divide-black/[0.05]">
                            @foreach($luar['labels'] as $i => $lbl)
                                <div class="py-2 flex items-center justify-between gap-3 text-xs sm:text-sm tabular-nums">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span
                                            class="w-2.5 h-2.5 rounded-full shrink-0"
                                            style="background-color: {{ $luar['colors'][$i] ?? '#64748b' }};"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="text-[#1D1D1F] font-medium truncate">{{ $lbl }}</span>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <span class="text-xs text-[#6E6E73]">{{ $fmtPct($luar['values'][$i] ?? null) }}</span>
                                        <strong class="text-[#1D1D1F] min-w-[48px] text-right">{{ $fmtNum($luar['counts'][$i] ?? null) }}</strong>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="py-10 text-center text-xs text-[#6E6E73]">
                        Data kerjasama luar negeri belum tersedia.
                    </div>
                @endif
            </div>
        </div>

        {{-- Klasifikasi Mitra Kerjasama --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-4 border-b border-black/[0.06]">
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Klasifikasi Mitra Kerjasama
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Jumlah kerjasama berdasarkan kategori lembaga atau institusi mitra
                    </p>
                </div>

                @if(!empty($klasifikasiRows))
                    <div class="relative w-full mt-5" style="height: 440px;">
                        <canvas id="kerjasama-klasifikasi-chart"></canvas>
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center py-12 text-center text-xs text-[#6E6E73]">
                        <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                        <p>Data klasifikasi mitra belum tersedia.</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-3 border-b border-black/[0.06] flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Daftar Klasifikasi
                        </h2>
                        <span class="text-xs text-[#6E6E73] tabular-nums" x-text="filteredKlasifikasi.length + ' kategori'"></span>
                    </div>

                    <div class="relative">
                        <label for="kerjasama-search-klasifikasi" class="sr-only">Cari klasifikasi mitra</label>
                        <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="kerjasama-search-klasifikasi"
                            type="search"
                            x-model="klasifikasiSearch"
                            placeholder="Cari klasifikasi mitra..."
                            class="min-h-[44px] w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 py-2 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                    </div>
                </div>

                @if(empty($klasifikasiRows))
                    <div class="flex-1 flex items-center justify-center py-10 text-xs text-[#6E6E73]">
                        Tidak ada data klasifikasi mitra.
                    </div>
                @else
                    <div class="mt-2 max-h-[400px] overflow-y-auto divide-y divide-black/[0.05] pr-1">
                        <template x-for="(row, idx) in filteredKlasifikasi" :key="row.label + '-' + idx">
                            <div class="py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <span
                                        class="w-2.5 h-2.5 rounded-full shrink-0 mt-1"
                                        :style="'background-color: ' + row.color"
                                        aria-hidden="true"
                                    ></span>
                                    <span class="text-[#1D1D1F] leading-snug" x-text="row.label"></span>
                                </div>
                                <strong class="text-[#1D1D1F] tabular-nums shrink-0" x-text="formatNumber(row.value)"></strong>
                            </div>
                        </template>
                        <div
                            x-show="filteredKlasifikasi.length === 0"
                            class="py-8 text-center text-xs text-[#6E6E73]"
                            style="display: none;"
                        >
                            Tidak ada klasifikasi yang cocok.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        function kerjasamaPage(config) {
            return {
                dalam: config.dalam || null,
                luar: config.luar || null,
                tren: config.tren || null,
                klasifikasiRows: Array.isArray(config.klasifikasiRows) ? config.klasifikasiRows : [],
                klasifikasiSearch: '',
                charts: {},

                init() {
                    this.$nextTick(() => {
                        this.renderTrenChart();
                        this.renderDoughnut('kerjasama-dalam-chart', this.dalam);
                        this.renderDoughnut('kerjasama-luar-chart', this.luar);
                        this.renderKlasifikasiChart();
                    });
                },

                get filteredKlasifikasi() {
                    const q = this.klasifikasiSearch.trim().toLowerCase();
                    if (!q) return this.klasifikasiRows;
                    return this.klasifikasiRows.filter((row) =>
                        String(row.label || '').toLowerCase().includes(q)
                    );
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },

                renderTrenChart() {
                    const canvas = document.getElementById('kerjasama-tren-chart');
                    if (!canvas || typeof Chart === 'undefined' || !this.tren || !Array.isArray(this.tren.series)) return;

                    if (this.charts.tren) this.charts.tren.destroy();

                    this.charts.tren = new Chart(canvas.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: this.tren.labels || [],
                            datasets: this.tren.series.map((s) => ({
                                label: s.label || '-',
                                data: Array.isArray(s.data) ? s.data : [],
                                borderColor: s.color || '#0071E3',
                                backgroundColor: s.color || '#0071E3',
                                borderWidth: 2.5,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.25,
                                fill: false,
                            })),
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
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
                                        label: (ctx) => ' ' + ctx.dataset.label + ': ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.y),
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: { color: '#6E6E73', font: { size: 12 } },
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                                    ticks: {
                                        color: '#6E6E73',
                                        font: { size: 11 },
                                        callback: (v) => new Intl.NumberFormat('id-ID').format(v),
                                    },
                                },
                            },
                        },
                    });
                },

                renderDoughnut(canvasId, source) {
                    const canvas = document.getElementById(canvasId);
                    if (!canvas || typeof Chart === 'undefined' || !source || !Array.isArray(source.labels)) return;

                    if (this.charts[canvasId]) this.charts[canvasId].destroy();

                    this.charts[canvasId] = new Chart(canvas.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: source.labels,
                            datasets: [{
                                data: Array.isArray(source.counts) ? source.counts : [],
                                backgroundColor: Array.isArray(source.colors) ? source.colors : '#0071E3',
                                borderWidth: 2,
                                borderColor: '#ffffff',
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '64%',
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => {
                                            const pct = Array.isArray(source.values) ? source.values[ctx.dataIndex] : null;
                                            const countStr = new Intl.NumberFormat('id-ID').format(ctx.parsed);
                                            return ' ' + ctx.label + ': ' + countStr + (pct !== null ? ' (' + pct + '%)' : '');
                                        },
                                    },
                                },
                            },
                        },
                    });
                },

                renderKlasifikasiChart() {
                    const canvas = document.getElementById('kerjasama-klasifikasi-chart');
                    if (!canvas || typeof Chart === 'undefined' || this.klasifikasiRows.length === 0) return;

                    if (this.charts.klasifikasi) this.charts.klasifikasi.destroy();

                    const truncate = (str, max) => str.length > max ? str.slice(0, max - 1) + '...' : str;

                    this.charts.klasifikasi = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: this.klasifikasiRows.map((r) => truncate(r.label, 36)),
                            datasets: [{
                                label: 'Jumlah Kerjasama',
                                data: this.klasifikasiRows.map((r) => r.value),
                                backgroundColor: this.klasifikasiRows.map((r) => r.color),
                                borderRadius: 5,
                                barThickness: 18,
                            }],
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        title: (items) => {
                                            const idx = items[0]?.dataIndex ?? 0;
                                            return this.klasifikasiRows[idx]?.label || '';
                                        },
                                        label: (ctx) => ' ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.x) + ' dokumen',
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                                    ticks: {
                                        color: '#6E6E73',
                                        font: { size: 11 },
                                        callback: (v) => new Intl.NumberFormat('id-ID').format(v),
                                    },
                                },
                                y: {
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
