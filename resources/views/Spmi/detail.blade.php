<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';
        $fmtPct = static fn ($val) => $val !== null ? number_format((float) $val, 2, ',', '.') . '%' : '-';

        $backUrl = route('spmi.index', array_filter(['filter_periode' => $selectedFilterPeriode]));
        $refreshUrl = route('spmi.fakultas.detail', array_filter([
            'fakultasId' => $fakultasId,
            'filter_periode' => $selectedFilterPeriode,
            'refresh' => 1,
        ]));
    @endphp

    <div
        x-data="spmiDetailPage({
            majors: @js($majors),
        })"
        class="space-y-6"
    >
        {{-- Breadcrumb & Back Link --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#6E6E73]" aria-label="Breadcrumb">
                <a href="/" class="hover:text-[#1D1D1F] focus-visible:outline-hidden focus-visible:underline">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $backUrl }}" class="hover:text-[#1D1D1F] focus-visible:outline-hidden focus-visible:underline">SPMI</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#1D1D1F]">{{ $faculty['fakultas_nama_resmi'] ?? 'Detail Fakultas' }}</span>
            </nav>

            <a
                href="{{ $backUrl }}"
                class="inline-flex items-center gap-1.5 text-[#0071E3] hover:underline font-medium text-xs self-start sm:self-auto"
            >
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                <span>Kembali ke Daftar Fakultas</span>
            </a>
        </div>

        {{-- Header Fakultas & Filter Periode --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    @if(!empty($faculty['fakultas_kode']))
                        <span class="text-xs text-[#6E6E73] tabular-nums">Kode: {{ $faculty['fakultas_kode'] }}</span>
                    @endif
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        {{ $faculty['fakultas_nama_resmi'] ?? 'Detail Fakultas' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Rincian capaian standar SPMI tiap program studi pada periode {{ $periodeTahun ?? '-' }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <form
                        method="GET"
                        action="{{ route('spmi.fakultas.detail', ['fakultasId' => $fakultasId]) }}"
                        class="flex items-center gap-2"
                    >
                        <label for="spmi-detail-filter-periode" class="sr-only">Pilih Periode SPMI</label>
                        <select
                            id="spmi-detail-filter-periode"
                            name="filter_periode"
                            onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3.5 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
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
                        </select>
                    </form>

                    <a
                        href="{{ $refreshUrl }}"
                        class="inline-flex items-center justify-center gap-2 h-10 rounded-xl bg-[#0071E3] px-4 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors shrink-0"
                    >
                        <i class="fa-solid fa-rotate text-[11px]"></i>
                        <span>Muat Ulang</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Error Banner --}}
        @if(!empty($errors))
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-amber-900 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex items-start gap-3 flex-1 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div class="text-xs sm:text-sm">
                        <p class="font-semibold">Sebagian data detail SPMI belum dapat dimuat.</p>
                        <p class="text-amber-800 mt-0.5">Endpoint terdampak: {{ implode(', ', array_keys($errors)) }}.</p>
                    </div>
                </div>
                <a href="{{ $refreshUrl }}" class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-amber-200 hover:bg-amber-300 text-amber-950 text-xs font-semibold shrink-0">
                    Coba Lagi
                </a>
            </div>
        @endif

        {{-- Ringkasan Fakultas --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 tabular-nums">
            <div class="rounded-2xl border border-black/[0.06] bg-white p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Melampaui Standar</span>
                <p class="text-2xl font-semibold text-emerald-700 mt-1">{{ is_array($faculty) ? $fmtNum($faculty['melampaui_standar'] ?? null) : '-' }}</p>
            </div>
            <div class="rounded-2xl border border-black/[0.06] bg-white p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Sesuai Standar</span>
                <p class="text-2xl font-semibold text-[#1D1D1F] mt-1">{{ is_array($faculty) ? $fmtNum($faculty['sesuai_standar'] ?? null) : '-' }}</p>
            </div>
            <div class="rounded-2xl border border-black/[0.06] bg-white p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Total Poin</span>
                <p class="text-2xl font-semibold text-[#1D1D1F] mt-1">{{ is_array($faculty) ? $fmtNum($faculty['point_total'] ?? null) : '-' }}</p>
            </div>
            <div class="rounded-2xl border border-black/[0.06] bg-[#FAFAFB] p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Persentase Capaian</span>
                <p class="text-2xl font-semibold text-[#0071E3] mt-1">{{ is_array($faculty) ? $fmtPct($faculty['precentase'] ?? null) : '-' }}</p>
            </div>
        </div>

        {{-- Daftar Program Studi --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Capaian Standar per Program Studi ({{ count($majors) }})
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Rincian indikator melampaui standar, sesuai standar, total poin, dan persentase per prodi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <label for="spmi-perpage" class="sr-only">Baris per halaman</label>
                    <select
                        id="spmi-perpage"
                        x-model.number="perPage"
                        @change="page = 1"
                        class="h-10 rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 text-xs font-medium text-[#1D1D1F]"
                    >
                        <option value="10">10 / hal</option>
                        <option value="20">20 / hal</option>
                        <option value="50">50 / hal</option>
                    </select>

                    <div class="relative w-full sm:w-60">
                        <label for="spmi-search-major" class="sr-only">Cari program studi</label>
                        <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="spmi-search-major"
                            type="search"
                            x-model="search"
                            @input="page = 1"
                            placeholder="Cari program studi..."
                            class="h-10 w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                    </div>
                </div>
            </div>

            @if(empty($majors))
                <div class="px-5 py-12 text-center text-xs text-[#6E6E73]">
                    Belum ada data program studi untuk fakultas ini.
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm tabular-nums">
                        <thead>
                            <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                <th class="py-3 px-5">Program Studi</th>
                                <th class="py-3 px-4 text-right">Melampaui</th>
                                <th class="py-3 px-4 text-right">Sesuai</th>
                                <th class="py-3 px-4 text-right">Total Poin</th>
                                <th class="py-3 px-5 w-52">Persentase</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05]">
                            <template x-for="m in pagedMajors" :key="m.prodi_id">
                                <tr class="hover:bg-[#FAFAFB]">
                                    <td class="py-3.5 px-5 font-medium text-[#1D1D1F]" x-text="m.prodi_nama_resmi || '-'"></td>
                                    <td class="py-3.5 px-4 text-right font-medium text-emerald-700" x-text="formatNumber(m.melampaui_standar)"></td>
                                    <td class="py-3.5 px-4 text-right text-[#1D1D1F]" x-text="formatNumber(m.sesuai_standar)"></td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-[#1D1D1F]" x-text="formatNumber(m.point_total)"></td>
                                    <td class="py-3.5 px-5">
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="h-full rounded-full bg-[#0071E3]" :style="'width: ' + Math.min(100, Math.max(0, Number(m.precentase || 0))) + '%'"></div>
                                            </div>
                                            <span class="text-xs font-medium text-[#1D1D1F] w-12 text-right" x-text="formatPercent(m.precentase)"></span>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-black/[0.06]">
                    <template x-for="m in pagedMajors" :key="m.prodi_id">
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-semibold text-[#1D1D1F]" x-text="m.prodi_nama_resmi || '-'"></h3>
                                <span class="text-xs font-semibold text-[#0071E3] tabular-nums shrink-0" x-text="formatPercent(m.precentase)"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-xs tabular-nums">
                                <div class="rounded-lg bg-[#FAFAFB] p-2 border border-black/[0.05]">
                                    <span class="block text-[10px] text-[#6E6E73]">Melampaui</span>
                                    <strong class="text-emerald-700" x-text="formatNumber(m.melampaui_standar)"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2 border border-black/[0.05]">
                                    <span class="block text-[10px] text-[#6E6E73]">Sesuai</span>
                                    <strong class="text-[#1D1D1F]" x-text="formatNumber(m.sesuai_standar)"></strong>
                                </div>
                                <div class="rounded-lg bg-[#FAFAFB] p-2 border border-black/[0.05]">
                                    <span class="block text-[10px] text-[#6E6E73]">Total Poin</span>
                                    <strong class="text-[#1D1D1F]" x-text="formatNumber(m.point_total)"></strong>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="filteredMajors.length === 0" class="px-5 py-10 text-center text-xs text-[#6E6E73]" style="display: none;">
                    Tidak ada program studi yang cocok dengan pencarian "<span x-text="search"></span>".
                </div>

                <div
                    x-show="filteredMajors.length > 0"
                    class="px-5 py-3.5 border-t border-black/[0.06] bg-[#FAFAFB] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#6E6E73]"
                >
                    <span class="tabular-nums">
                        Menampilkan <strong class="text-[#1D1D1F]" x-text="pageStart"></strong> - <strong class="text-[#1D1D1F]" x-text="pageEnd"></strong> dari <strong class="text-[#1D1D1F]" x-text="filteredMajors.length"></strong> program studi
                    </span>

                    <div x-show="totalPages > 1" class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="page = Math.max(1, page - 1)"
                            :disabled="page <= 1"
                            class="h-9 px-3 rounded-lg border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] disabled:opacity-40 cursor-pointer"
                        >
                            Sebelumnya
                        </button>
                        <span class="px-2 tabular-nums">Hal <strong class="text-[#1D1D1F]" x-text="page"></strong> / <span x-text="totalPages"></span></span>
                        <button
                            type="button"
                            @click="page = Math.min(totalPages, page + 1)"
                            :disabled="page >= totalPages"
                            class="h-9 px-3 rounded-lg border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] disabled:opacity-40 cursor-pointer"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        function spmiDetailPage(config) {
            return {
                majors: Array.isArray(config.majors) ? config.majors : [],
                search: '',
                page: 1,
                perPage: 10,

                get filteredMajors() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.majors;
                    return this.majors.filter((m) =>
                        String(m.prodi_nama_resmi || '').toLowerCase().includes(q)
                    );
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredMajors.length / this.perPage));
                },

                get pagedMajors() {
                    const safePage = Math.min(this.page, this.totalPages);
                    const start = (safePage - 1) * this.perPage;
                    return this.filteredMajors.slice(start, start + this.perPage);
                },

                get pageStart() {
                    if (this.filteredMajors.length === 0) return 0;
                    return (Math.min(this.page, this.totalPages) - 1) * this.perPage + 1;
                },

                get pageEnd() {
                    return Math.min(Math.min(this.page, this.totalPages) * this.perPage, this.filteredMajors.length);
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
            };
        }
    </script>
</x-layout>
