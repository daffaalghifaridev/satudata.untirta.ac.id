<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';

        $statItems = [
            [
                'key' => 'tidak_ada_temuan',
                'label' => 'Tidak Ada Temuan',
                'value' => is_array($statistics) ? (int) ($statistics['tidak_ada_temuan'] ?? 0) : null,
                'color' => '#059669',
                'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            ],
            [
                'key' => 'temuan_positif',
                'label' => 'Temuan Positif',
                'value' => is_array($statistics) ? (int) ($statistics['temuan_positif'] ?? 0) : null,
                'color' => '#0284C7',
                'badge' => 'bg-sky-50 text-sky-800 border-sky-200',
            ],
            [
                'key' => 'ob',
                'label' => 'Observasi (OB)',
                'value' => is_array($statistics) ? (int) ($statistics['ob'] ?? 0) : null,
                'color' => '#6366F1',
                'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            ],
            [
                'key' => 'kts_minor',
                'label' => 'KTS Minor',
                'value' => is_array($statistics) ? (int) ($statistics['kts_minor'] ?? 0) : null,
                'color' => '#D97706',
                'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
            ],
            [
                'key' => 'kts_mayor',
                'label' => 'KTS Mayor',
                'value' => is_array($statistics) ? (int) ($statistics['kts_mayor'] ?? 0) : null,
                'color' => '#DC2626',
                'badge' => 'bg-rose-50 text-rose-800 border-rose-200',
            ],
        ];

        $backUrl = route('siamiu.index', array_filter(['filter_audit' => $selectedFilterAudit]));
        $refreshUrl = route('siamiu.fakultas.detail', array_filter([
            'fakultasId' => $fakultasId,
            'filter_audit' => $selectedFilterAudit,
            'refresh' => 1,
        ]));
    @endphp

    <div
        x-data="siamiuDetailPage({
            majors: @js($majors),
            statItems: @js($statItems),
        })"
        class="space-y-6"
    >
        {{-- Breadcrumb & Back Link --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#6E6E73]" aria-label="Breadcrumb">
                <a href="/" class="hover:text-[#1D1D1F] focus-visible:outline-hidden focus-visible:underline">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $backUrl }}" class="hover:text-[#1D1D1F] focus-visible:outline-hidden focus-visible:underline">Audit Mutu (SIAMIU)</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#1D1D1F]">{{ $faculty['fakultas_nama_resmi'] ?? 'Detail Fakultas' }}</span>
            </nav>

            <a
                href="{{ $backUrl }}"
                class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-0 text-[#0071E3] hover:underline font-medium text-xs self-start sm:self-auto focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] rounded-md"
            >
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                <span>Kembali ke Daftar Fakultas</span>
            </a>
        </div>

        {{-- Header Fakultas & Filter Siklus --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        @if(!empty($faculty['fakultas_nama_singkat']))
                            <span class="inline-flex items-center rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2.5 py-0.5 text-xs font-semibold text-[#1D1D1F]">
                                {{ $faculty['fakultas_nama_singkat'] }}
                            </span>
                        @endif
                        @if(!empty($faculty['fakultas_kode']))
                            <span class="text-xs text-[#6E6E73] tabular-nums">
                                Kode: {{ $faculty['fakultas_kode'] }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        {{ $faculty['fakultas_nama_resmi'] ?? 'Detail Fakultas' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Rincian temuan audit mutu internal dan kelengkapan laporan tiap program studi.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 shrink-0">
                    <form
                        method="GET"
                        action="{{ route('siamiu.fakultas.detail', ['fakultasId' => $fakultasId]) }}"
                        class="flex items-center gap-2 w-full sm:w-auto"
                    >
                        <label for="siamiu-detail-filter-audit" class="sr-only">Pilih Siklus Audit</label>
                        <select
                            id="siamiu-detail-filter-audit"
                            name="filter_audit"
                            onchange="this.form.submit()"
                            class="min-h-[44px] w-full sm:w-80 lg:w-96 rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                            @if(empty($filters))
                                <option value="">Siklus audit belum tersedia</option>
                            @else
                                @foreach($filters as $item)
                                    <option
                                        value="{{ $item['audit_id'] ?? '' }}"
                                        @selected(($item['audit_id'] ?? '') === $selectedFilterAudit)
                                    >
                                        {{ $item['label'] ?? ($item['audit_siklus_angka'] ?? '-') }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </form>

                    <a
                        href="{{ $refreshUrl }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-[#0071E3] px-4 py-2 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                    >
                        <i class="fa-solid fa-rotate text-[11px]"></i>
                        <span>Muat Ulang</span>
                    </a>
                </div>
            </div>

            @if(is_array($selectedFilter))
                <div class="pt-3 border-t border-black/[0.05] flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-[#6E6E73]">
                    <span>
                        Siklus: <strong class="text-[#1D1D1F]">{{ $selectedFilter['audit_siklus_angka'] ?? '-' }}</strong>
                    </span>
                    <span>
                        Tahun: <strong class="text-[#1D1D1F] tabular-nums">{{ $selectedFilter['audit_siklus'] ?? '-' }}</strong>
                    </span>
                    <span>
                        Semester: <strong class="text-[#1D1D1F] capitalize">{{ $selectedFilter['audit_semester'] ?? '-' }}</strong>
                    </span>
                    <span>
                        Metode: <strong class="text-[#1D1D1F] capitalize">{{ $selectedFilter['audit_metode'] ?? '-' }}</strong>
                    </span>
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
                        <p class="font-semibold">Sebagian data detail fakultas dari API SIAMIU belum dapat dimuat.</p>
                        <p class="text-amber-800 mt-0.5">
                            Endpoint terdampak: {{ implode(', ', array_keys($errors)) }}.
                        </p>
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

        {{-- Statistik Temuan Fakultas & Ringkasan Prodi --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="flex items-center justify-between gap-2 pb-4 border-b border-black/[0.06]">
                    <div>
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Statistik Temuan Fakultas
                        </h2>
                        <p class="text-xs text-[#6E6E73] mt-0.5">
                            Total evaluasi tercatat: <strong class="text-[#1D1D1F] tabular-nums">{{ $fmtNum($kpi['total_temuan']) }}</strong>
                        </p>
                    </div>
                </div>

                @if(is_array($statistics))
                    <div class="relative w-full mt-5" style="height: 240px;">
                        <canvas id="siamiu-detail-chart"></canvas>
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center py-12 text-center text-xs text-[#6E6E73]">
                        <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                        <p>Statistik temuan untuk fakultas ini tidak tersedia.</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight pb-4 border-b border-black/[0.06]">
                        Rincian Kategori &amp; Keterisian
                    </h2>

                    <div class="divide-y divide-black/[0.05] mt-1">
                        @foreach($statItems as $stat)
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span
                                        class="inline-block w-2.5 h-2.5 rounded-full shrink-0"
                                        style="background-color: {{ $stat['color'] }};"
                                        aria-hidden="true"
                                    ></span>
                                    <span class="text-xs sm:text-sm text-[#1D1D1F] truncate">{{ $stat['label'] }}</span>
                                </div>
                                <span class="inline-flex items-center justify-center min-w-[58px] rounded-lg border px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $stat['badge'] }}">
                                    {{ $fmtNum($stat['value']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2.5 pt-4 border-t border-black/[0.06] text-center tabular-nums">
                    <div class="rounded-xl bg-[#FAFAFB] border border-black/[0.05] p-3">
                        <span class="block text-[11px] text-[#6E6E73]">Total Prodi</span>
                        <strong class="text-lg font-semibold text-[#1D1D1F]">{{ $fmtNum($kpi['total_prodi']) }}</strong>
                    </div>
                    <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3">
                        <span class="block text-[11px] text-emerald-800">Lengkap</span>
                        <strong class="text-lg font-semibold text-emerald-800">{{ $fmtNum($kpi['prodi_lengkap']) }}</strong>
                    </div>
                    <div class="rounded-xl bg-amber-50/70 border border-amber-200/70 p-3">
                        <span class="block text-[11px] text-amber-800">Belum Lengkap</span>
                        <strong class="text-lg font-semibold text-amber-800">{{ $fmtNum($kpi['prodi_belum_lengkap']) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar Program Studi & Kelengkapan Laporan --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Kelengkapan Laporan Program Studi
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Jumlah dokumen laporan terisi dibandingkan total dokumen yang dipersyaratkan pada siklus terpilih.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <label for="siamiu-status-filter" class="sr-only">Filter status kelengkapan</label>
                    <select
                        id="siamiu-status-filter"
                        x-model="statusFilter"
                        class="min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                    >
                        <option value="all">Semua Status</option>
                        <option value="complete">Lengkap</option>
                        <option value="incomplete">Belum Lengkap</option>
                    </select>

                    <div class="relative w-full sm:w-60">
                        <label for="siamiu-search-major" class="sr-only">Cari program studi</label>
                        <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="siamiu-search-major"
                            type="search"
                            x-model="search"
                            placeholder="Cari program studi..."
                            class="min-h-[44px] w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 py-2 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                    </div>
                </div>
            </div>

            @if(empty($majors))
                <div class="px-5 py-12 text-center text-xs sm:text-sm text-[#6E6E73]">
                    <i class="fa-regular fa-folder-open text-2xl text-slate-400 mb-2"></i>
                    <p>Belum ada daftar program studi untuk fakultas ini pada siklus terpilih.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                <th class="py-3 px-5">Program Studi</th>
                                <th class="py-3 px-4 text-right">Laporan Terisi</th>
                                <th class="py-3 px-4 w-56">Progres</th>
                                <th class="py-3 px-5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05] text-sm">
                            <template x-for="m in filteredMajors" :key="m.prodi_id + '-' + (m.audit_prodi_id || '')">
                                <tr class="hover:bg-[#FAFAFB] transition-colors">
                                    <td class="py-3.5 px-5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="font-medium text-[#1D1D1F]" x-text="m.prodi_nama_resmi || '-'"></span>
                                            <span
                                                x-show="m.prodi_nama_singkat"
                                                class="inline-flex items-center rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[11px] font-medium text-[#6E6E73]"
                                                x-text="m.prodi_nama_singkat"
                                            ></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium text-[#1D1D1F] tabular-nums">
                                        <span x-text="formatNumber(m.laporan_terisi)"></span>
                                        <span class="text-[#6E6E73]"> / </span>
                                        <span x-text="formatNumber(m.laporan_total)"></span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <template x-if="Number(m.laporan_total || 0) > 0">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                                    <div
                                                        class="h-full rounded-full"
                                                        :class="isComplete(m) ? 'bg-emerald-600' : 'bg-amber-500'"
                                                        :style="'width: ' + progressPercent(m) + '%'"
                                                    ></div>
                                                </div>
                                                <span class="text-xs font-medium text-[#1D1D1F] tabular-nums w-10 text-right" x-text="progressPercent(m) + '%'"></span>
                                            </div>
                                        </template>
                                        <template x-if="Number(m.laporan_total || 0) <= 0">
                                            <span class="text-xs text-[#6E6E73]">-</span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-5 text-right">
                                        <span
                                            class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-medium"
                                            :class="statusClass(m)"
                                            x-text="statusLabel(m)"
                                        ></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-black/[0.06]">
                    <template x-for="m in filteredMajors" :key="m.prodi_id + '-' + (m.audit_prodi_id || '')">
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-[#1D1D1F]" x-text="m.prodi_nama_resmi || '-'"></h3>
                                    <p
                                        x-show="m.prodi_nama_singkat"
                                        class="text-xs text-[#6E6E73] mt-0.5"
                                        x-text="m.prodi_nama_singkat"
                                    ></p>
                                </div>
                                <span
                                    class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-medium shrink-0"
                                    :class="statusClass(m)"
                                    x-text="statusLabel(m)"
                                ></span>
                            </div>

                            <div class="flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                                <span>Laporan terisi</span>
                                <strong class="text-[#1D1D1F]">
                                    <span x-text="formatNumber(m.laporan_terisi)"></span> / <span x-text="formatNumber(m.laporan_total)"></span>
                                    <template x-if="Number(m.laporan_total || 0) > 0">
                                        <span class="text-[#6E6E73] font-normal" x-text="'(' + progressPercent(m) + '%)'"></span>
                                    </template>
                                </strong>
                            </div>

                            <template x-if="Number(m.laporan_total || 0) > 0">
                                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full"
                                        :class="isComplete(m) ? 'bg-emerald-600' : 'bg-amber-500'"
                                        :style="'width: ' + progressPercent(m) + '%'"
                                    ></div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <div
                    x-show="filteredMajors.length === 0"
                    class="px-5 py-10 text-center text-xs sm:text-sm text-[#6E6E73]"
                    style="display: none;"
                >
                    Tidak ada program studi yang sesuai dengan filter.
                </div>
            @endif
        </div>
    </div>

    <script>
        function siamiuDetailPage(config) {
            return {
                majors: Array.isArray(config.majors) ? config.majors : [],
                statItems: Array.isArray(config.statItems) ? config.statItems : [],
                search: '',
                statusFilter: 'all',
                chartInstance: null,

                init() {
                    this.$nextTick(() => this.renderChart());
                },

                isComplete(m) {
                    const total = Number(m.laporan_total || 0);
                    const terisi = Number(m.laporan_terisi || 0);
                    return total > 0 && terisi >= total;
                },

                progressPercent(m) {
                    const total = Number(m.laporan_total || 0);
                    const terisi = Number(m.laporan_terisi || 0);
                    if (total <= 0) return 0;
                    return Math.min(100, Math.round((terisi / total) * 100));
                },

                statusLabel(m) {
                    const total = Number(m.laporan_total || 0);
                    if (total <= 0) return '-';
                    return this.isComplete(m) ? 'Lengkap' : 'Belum Lengkap';
                },

                statusClass(m) {
                    const total = Number(m.laporan_total || 0);
                    if (total <= 0) return 'bg-slate-100 text-slate-700 border-slate-200';
                    return this.isComplete(m)
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                        : 'bg-amber-50 text-amber-800 border-amber-200';
                },

                get filteredMajors() {
                    const q = this.search.trim().toLowerCase();
                    return this.majors.filter((m) => {
                        if (this.statusFilter === 'complete' && !this.isComplete(m)) return false;
                        if (this.statusFilter === 'incomplete' && (this.isComplete(m) || Number(m.laporan_total || 0) <= 0)) return false;
                        if (!q) return true;
                        const nama = String(m.prodi_nama_resmi || '').toLowerCase();
                        const singkat = String(m.prodi_nama_singkat || '').toLowerCase();
                        return nama.includes(q) || singkat.includes(q);
                    });
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },

                renderChart() {
                    const canvas = document.getElementById('siamiu-detail-chart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    const hasData = this.statItems.some((item) => item.value !== null);
                    if (!hasData) return;

                    if (this.chartInstance) {
                        this.chartInstance.destroy();
                    }

                    this.chartInstance = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: this.statItems.map((i) => i.label),
                            datasets: [{
                                label: 'Jumlah',
                                data: this.statItems.map((i) => i.value ?? 0),
                                backgroundColor: this.statItems.map((i) => i.color),
                                borderRadius: 6,
                                barThickness: 20,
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
                                        label: (ctx) => ' ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.x),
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
                                        font: { size: 12, weight: '500' },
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
