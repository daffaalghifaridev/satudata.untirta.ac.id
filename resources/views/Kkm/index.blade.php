<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';

        $statusBadge = static function (?string $status): string {
            return match (strtolower((string) $status)) {
                'aktif' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'tidak aktif' => 'bg-slate-100 text-slate-700 border-slate-200',
                default => 'bg-slate-100 text-slate-700 border-slate-200',
            };
        };

        $refreshUrl = route('kkm.index', array_filter([
            'filter_periode' => $selectedFilterPeriode,
            'refresh' => 1,
        ]));
    @endphp

    <div
        x-data="kkmIndexPage({
            mahasiswaPerFakultas: @js($mahasiswaPerFakultas),
            jenisKkm: @js($jenisKkm),
            selectedFilterPeriode: @js($selectedFilterPeriode),
            detailBaseUrl: @js(url('/kkm/jenis')),
        })"
        class="space-y-6"
    >
        {{-- Header & Filter Periode --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        KKM: Kuliah Kerja Mahasiswa
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Statistik peserta, dosen pembimbing, sebaran mahasiswa per fakultas, dan daftar jenis KKM UNTIRTA.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 shrink-0">
                    <form method="GET" action="{{ route('kkm.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                        <label for="kkm-filter-periode" class="sr-only">Pilih Periode KKM</label>
                        <select
                            id="kkm-filter-periode"
                            name="filter_periode"
                            onchange="this.form.submit()"
                            class="min-h-[44px] w-full sm:w-72 lg:w-80 rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                            @if(empty($filters))
                                <option value="">Periode KKM belum tersedia</option>
                            @else
                                @foreach($filters as $item)
                                    <option
                                        value="{{ $item['periode_id'] ?? '' }}"
                                        @selected(($item['periode_id'] ?? '') === $selectedFilterPeriode)
                                    >
                                        {{ $item['label'] ?? ($item['periode_nama'] ?? '-') }}
                                        @if(!empty($item['periode_status']))
                                            ({{ ucfirst($item['periode_status']) }})
                                        @endif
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
                        <span>Muat Ulang Data</span>
                    </a>
                </div>
            </div>

            @if(is_array($selectedFilter))
                <div class="pt-3 border-t border-black/[0.05] flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-[#6E6E73]">
                    <span>
                        Periode: <strong class="text-[#1D1D1F]">{{ $selectedFilter['periode_nama'] ?? '-' }}</strong>
                    </span>
                    <span class="tabular-nums">
                        Rentang: <strong class="text-[#1D1D1F]">{{ $selectedFilter['periode_awal'] ?? '-' }}</strong> s.d. <strong class="text-[#1D1D1F]">{{ $selectedFilter['periode_akhir'] ?? '-' }}</strong>
                    </span>
                    <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium capitalize {{ $statusBadge($selectedFilter['periode_status'] ?? null) }}">
                        {{ $selectedFilter['periode_status'] ?? '-' }}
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
                        <p class="font-semibold">Sebagian data dari API KKM belum dapat dimuat.</p>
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

        {{-- Ringkasan KPI Asimetris --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.08] p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-[#6E6E73]">Total Mahasiswa KKM</span>
                        <h2 class="text-3xl sm:text-4xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                            {{ is_array($statistics) ? $fmtNum($statistics['mahasiswa'] ?? null) : '-' }}
                        </h2>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-medium text-[#6E6E73]">Kelompok KKM</span>
                        <p class="text-xl sm:text-2xl font-semibold text-[#0071E3] mt-1.5 tabular-nums">
                            {{ is_array($statistics) ? $fmtNum($statistics['kelompok_kkm'] ?? null) : '-' }}
                        </p>
                    </div>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Total peserta terdaftar pada periode terpilih</span>
                    <strong class="text-[#1D1D1F]">KKM UNTIRTA</strong>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Dosen Pembimbing</span>
                    <h2 class="text-2xl sm:text-3xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                        {{ is_array($statistics) ? $fmtNum($statistics['dosen_pembimbing'] ?? null) : '-' }}
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-1">
                        Dosen pembimbing lapangan pada periode terpilih
                    </p>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Kelompok aktif</span>
                    <strong class="text-[#1D1D1F]">{{ is_array($statistics) ? $fmtNum($statistics['kelompok_kkm'] ?? null) : '-' }} kelompok</strong>
                </div>
            </div>

            <div class="lg:col-span-3 bg-[#FAFAFB] rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Jenis KKM</span>
                    <h2 class="text-2xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                        {{ is_array($statistics) ? $fmtNum($statistics['jenis_kkm'] ?? null) : '-' }}
                    </h2>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73]">
                    <span>Skema program</span>
                    <strong class="text-[#1D1D1F]">Periode aktif</strong>
                </div>
            </div>
        </div>

        {{-- Sebaran Mahasiswa per Fakultas --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-4 border-b border-black/[0.06]">
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Sebaran Mahasiswa per Fakultas (10 Teratas)
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Jumlah mahasiswa peserta KKM berdasarkan data fakultas dari API KKM
                    </p>
                </div>

                @if(!empty($mahasiswaPerFakultas))
                    <div class="relative w-full mt-5" style="height: 300px;">
                        <canvas id="kkm-fakultas-chart"></canvas>
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center py-12 text-center text-xs text-[#6E6E73]">
                        <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                        <p>Belum ada data sebaran mahasiswa per fakultas untuk periode ini.</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-3 border-b border-black/[0.06] flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Rincian Fakultas
                        </h2>
                        <span class="text-xs text-[#6E6E73] tabular-nums" x-text="filteredFakultas.length + ' entri'"></span>
                    </div>

                    <div class="relative">
                        <label for="kkm-search-fakultas" class="sr-only">Cari nama fakultas</label>
                        <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="kkm-search-fakultas"
                            type="search"
                            x-model="fakultasSearch"
                            placeholder="Cari fakultas..."
                            class="min-h-[44px] w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 py-2 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                    </div>
                </div>

                @if(empty($mahasiswaPerFakultas))
                    <div class="flex-1 flex items-center justify-center py-10 text-xs text-[#6E6E73]">
                        Tidak ada data fakultas.
                    </div>
                @else
                    <div class="mt-2 max-h-[268px] overflow-y-auto divide-y divide-black/[0.05] pr-1">
                        <template x-for="(row, idx) in filteredFakultas" :key="(row.fakultas || '') + '-' + idx">
                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
                                <span class="text-[#1D1D1F] truncate" x-text="row.fakultas || '-'"></span>
                                <strong class="text-[#1D1D1F] tabular-nums shrink-0" x-text="formatNumber(row.total)"></strong>
                            </div>
                        </template>
                        <div
                            x-show="filteredFakultas.length === 0"
                            class="py-8 text-center text-xs text-[#6E6E73]"
                            style="display: none;"
                        >
                            Tidak ada fakultas yang cocok.
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Daftar Jenis KKM --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Daftar Jenis KKM
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Pilih jenis KKM untuk membuka halaman detail kelompok, lokasi, dan daftar anggota mahasiswa.
                    </p>
                </div>

                <div class="relative w-full sm:w-64">
                    <label for="kkm-search-jenis" class="sr-only">Cari jenis KKM</label>
                    <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        id="kkm-search-jenis"
                        type="search"
                        x-model="jenisSearch"
                        placeholder="Cari jenis KKM..."
                        class="min-h-[44px] w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 py-2 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                    >
                </div>
            </div>

            @if(empty($jenisKkm))
                <div class="px-5 py-12 text-center text-xs sm:text-sm text-[#6E6E73]">
                    <i class="fa-regular fa-folder-open text-2xl text-slate-400 mb-2"></i>
                    <p>Belum ada daftar jenis KKM untuk periode ini.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                <th class="py-3 px-5">Jenis KKM</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Jumlah Kelompok</th>
                                <th class="py-3 px-4 text-right">Jumlah Mahasiswa</th>
                                <th class="py-3 px-5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05] text-sm">
                            <template x-for="j in filteredJenis" :key="j.jenis_kkm_id">
                                <tr class="hover:bg-[#FAFAFB] transition-colors">
                                    <td class="py-3.5 px-5 font-medium text-[#1D1D1F]" x-text="j.jenis_kkm_nama || '-'"></td>
                                    <td class="py-3.5 px-4">
                                        <span
                                            class="inline-flex items-center rounded-lg border px-2.5 py-0.5 text-xs font-medium capitalize"
                                            :class="statusClass(j.jenis_kkm_status)"
                                            x-text="j.jenis_kkm_status || '-'"
                                        ></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium text-[#1D1D1F] tabular-nums" x-text="formatNumber(j.jumlah_kelompok)"></td>
                                    <td class="py-3.5 px-4 text-right font-medium text-[#1D1D1F] tabular-nums" x-text="formatNumber(j.jumlah_mahasiswa)"></td>
                                    <td class="py-3.5 px-5 text-right">
                                        <a
                                            :href="detailUrl(j.jenis_kkm_id)"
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

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-black/[0.06]">
                    <template x-for="j in filteredJenis" :key="j.jenis_kkm_id">
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium capitalize"
                                        :class="statusClass(j.jenis_kkm_status)"
                                        x-text="j.jenis_kkm_status || '-'"
                                    ></span>
                                    <h3 class="text-sm font-semibold text-[#1D1D1F]" x-text="j.jenis_kkm_nama || '-'"></h3>
                                </div>
                                <a
                                    :href="detailUrl(j.jenis_kkm_id)"
                                    class="inline-flex items-center justify-center min-h-[44px] rounded-xl border border-black/[0.1] bg-white px-3.5 py-2 text-xs font-medium text-[#0071E3] hover:bg-[#F5F5F7] shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                                >
                                    Detail
                                </a>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs tabular-nums">
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[11px] text-[#6E6E73]">Kelompok</span>
                                    <strong class="text-[#1D1D1F]" x-text="formatNumber(j.jumlah_kelompok)"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2.5 border border-black/[0.05]">
                                    <span class="block text-[11px] text-[#6E6E73]">Mahasiswa</span>
                                    <strong class="text-[#1D1D1F]" x-text="formatNumber(j.jumlah_mahasiswa)"></strong>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div
                    x-show="filteredJenis.length === 0"
                    class="px-5 py-10 text-center text-xs sm:text-sm text-[#6E6E73]"
                    style="display: none;"
                >
                    Tidak ada jenis KKM yang cocok dengan pencarian "<span x-text="jenisSearch"></span>".
                </div>
            @endif
        </div>
    </div>

    <script>
        function kkmIndexPage(config) {
            return {
                mahasiswaPerFakultas: Array.isArray(config.mahasiswaPerFakultas) ? config.mahasiswaPerFakultas : [],
                jenisKkm: Array.isArray(config.jenisKkm) ? config.jenisKkm : [],
                selectedFilterPeriode: config.selectedFilterPeriode || '',
                detailBaseUrl: config.detailBaseUrl || '/kkm/jenis',
                fakultasSearch: '',
                jenisSearch: '',
                chartInstance: null,

                init() {
                    this.$nextTick(() => this.renderChart());
                },

                get filteredFakultas() {
                    const q = this.fakultasSearch.trim().toLowerCase();
                    if (!q) return this.mahasiswaPerFakultas;
                    return this.mahasiswaPerFakultas.filter((row) =>
                        String(row.fakultas || '').toLowerCase().includes(q)
                    );
                },

                get filteredJenis() {
                    const q = this.jenisSearch.trim().toLowerCase();
                    if (!q) return this.jenisKkm;
                    return this.jenisKkm.filter((j) =>
                        String(j.jenis_kkm_nama || '').toLowerCase().includes(q)
                    );
                },

                detailUrl(jenisId) {
                    const base = this.detailBaseUrl + '/' + encodeURIComponent(jenisId);
                    if (this.selectedFilterPeriode) {
                        return base + '?filter_periode=' + encodeURIComponent(this.selectedFilterPeriode);
                    }
                    return base;
                },

                statusClass(status) {
                    return String(status || '').toLowerCase() === 'aktif'
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                        : 'bg-slate-100 text-slate-700 border-slate-200';
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },

                renderChart() {
                    const canvas = document.getElementById('kkm-fakultas-chart');
                    if (!canvas || typeof Chart === 'undefined' || this.mahasiswaPerFakultas.length === 0) return;

                    const top = this.mahasiswaPerFakultas.slice(0, 10);

                    if (this.chartInstance) {
                        this.chartInstance.destroy();
                    }

                    this.chartInstance = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: top.map((r) => r.fakultas || '-'),
                            datasets: [{
                                label: 'Mahasiswa',
                                data: top.map((r) => Number(r.total || 0)),
                                backgroundColor: '#0071E3',
                                borderRadius: 6,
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
                                        label: (ctx) => ' ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.x) + ' mahasiswa',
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
