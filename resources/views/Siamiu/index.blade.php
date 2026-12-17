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
    @endphp

    <div
        x-data="siamiuIndexPage({
            faculties: @js($faculties),
            selectedFilterAudit: @js($selectedFilterAudit),
            statItems: @js($statItems),
            detailBaseUrl: @js(url('/siamiu/fakultas')),
        })"
        class="space-y-6"
    >
        {{-- Header & Filter Siklus Audit --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        SIAMIU: Audit Mutu Internal
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Statistik temuan audit dan keterisian laporan program studi per fakultas dari SIAMIU UNTIRTA.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 shrink-0">
                    <form method="GET" action="{{ route('siamiu.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                        <label for="siamiu-filter-audit" class="sr-only">Pilih Siklus Audit</label>
                        <select
                            id="siamiu-filter-audit"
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
                        href="{{ route('siamiu.index', array_filter(['filter_audit' => $selectedFilterAudit, 'refresh' => 1])) }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-[#0071E3] px-4 py-2 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                    >
                        <i class="fa-solid fa-rotate text-[11px]"></i>
                        <span>Muat Ulang Data</span>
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
                        <p class="font-semibold">Sebagian data dari API SIAMIU belum dapat dimuat.</p>
                        <p class="text-amber-800 mt-0.5">
                            Endpoint terdampak: {{ implode(', ', array_keys($errors)) }}.
                        </p>
                    </div>
                </div>
                <a
                    href="{{ route('siamiu.index', array_filter(['filter_audit' => $selectedFilterAudit, 'refresh' => 1])) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-amber-200 hover:bg-amber-300 text-amber-950 text-xs font-semibold transition-colors shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-1"
                >
                    Coba Lagi
                </a>
            </div>
        @endif

        {{-- Ringkasan KPI: Asimetris mengikuti hierarki data --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.08] p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-[#6E6E73]">Total Evaluasi &amp; Temuan</span>
                        <h2 class="text-3xl sm:text-4xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                            {{ $fmtNum($kpi['total_temuan']) }}
                        </h2>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-medium text-[#6E6E73]">KTS Mayor</span>
                        <p class="text-xl sm:text-2xl font-semibold text-rose-700 mt-1.5 tabular-nums">
                            {{ is_array($statistics) ? $fmtNum($statistics['kts_mayor'] ?? null) : '-' }}
                        </p>
                    </div>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>
                        KTS Minor:
                        <strong class="text-amber-700">{{ is_array($statistics) ? $fmtNum($statistics['kts_minor'] ?? null) : '-' }}</strong>
                    </span>
                    <span>
                        Observasi (OB):
                        <strong class="text-[#1D1D1F]">{{ is_array($statistics) ? $fmtNum($statistics['ob'] ?? null) : '-' }}</strong>
                    </span>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Program Studi Mengisi</span>
                    <h2 class="text-2xl sm:text-3xl font-semibold text-emerald-700 mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['prodi_mengisi']) }}
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-1 tabular-nums">
                        Dari {{ $fmtNum($kpi['total_prodi']) }} program studi terdaftar pada siklus ini
                    </p>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Belum mengisi</span>
                    <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['prodi_belum_mengisi']) }} prodi</strong>
                </div>
            </div>

            <div class="lg:col-span-3 bg-[#FAFAFB] rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Fakultas &amp; Unit</span>
                    <h2 class="text-2xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['total_fakultas']) }}
                    </h2>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73]">
                    <span>Sumber data</span>
                    <strong class="text-[#1D1D1F]">SIAMIU</strong>
                </div>
            </div>
        </div>

        {{-- Distribusi Temuan Audit --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-black/[0.06]">
                    <div>
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Distribusi Temuan Audit
                        </h2>
                        <p class="text-xs text-[#6E6E73] mt-0.5">
                            Jumlah masing-masing kategori hasil audit pada siklus terpilih
                        </p>
                    </div>
                </div>

                @if(is_array($statistics))
                    <div class="relative w-full mt-5" style="height: 260px;">
                        <canvas id="siamiu-statistics-chart"></canvas>
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center py-12 text-center text-xs text-[#6E6E73]">
                        <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                        <p>Data statistik temuan tidak tersedia untuk siklus ini.</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-4 border-b border-black/[0.06]">
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Rincian Kategori Temuan
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Angka aktual dari SIAMIU berdasarkan kategori penilaian
                    </p>
                </div>

                <div class="divide-y divide-black/[0.05] mt-2 flex-1">
                    @foreach($statItems as $stat)
                        @php
                            $pct = ($kpi['total_temuan'] && $stat['value'] !== null)
                                ? round(($stat['value'] / $kpi['total_temuan']) * 100, 1)
                                : null;
                        @endphp
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="inline-block w-2.5 h-2.5 rounded-full shrink-0"
                                    style="background-color: {{ $stat['color'] }};"
                                    aria-hidden="true"
                                ></span>
                                <span class="text-xs sm:text-sm font-medium text-[#1D1D1F] truncate">
                                    {{ $stat['label'] }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0 tabular-nums">
                                <span class="text-xs text-[#6E6E73]">
                                    {{ $pct !== null ? $pct . '%' : '-' }}
                                </span>
                                <span class="inline-flex items-center justify-center min-w-[64px] rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $stat['badge'] }}">
                                    {{ $fmtNum($stat['value']) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Daftar Fakultas & Keterisian Prodi --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Keterisian Audit per Fakultas &amp; Unit
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Pilih fakultas untuk membuka halaman detail statistik temuan dan kelengkapan laporan per program studi.
                    </p>
                </div>

                <div class="relative w-full sm:w-64">
                    <label for="siamiu-search-faculty" class="sr-only">Cari fakultas atau unit</label>
                    <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        id="siamiu-search-faculty"
                        type="search"
                        x-model="search"
                        placeholder="Cari fakultas atau unit..."
                        class="min-h-[44px] w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 py-2 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                    >
                </div>
            </div>

            @if(empty($faculties))
                <div class="px-5 py-12 text-center text-xs sm:text-sm text-[#6E6E73]">
                    <i class="fa-regular fa-building text-2xl text-slate-400 mb-2"></i>
                    <p>Belum ada data fakultas untuk siklus audit ini.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                <th class="py-3 px-5">Fakultas / Unit</th>
                                <th class="py-3 px-4 text-right">Jumlah Prodi</th>
                                <th class="py-3 px-4 text-right">Prodi Mengisi</th>
                                <th class="py-3 px-4 text-right">Belum Mengisi</th>
                                <th class="py-3 px-4 w-48">Keterisian</th>
                                <th class="py-3 px-5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05] text-sm">
                            <template x-for="f in filteredFaculties" :key="f.fakultas_id">
                                <tr class="hover:bg-[#FAFAFB] transition-colors">
                                    <td class="py-3.5 px-5">
                                        <div class="flex items-center gap-2.5">
                                            <span
                                                class="inline-flex items-center justify-center min-w-[52px] rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[11px] font-semibold text-[#1D1D1F]"
                                                x-text="f.fakultas_nama_singkat || '-'"
                                            ></span>
                                            <div class="min-w-0">
                                                <p class="font-medium text-[#1D1D1F] truncate" x-text="f.fakultas_nama_resmi || '-'"></p>
                                                <p
                                                    x-show="f.fakultas_kode"
                                                    class="text-[11px] text-[#6E6E73] tabular-nums"
                                                    x-text="'Kode: ' + f.fakultas_kode"
                                                ></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium text-[#1D1D1F] tabular-nums" x-text="formatNumber(f.majors_count)"></td>
                                    <td class="py-3.5 px-4 text-right font-medium text-emerald-700 tabular-nums" x-text="f.chart ? formatNumber(f.chart.prodi_mengisi) : '-'"></td>
                                    <td class="py-3.5 px-4 text-right font-medium tabular-nums" :class="(f.chart && f.chart.prodi_belum_mengisi > 0) ? 'text-amber-700' : 'text-[#6E6E73]'" x-text="f.chart ? formatNumber(f.chart.prodi_belum_mengisi) : '-'"></td>
                                    <td class="py-3.5 px-4">
                                        <template x-if="f.chart && (Number(f.chart.prodi_mengisi) + Number(f.chart.prodi_belum_mengisi)) > 0">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                                    <div
                                                        class="h-full rounded-full bg-emerald-600"
                                                        :style="'width: ' + completionPercent(f) + '%'"
                                                    ></div>
                                                </div>
                                                <span class="text-xs font-medium text-[#1D1D1F] tabular-nums w-10 text-right" x-text="completionPercent(f) + '%'"></span>
                                            </div>
                                        </template>
                                        <template x-if="!f.chart || (Number(f.chart.prodi_mengisi) + Number(f.chart.prodi_belum_mengisi)) === 0">
                                            <span class="text-xs text-[#6E6E73]">-</span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-5 text-right">
                                        <a
                                            :href="detailUrl(f.fakultas_id)"
                                            class="inline-flex items-center justify-center min-h-[38px] rounded-xl border border-black/[0.1] bg-white px-3.5 py-1.5 text-xs font-medium text-[#0071E3] hover:bg-[#F5F5F7] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                                        >
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards (no horizontal overflow) --}}
                <div class="md:hidden divide-y divide-black/[0.06]">
                    <template x-for="f in filteredFaculties" :key="f.fakultas_id">
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <span
                                        class="inline-flex items-center rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[11px] font-semibold text-[#1D1D1F] mb-1"
                                        x-text="f.fakultas_nama_singkat || '-'"
                                    ></span>
                                    <h3 class="text-sm font-semibold text-[#1D1D1F]" x-text="f.fakultas_nama_resmi || '-'"></h3>
                                </div>
                                <a
                                    :href="detailUrl(f.fakultas_id)"
                                    class="inline-flex items-center justify-center min-h-[44px] rounded-xl border border-black/[0.1] bg-white px-3.5 py-2 text-xs font-medium text-[#0071E3] hover:bg-[#F5F5F7] shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                                >
                                    Detail
                                </a>
                            </div>

                            <div class="grid grid-cols-3 gap-2 text-xs tabular-nums">
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[11px] text-[#6E6E73]">Prodi</span>
                                    <strong class="text-[#1D1D1F]" x-text="formatNumber(f.majors_count)"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[11px] text-[#6E6E73]">Mengisi</span>
                                    <strong class="text-emerald-700" x-text="f.chart ? formatNumber(f.chart.prodi_mengisi) : '-'"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[11px] text-[#6E6E73]">Belum</span>
                                    <strong class="text-[#1D1D1F]" x-text="f.chart ? formatNumber(f.chart.prodi_belum_mengisi) : '-'"></strong>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div
                    x-show="filteredFaculties.length === 0"
                    class="px-5 py-10 text-center text-xs sm:text-sm text-[#6E6E73]"
                    style="display: none;"
                >
                    Tidak ada fakultas atau unit yang cocok dengan pencarian "<span x-text="search"></span>".
                </div>
            @endif
        </div>
    </div>

    <script>
        function siamiuIndexPage(config) {
            return {
                faculties: Array.isArray(config.faculties) ? config.faculties : [],
                selectedFilterAudit: config.selectedFilterAudit || '',
                statItems: Array.isArray(config.statItems) ? config.statItems : [],
                detailBaseUrl: config.detailBaseUrl || '/siamiu/fakultas',
                search: '',
                chartInstance: null,

                init() {
                    this.$nextTick(() => this.renderChart());
                },

                get filteredFaculties() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.faculties;
                    return this.faculties.filter((f) => {
                        const nama = String(f.fakultas_nama_resmi || '').toLowerCase();
                        const singkat = String(f.fakultas_nama_singkat || '').toLowerCase();
                        const kode = String(f.fakultas_kode || '').toLowerCase();
                        return nama.includes(q) || singkat.includes(q) || kode.includes(q);
                    });
                },

                detailUrl(fakultasId) {
                    const base = this.detailBaseUrl + '/' + encodeURIComponent(fakultasId);
                    if (this.selectedFilterAudit) {
                        return base + '?filter_audit=' + encodeURIComponent(this.selectedFilterAudit);
                    }
                    return base;
                },

                completionPercent(f) {
                    if (!f.chart) return 0;
                    const isi = Number(f.chart.prodi_mengisi || 0);
                    const belum = Number(f.chart.prodi_belum_mengisi || 0);
                    const total = isi + belum;
                    if (total <= 0) return 0;
                    return Math.round((isi / total) * 100);
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },

                renderChart() {
                    const canvas = document.getElementById('siamiu-statistics-chart');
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
                                barThickness: 22,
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
