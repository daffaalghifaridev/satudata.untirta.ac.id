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

        $backUrl = route('kkm.index', array_filter(['filter_periode' => $selectedFilterPeriode]));
        $refreshUrl = route('kkm.jenis.detail', array_filter([
            'jenisKkmId' => $jenisKkmId,
            'filter_periode' => $selectedFilterPeriode,
            'refresh' => 1,
        ]));
    @endphp

    <div
        x-data="kkmDetailPage({
            kelompok: @js($kelompok),
        })"
        class="space-y-6"
    >
        {{-- Breadcrumb & Back Link --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#6E6E73]" aria-label="Breadcrumb">
                <a href="/" class="hover:text-[#1D1D1F] focus-visible:outline-hidden focus-visible:underline">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $backUrl }}" class="hover:text-[#1D1D1F] focus-visible:outline-hidden focus-visible:underline">KKM</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#1D1D1F]">{{ $jenisKkm['jenis_kkm_nama'] ?? 'Detail Jenis KKM' }}</span>
            </nav>

            <a
                href="{{ $backUrl }}"
                class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-0 text-[#0071E3] hover:underline font-medium text-xs self-start sm:self-auto focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] rounded-md"
            >
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                <span>Kembali ke Daftar Jenis KKM</span>
            </a>
        </div>

        {{-- Header Jenis KKM & Filter Periode --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    @if(!empty($jenisKkm['jenis_kkm_status']))
                        <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-[11px] font-medium capitalize mb-1.5 {{ $statusBadge($jenisKkm['jenis_kkm_status']) }}">
                            {{ $jenisKkm['jenis_kkm_status'] }}
                        </span>
                    @endif
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        {{ $jenisKkm['jenis_kkm_nama'] ?? 'Detail Jenis KKM' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Daftar kelompok, lokasi penempatan, dan anggota mahasiswa pada jenis KKM terpilih.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 shrink-0">
                    <form
                        method="GET"
                        action="{{ route('kkm.jenis.detail', ['jenisKkmId' => $jenisKkmId]) }}"
                        class="flex items-center gap-2 w-full sm:w-auto"
                    >
                        <label for="kkm-detail-filter-periode" class="sr-only">Pilih Periode KKM</label>
                        <select
                            id="kkm-detail-filter-periode"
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
                        Periode: <strong class="text-[#1D1D1F]">{{ $selectedFilter['periode_nama'] ?? '-' }}</strong>
                    </span>
                    <span class="tabular-nums">
                        Rentang: <strong class="text-[#1D1D1F]">{{ $selectedFilter['periode_awal'] ?? '-' }}</strong> s.d. <strong class="text-[#1D1D1F]">{{ $selectedFilter['periode_akhir'] ?? '-' }}</strong>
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
                        <p class="font-semibold">Sebagian data detail jenis KKM belum dapat dimuat.</p>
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

        {{-- Ringkasan Jenis KKM --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 tabular-nums">
            <div class="rounded-2xl border border-black/[0.06] bg-white p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Jumlah Kelompok</span>
                <p class="text-2xl sm:text-3xl font-semibold text-[#1D1D1F] mt-1">
                    {{ is_array($jenisKkm) ? $fmtNum($jenisKkm['jumlah_kelompok'] ?? null) : '-' }}
                </p>
            </div>
            <div class="rounded-2xl border border-black/[0.06] bg-white p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Jumlah Mahasiswa</span>
                <p class="text-2xl sm:text-3xl font-semibold text-[#0071E3] mt-1">
                    {{ is_array($jenisKkm) ? $fmtNum($jenisKkm['jumlah_mahasiswa'] ?? null) : '-' }}
                </p>
            </div>
            <div class="rounded-2xl border border-black/[0.06] bg-[#FAFAFB] p-5">
                <span class="text-xs font-medium text-[#6E6E73]">Total Anggota Tercatat</span>
                <p class="text-2xl sm:text-3xl font-semibold text-[#1D1D1F] mt-1">
                    {{ $fmtNum($totalAnggota) }}
                </p>
            </div>
        </div>

        {{-- Daftar Kelompok & Anggota --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Kelompok &amp; Anggota Mahasiswa
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Cari berdasarkan nomor kelompok, lokasi desa/kecamatan, NIM, nama mahasiswa, fakultas, atau prodi.
                    </p>
                </div>

                <div class="relative w-full md:w-80">
                    <label for="kkm-search-kelompok" class="sr-only">Cari kelompok, lokasi, atau anggota</label>
                    <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        id="kkm-search-kelompok"
                        type="search"
                        x-model="search"
                        @input="page = 1"
                        placeholder="Cari kelompok, lokasi, NIM, nama..."
                        class="min-h-[44px] w-full rounded-xl border border-black/[0.1] bg-[#F5F5F7] pl-9 pr-3 py-2 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                    >
                </div>
            </div>

            @if(empty($kelompok))
                <div class="px-5 py-12 text-center text-xs sm:text-sm text-[#6E6E73]">
                    <i class="fa-regular fa-folder-open text-2xl text-slate-400 mb-2"></i>
                    <p>Belum ada daftar kelompok untuk jenis KKM ini pada periode terpilih.</p>
                </div>
            @else
                <div class="divide-y divide-black/[0.06]">
                    <template x-for="k in pagedKelompok" :key="k.jenis_kelompok_id">
                        <div>
                            <button
                                type="button"
                                @click="toggle(k.jenis_kelompok_id)"
                                :aria-expanded="isOpen(k.jenis_kelompok_id)"
                                class="w-full px-5 py-4 flex items-start sm:items-center justify-between gap-4 text-left hover:bg-[#FAFAFB] transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0071E3]"
                            >
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2.5 py-0.5 text-xs font-semibold text-[#1D1D1F] tabular-nums">
                                            Kelompok <span class="ml-1" x-text="k.jenis_kelompok_nama ?? '-'"></span>
                                        </span>
                                        <span class="text-xs font-medium text-[#0071E3] tabular-nums" x-text="formatNumber(k.jumlah_anggota) + ' anggota'"></span>
                                    </div>
                                    <p class="text-xs sm:text-sm text-[#6E6E73]" x-text="k.jenis_kelompok_lokasi || '-'"></p>
                                </div>

                                <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[#6E6E73] shrink-0">
                                    <i
                                        class="fa-solid fa-chevron-down text-xs transition-transform duration-150"
                                        :class="isOpen(k.jenis_kelompok_id) ? 'rotate-180' : ''"
                                    ></i>
                                </span>
                            </button>

                            <div x-show="isOpen(k.jenis_kelompok_id)" class="border-t border-black/[0.05] bg-[#FAFAFB]/70" style="display: none;">
                                <template x-if="!Array.isArray(k.anggota) || k.anggota.length === 0">
                                    <div class="px-5 py-6 text-xs text-[#6E6E73]">
                                        Belum ada data anggota pada kelompok ini.
                                    </div>
                                </template>

                                <template x-if="Array.isArray(k.anggota) && k.anggota.length > 0">
                                    <div>
                                        {{-- Desktop Table --}}
                                        <div class="hidden md:block overflow-x-auto">
                                            <table class="w-full text-left border-collapse">
                                                <thead>
                                                    <tr class="border-b border-black/[0.06] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                                        <th class="py-2.5 px-5">NIM</th>
                                                        <th class="py-2.5 px-4">Nama Mahasiswa</th>
                                                        <th class="py-2.5 px-4">Fakultas</th>
                                                        <th class="py-2.5 px-4">Program Studi</th>
                                                        <th class="py-2.5 px-5 text-right">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-black/[0.05] text-xs sm:text-sm bg-white">
                                                    <template x-for="a in k.anggota" :key="a.jenis_kelompok_anggota_id || a.nim">
                                                        <tr class="hover:bg-[#FAFAFB]">
                                                            <td class="py-2.5 px-5 font-medium text-[#1D1D1F] tabular-nums" x-text="a.nim || '-'"></td>
                                                            <td class="py-2.5 px-4 font-medium text-[#1D1D1F]" x-text="a.nama || '-'"></td>
                                                            <td class="py-2.5 px-4 text-[#6E6E73]" x-text="a.fakultas || '-'"></td>
                                                            <td class="py-2.5 px-4 text-[#6E6E73]" x-text="a.prodi || '-'"></td>
                                                            <td class="py-2.5 px-5 text-right">
                                                                <span
                                                                    class="inline-flex items-center rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[11px] font-medium text-[#1D1D1F] capitalize"
                                                                    x-text="a.status || '-'"
                                                                ></span>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>

                                        {{-- Mobile List --}}
                                        <div class="md:hidden divide-y divide-black/[0.05] bg-white">
                                            <template x-for="a in k.anggota" :key="a.jenis_kelompok_anggota_id || a.nim">
                                                <div class="px-5 py-3 space-y-1">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="text-xs font-semibold text-[#1D1D1F]" x-text="a.nama || '-'"></span>
                                                        <span class="rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[10px] font-medium text-[#1D1D1F] capitalize shrink-0" x-text="a.status || '-'"></span>
                                                    </div>
                                                    <p class="text-[11px] text-[#6E6E73] tabular-nums" x-text="'NIM: ' + (a.nim || '-')"></p>
                                                    <p class="text-[11px] text-[#6E6E73]" x-text="(a.fakultas || '-') + ' / ' + (a.prodi || '-')"></p>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div
                    x-show="filteredKelompok.length === 0"
                    class="px-5 py-10 text-center text-xs sm:text-sm text-[#6E6E73]"
                    style="display: none;"
                >
                    Tidak ada kelompok atau anggota yang cocok dengan pencarian "<span x-text="search"></span>".
                </div>

                {{-- Pagination --}}
                <div
                    x-show="totalPages > 1"
                    class="px-5 py-3.5 border-t border-black/[0.06] bg-[#FAFAFB] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#6E6E73]"
                    style="display: none;"
                >
                    <span class="tabular-nums">
                        Menampilkan <strong class="text-[#1D1D1F]" x-text="pageStart"></strong> - <strong class="text-[#1D1D1F]" x-text="pageEnd"></strong> dari <strong class="text-[#1D1D1F]" x-text="filteredKelompok.length"></strong> kelompok
                    </span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="page = Math.max(1, page - 1)"
                            :disabled="page <= 1"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            Sebelumnya
                        </button>
                        <span class="px-2 tabular-nums">
                            Hal <strong class="text-[#1D1D1F]" x-text="page"></strong> / <span x-text="totalPages"></span>
                        </span>
                        <button
                            type="button"
                            @click="page = Math.min(totalPages, page + 1)"
                            :disabled="page >= totalPages"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        function kkmDetailPage(config) {
            const initial = Array.isArray(config.kelompok) ? config.kelompok : [];
            const defaultOpen = {};
            initial.slice(0, 2).forEach((k) => {
                if (k.jenis_kelompok_id) defaultOpen[k.jenis_kelompok_id] = true;
            });

            return {
                kelompok: initial,
                search: '',
                page: 1,
                perPage: 15,
                openMap: defaultOpen,

                toggle(id) {
                    this.openMap[id] = !this.openMap[id];
                },

                isOpen(id) {
                    if (this.search.trim() !== '') return true;
                    return Boolean(this.openMap[id]);
                },

                get filteredKelompok() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.kelompok;
                    return this.kelompok.filter((k) => {
                        const nama = String(k.jenis_kelompok_nama ?? '').toLowerCase();
                        const lokasi = String(k.jenis_kelompok_lokasi ?? '').toLowerCase();
                        if (nama.includes(q) || ('kelompok ' + nama).includes(q) || lokasi.includes(q)) {
                            return true;
                        }
                        if (Array.isArray(k.anggota)) {
                            return k.anggota.some((a) =>
                                String(a.nim ?? '').toLowerCase().includes(q)
                                || String(a.nama ?? '').toLowerCase().includes(q)
                                || String(a.fakultas ?? '').toLowerCase().includes(q)
                                || String(a.prodi ?? '').toLowerCase().includes(q)
                            );
                        }
                        return false;
                    });
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredKelompok.length / this.perPage));
                },

                get pagedKelompok() {
                    const start = (this.page - 1) * this.perPage;
                    return this.filteredKelompok.slice(start, start + this.perPage);
                },

                get pageStart() {
                    if (this.filteredKelompok.length === 0) return 0;
                    return (this.page - 1) * this.perPage + 1;
                },

                get pageEnd() {
                    return Math.min(this.page * this.perPage, this.filteredKelompok.length);
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },
            };
        }
    </script>
</x-layout>
