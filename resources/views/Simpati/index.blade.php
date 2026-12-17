<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';
        $fmtRp = static fn ($val) => $val !== null ? 'Rp ' . number_format((float) $val, 0, ',', '.') : '-';

        $statusBadgeClass = static function (?string $status): string {
            return match (strtolower((string) $status)) {
                'tersedia' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'hampir penuh' => 'bg-amber-50 text-amber-800 border-amber-200',
                'penuh' => 'bg-rose-50 text-rose-800 border-rose-200',
                default => 'bg-slate-100 text-slate-700 border-slate-200',
            };
        };
    @endphp

    <div
        x-data="simpatiPage({
            tahun: {{ (int) $tahun }},
            statistik: @js($statistik),
            jalur: @js($jalur),
            jadwal: @js($jadwal),
            minimalSkor: @js($minimalSkor),
            faq: @js($faq),
            endpoints: {
                jalurDetailBase: @js(url('/simpati/jalur')),
                jadwal: @js(route('simpati.jadwal')),
                statistik: @js(route('simpati.statistik')),
            },
        })"
        @keydown.escape.window="closeDetailModal()"
        class="space-y-6"
    >
        {{-- Header & Controls --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                    SIMPATI: Layanan Tes &amp; Pelatihan Bahasa
                </h1>
                <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                    Data publik jalur aktif, kuota sesi, jadwal, minimal skor prodi, informasi, FAQ, dan statistik pendaftar dari UPA Bahasa UNTIRTA.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <label for="simpati-tahun-select" class="sr-only">Tahun Statistik</label>
                <select
                    id="simpati-tahun-select"
                    x-model.number="tahun"
                    @change="loadStatistik()"
                    class="min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                >
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" @selected($yr === $tahun)>Tahun {{ $yr }}</option>
                    @endforeach
                </select>

                <a
                    href="{{ route('simpati.index', ['tahun' => $tahun, 'refresh' => 1]) }}"
                    class="inline-flex items-center gap-2 min-h-[44px] rounded-xl bg-[#0071E3] px-4 py-2 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                >
                    <i class="fa-solid fa-rotate text-[11px]"></i>
                    <span>Muat Ulang Data</span>
                </a>
            </div>
        </div>

        {{-- Error Banner jika sebagian/seluruh endpoint gagal --}}
        @if(!empty($errors))
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-amber-900 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex items-start gap-3 flex-1 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div class="text-xs sm:text-sm">
                        <p class="font-semibold">Sebagian data dari API SIMPATI belum dapat dimuat.</p>
                        <p class="text-amber-800 mt-0.5">
                            Endpoint terdampak: {{ implode(', ', array_keys($errors)) }}.
                        </p>
                    </div>
                </div>
                <a
                    href="{{ route('simpati.index', ['tahun' => $tahun, 'refresh' => 1]) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-amber-200 hover:bg-amber-300 text-amber-950 text-xs font-semibold transition-colors shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-1"
                >
                    Coba Lagi
                </a>
            </div>
        @endif

        {{-- Hierarki Ringkasan KPI: metrik pendaftar utama (5 col), kuota operasional (4 col), jalur aktif (3 col) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- KPI Utama: Pendaftar & Konversi Pembayaran --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.08] p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-[#6E6E73]">
                            Total Pendaftar (<span x-text="tahun">{{ $tahun }}</span>)
                        </span>
                        <h2 class="text-3xl sm:text-4xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums" x-text="formatNumber(kpiTotalPendaftar)">
                            {{ $fmtNum($kpi['total_pendaftar']) }}
                        </h2>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-medium text-[#6E6E73]">Sudah Bayar</span>
                        <p class="text-xl sm:text-2xl font-semibold text-emerald-700 mt-1.5 tabular-nums" x-text="formatNumber(kpiSudahBayar)">
                            {{ $fmtNum($kpi['total_sudah_bayar']) }}
                        </p>
                    </div>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>
                        Terkonfirmasi bayar:
                        <strong class="text-emerald-700" x-text="kpiPctBayar !== null ? kpiPctBayar + '%' : '-'">
                            {{ $kpi['pct_sudah_bayar'] !== null ? $kpi['pct_sudah_bayar'] . '%' : '-' }}
                        </strong>
                    </span>
                    <span class="font-medium text-[#1D1D1F]">Agregat Non-PII</span>
                </div>
            </div>

            {{-- KPI Operasional: Sisa Kuota Mendatang --}}
            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Sisa Kuota Sesi Mendatang</span>
                    <h2 class="text-2xl sm:text-3xl font-semibold text-[#0071E3] mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['total_sisa']) }}
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-1 tabular-nums">
                        Terisi {{ $fmtNum($kpi['total_terisi']) }} dari {{ $fmtNum($kpi['total_kuota']) }} kursi
                    </p>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Sesi tersedia</span>
                    <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['total_sesi_tersedia']) }} sesi</strong>
                </div>
            </div>

            {{-- KPI Pendukung: Jalur Aktif --}}
            <div class="lg:col-span-3 bg-[#FAFAFB] rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Jalur Aktif</span>
                    <h2 class="text-2xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['total_jalur']) }}
                    </h2>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>{{ $fmtNum($kpi['jalur_tes']) }} Tes</span>
                    <span>{{ $fmtNum($kpi['jalur_kursus']) }} Kursus</span>
                </div>
            </div>
        </div>

        {{-- Statistik Bulanan & Ringkasan Kuota --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Chart Statistik Pendaftar per Bulan --}}
            <div class="lg:col-span-8 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-black/[0.06]">
                    <div>
                        <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                            Pendaftar Bulanan &amp; Status Pembayaran (<span x-text="tahun">{{ $tahun }}</span>)
                        </h2>
                        <p class="text-xs text-[#6E6E73] mt-0.5">
                            Perbandingan total pendaftar dan pendaftar yang sudah menyelesaikan pembayaran tiap bulan
                        </p>
                    </div>
                    <span class="text-xs font-medium text-[#6E6E73]">Sumber: SIMPATI</span>
                </div>

                <div x-show="statistikLoading" role="status" class="mt-5 space-y-3" style="display: none;">
                    <p class="text-xs text-[#6E6E73]">Memuat statistik pendaftar tahun <span x-text="tahun"></span>...</p>
                    <div class="h-[268px] w-full rounded-xl skeleton-shimmer"></div>
                </div>

                <div x-show="statistikError && !statistikLoading" class="my-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 flex items-center justify-between gap-3" style="display: none;">
                    <span x-text="statistikError"></span>
                    <button type="button" @click="loadStatistik()" class="min-h-[44px] px-4 py-2 rounded-xl bg-rose-200 hover:bg-rose-300 text-rose-950 font-semibold cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-rose-700">
                        Coba Lagi
                    </button>
                </div>

                <div x-show="!statistikLoading && !statistikError && hasStatistikBulanan" class="relative w-full mt-5" style="height: 300px;">
                    <canvas id="simpati-statistik-chart"></canvas>
                </div>

                <div x-show="!statistikLoading && !statistikError && !hasStatistikBulanan" class="flex-1 flex flex-col items-center justify-center py-12 text-center text-xs text-[#6E6E73]" style="display: none;">
                    <i class="fa-regular fa-chart-bar text-2xl text-slate-400 mb-2"></i>
                    <p>Belum ada data statistik pendaftar untuk tahun <span x-text="tahun"></span>.</p>
                </div>

                {{-- Breakdown per Jenis Jalur --}}
                <div x-show="statistik && Array.isArray(statistik.pendaftar_per_jenis_jalur) && statistik.pendaftar_per_jenis_jalur.length > 0" class="mt-5 pt-4 border-t border-black/[0.06] flex flex-wrap items-center gap-4 text-xs">
                    <span class="font-medium text-[#6E6E73]">Distribusi Jenis Jalur:</span>
                    <template x-for="row in (statistik?.pendaftar_per_jenis_jalur || [])" :key="row.jenis">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#F5F5F7] px-2.5 py-1 font-medium text-[#1D1D1F] tabular-nums">
                            <span class="capitalize" x-text="row.jenis"></span>:
                            <strong x-text="formatNumber(row.total)"></strong>
                        </span>
                    </template>
                </div>
            </div>

            {{-- Ringkasan Kuota per Jalur --}}
            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-4 border-b border-black/[0.06]">
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Ringkasan Kuota Aktif
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Kapasitas sesi mendatang per jalur aktif
                    </p>
                </div>

                @if(empty($kuotaRingkasan))
                    <div class="flex-1 flex flex-col items-center justify-center py-10 text-center text-xs text-[#6E6E73] gap-3">
                        <i class="fa-regular fa-calendar-xmark text-2xl text-slate-400"></i>
                        <p>Belum ada ringkasan kuota sesi yang tersedia saat ini.</p>
                        <a href="{{ route('simpati.index', ['tahun' => $tahun, 'refresh' => 1]) }}" class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl border border-black/[0.1] bg-[#FAFAFB] text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]">
                            Muat Ulang Data
                        </a>
                    </div>
                @else
                    <div class="mt-4 space-y-3.5 overflow-y-auto max-h-[340px] pr-1">
                        @foreach($kuotaRingkasan as $kr)
                            @php
                                $qTotal = (int) ($kr['total_kuota'] ?? 0);
                                $qTerisi = (int) ($kr['total_terisi'] ?? 0);
                                $qSisa = (int) ($kr['total_sisa'] ?? 0);
                                $qPct = $qTotal > 0 ? min(100, round(($qTerisi / $qTotal) * 100)) : 0;
                                $qStatus = $kr['status_kuota'] ?? '-';
                            @endphp
                            <div class="rounded-xl border border-black/[0.06] bg-[#FAFAFB] p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-[#1D1D1F] leading-snug">
                                            {{ $kr['jalur_nama'] ?? '-' }}
                                        </p>
                                        <p class="text-[11px] text-[#6E6E73] mt-0.5">
                                            Kode {{ $kr['jalur_kode'] ?? '-' }} &bull; {{ ucfirst((string) ($kr['jalur_jenis'] ?? '-')) }} &bull; {{ $fmtNum($kr['jumlah_sesi_tersedia'] ?? 0) }} sesi
                                        </p>
                                    </div>
                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-medium capitalize {{ $statusBadgeClass($qStatus) }}">
                                        {{ $qStatus }}
                                    </span>
                                </div>

                                <div class="mt-3">
                                    <div class="h-1.5 w-full rounded-full bg-black/[0.07] overflow-hidden">
                                        <div
                                            class="h-full rounded-full {{ $qSisa === 0 ? 'bg-rose-500' : 'bg-[#0071E3]' }}"
                                            style="width: {{ $qPct }}%;"
                                        ></div>
                                    </div>
                                    <div class="mt-1.5 flex items-center justify-between text-[11px] text-[#6E6E73] tabular-nums">
                                        <span>Terisi {{ $fmtNum($qTerisi) }} / {{ $fmtNum($qTotal) }}</span>
                                        <span class="font-semibold {{ $qSisa === 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                            Sisa {{ $fmtNum($qSisa) }}
                                        </span>
                                    </div>
                                </div>

                                @if(!empty($kr['jalur_id']))
                                    <button
                                        type="button"
                                        @click="openDetailModal(@js($kr['jalur_id']), $event.currentTarget)"
                                        class="mt-2 inline-flex items-center min-h-[44px] px-2 -ml-2 rounded-lg text-xs font-medium text-[#0071E3] hover:underline cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                                    >
                                        Lihat detail jalur
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Navigasi Tab Utama --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="border-b border-black/[0.06] px-4 sm:px-6 overflow-x-auto overflow-y-hidden">
                <nav class="flex items-center gap-1 min-w-max" role="tablist" aria-label="Kategori data SIMPATI">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'jalur'"
                        @click="activeTab = 'jalur'"
                        class="min-h-[44px] px-4 py-3 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-inset"
                        :class="activeTab === 'jalur' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                    >
                        Jalur Aktif
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'jadwal'"
                        @click="activeTab = 'jadwal'"
                        class="min-h-[44px] px-4 py-3 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-inset"
                        :class="activeTab === 'jadwal' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                    >
                        Jadwal &amp; Kuota
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'skor'"
                        @click="activeTab = 'skor'"
                        class="min-h-[44px] px-4 py-3 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-inset"
                        :class="activeTab === 'skor' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                    >
                        Minimal Skor Prodi
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'informasi'"
                        @click="activeTab = 'informasi'"
                        class="min-h-[44px] px-4 py-3 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-inset"
                        :class="activeTab === 'informasi' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                    >
                        Informasi, FAQ &amp; Bank
                    </button>
                </nav>
            </div>

            {{-- TAB 1: JALUR AKTIF --}}
            <div x-show="activeTab === 'jalur'" class="p-5 sm:p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label for="filter-jalur-search" class="sr-only">Cari jalur</label>
                        <input
                            id="filter-jalur-search"
                            type="search"
                            x-model="jalurSearch"
                            placeholder="Cari nama, kode, atau kategori jalur..."
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3.5 py-2 text-xs sm:text-sm text-[#1D1D1F] placeholder-[#6E6E73] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                    </div>
                    <div>
                        <label for="filter-jalur-jenis" class="sr-only">Filter jenis jalur</label>
                        <select
                            id="filter-jalur-jenis"
                            x-model="jalurJenis"
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs sm:text-sm text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="">Semua Jenis</option>
                            <option value="tes">Tes</option>
                            <option value="kursus">Kursus</option>
                        </select>
                    </div>
                    <div>
                        <label for="filter-jalur-grup" class="sr-only">Filter grup peserta</label>
                        <select
                            id="filter-jalur-grup"
                            x-model="jalurGrup"
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs sm:text-sm text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="">Semua Grup</option>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="umum">Umum</option>
                            <option value="semua grup">Semua Grup</option>
                        </select>
                    </div>
                </div>

                <div x-show="filteredJalur.length === 0" class="py-12 text-center text-sm text-[#6E6E73]" style="display: none;">
                    <i class="fa-regular fa-folder-open text-2xl text-slate-400 mb-2"></i>
                    <p>Tidak ada jalur aktif yang cocok dengan filter pencarian.</p>
                    <button
                        type="button"
                        @click="jalurSearch = ''; jalurJenis = ''; jalurGrup = '';"
                        class="mt-3 inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl bg-[#F5F5F7] hover:bg-black/[0.08] text-xs font-medium text-[#1D1D1F] cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                    >
                        Reset Filter
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <template x-for="item in filteredJalur" :key="item.jalur_id || item.jalur_kode">
                        <article class="rounded-2xl border border-black/[0.07] bg-[#FAFAFB] p-5 flex flex-col justify-between gap-4 hover:border-black/[0.14] transition-colors">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-black/[0.08] text-[11px] font-medium text-[#1D1D1F] tabular-nums" x-text="'Kode ' + (item.jalur_kode || '-')"></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#0071E3]/10 text-[#0071E3] text-[11px] font-medium capitalize" x-text="item.jalur_jenis || '-'"></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-black/[0.05] text-[#6E6E73] text-[11px] font-medium capitalize" x-text="item.jalur_grup || '-'"></span>
                                        </div>
                                        <h3 class="text-sm sm:text-base font-semibold text-[#1D1D1F] leading-snug" x-text="item.jalur_nama || '-'"></h3>
                                        <p class="text-xs text-[#6E6E73] mt-0.5" x-text="item.kategori || '-'"></p>
                                    </div>
                                    <span
                                        class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-md border text-[11px] font-medium capitalize"
                                        :class="item.kuota_ringkasan ? badgeClass(item.kuota_ringkasan.status_kuota) : 'bg-slate-100 text-slate-600 border-slate-200'"
                                        x-text="item.kuota_ringkasan ? (item.kuota_ringkasan.status_kuota || '-') : 'Belum ada sesi'"
                                    ></span>
                                </div>

                                {{-- Ringkasan Kuota Sesi langsung terlihat di kartu --}}
                                <div class="rounded-xl border border-black/[0.06] bg-white p-3 space-y-2">
                                    <template x-if="item.kuota_ringkasan">
                                        <div class="space-y-2">
                                            <div class="grid grid-cols-3 gap-2 text-xs tabular-nums">
                                                <div>
                                                    <span class="block text-[11px] text-[#6E6E73]">Total Kuota</span>
                                                    <span class="font-semibold text-[#1D1D1F]" x-text="formatNumber(item.kuota_ringkasan.total_kuota)"></span>
                                                </div>
                                                <div>
                                                    <span class="block text-[11px] text-[#6E6E73]">Terisi</span>
                                                    <span class="font-semibold text-[#1D1D1F]" x-text="formatNumber(item.kuota_ringkasan.total_terisi)"></span>
                                                </div>
                                                <div>
                                                    <span class="block text-[11px] text-[#6E6E73]">Sisa</span>
                                                    <span class="font-semibold" :class="(item.kuota_ringkasan.total_sisa || 0) > 0 ? 'text-emerald-700' : 'text-rose-700'" x-text="formatNumber(item.kuota_ringkasan.total_sisa)"></span>
                                                </div>
                                            </div>
                                            <div class="h-1.5 w-full rounded-full bg-black/[0.07] overflow-hidden">
                                                <div
                                                    class="h-full rounded-full"
                                                    :class="(item.kuota_ringkasan.total_sisa || 0) === 0 ? 'bg-rose-500' : 'bg-[#0071E3]'"
                                                    :style="'width: ' + (item.kuota_ringkasan.total_kuota > 0 ? Math.min(100, Math.round((item.kuota_ringkasan.total_terisi / item.kuota_ringkasan.total_kuota) * 100)) : 0) + '%'"
                                                ></div>
                                            </div>
                                            <p class="text-[11px] text-[#6E6E73] tabular-nums" x-text="formatNumber(item.kuota_ringkasan.jumlah_sesi_tersedia) + ' sesi terjadwal'"></p>
                                        </div>
                                    </template>
                                    <template x-if="!item.kuota_ringkasan">
                                        <div class="grid grid-cols-3 gap-2 text-xs tabular-nums">
                                            <div>
                                                <span class="block text-[11px] text-[#6E6E73]">Total Kuota</span>
                                                <span class="font-semibold text-[#6E6E73]">-</span>
                                            </div>
                                            <div>
                                                <span class="block text-[11px] text-[#6E6E73]">Terisi</span>
                                                <span class="font-semibold text-[#6E6E73]">-</span>
                                            </div>
                                            <div>
                                                <span class="block text-[11px] text-[#6E6E73]">Sisa</span>
                                                <span class="font-semibold text-[#6E6E73]">-</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-black/[0.05] text-xs">
                                    <div>
                                        <span class="block text-[11px] text-[#6E6E73]">Biaya Civitas</span>
                                        <span class="font-semibold text-[#1D1D1F] tabular-nums" x-text="formatRupiah(item.biaya_civitas)"></span>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] text-[#6E6E73]">Biaya Umum</span>
                                        <span class="font-semibold text-[#1D1D1F] tabular-nums" x-text="formatRupiah(item.biaya_umum)"></span>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] text-[#6E6E73]">Pendaftaran</span>
                                        <span class="text-[#1D1D1F] tabular-nums" x-text="formatDateRange(item.tanggal_mulai_pendaftaran, item.tanggal_selesai_pendaftaran)"></span>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] text-[#6E6E73]">Pelaksanaan Ujian</span>
                                        <span class="text-[#1D1D1F] tabular-nums" x-text="formatDateRange(item.tanggal_mulai_ujian, item.tanggal_selesai_ujian)"></span>
                                    </div>
                                </div>

                                <div class="text-xs text-[#6E6E73] flex items-start gap-2" x-show="item.lokasi && item.lokasi.nama">
                                    <i class="fa-solid fa-location-dot mt-0.5 text-[11px] shrink-0"></i>
                                    <span class="line-clamp-1" x-text="item.lokasi?.nama || '-'"></span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between gap-2">
                                <span class="text-[11px] text-[#6E6E73] tabular-nums">
                                    Kuota maks. <strong class="text-[#1D1D1F]" x-text="formatNumber(item.kuota_maksimal)"></strong>
                                    &bull;
                                    <span x-text="(Array.isArray(item.persyaratan) ? item.persyaratan.length : 0) + ' syarat'"></span>
                                </span>

                                <button
                                    type="button"
                                    @click="openDetailModal(item.jalur_id, $event.currentTarget)"
                                    class="inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl bg-white border border-black/[0.1] text-xs font-medium text-[#1D1D1F] hover:bg-[#0071E3] hover:text-white hover:border-[#0071E3] transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                                >
                                    <span>Detail &amp; Kuota</span>
                                </button>
                            </div>
                        </article>
                    </template>
                </div>
            </div>

            {{-- TAB 2: JADWAL & KUOTA --}}
            <div x-show="activeTab === 'jadwal'" class="p-5 sm:p-6 space-y-5" style="display: none;">
                <form @submit.prevent="fetchJadwal()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div class="lg:col-span-2">
                        <label for="jadwal-jalur-filter" class="block text-[11px] font-medium text-[#6E6E73] mb-1">Jalur</label>
                        <select
                            id="jadwal-jalur-filter"
                            x-model="jadwalFilter.jalur_kode"
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs sm:text-sm text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="">Semua Jalur</option>
                            @foreach($jalur as $j)
                                <option value="{{ $j['jalur_kode'] ?? '' }}">
                                    {{ $j['jalur_kode'] ?? '-' }} - {{ $j['jalur_nama'] ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jadwal-tgl-mulai" class="block text-[11px] font-medium text-[#6E6E73] mb-1">Tanggal Mulai</label>
                        <input
                            id="jadwal-tgl-mulai"
                            type="date"
                            x-model="jadwalFilter.tanggal_mulai"
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs sm:text-sm text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                    </div>
                    <div>
                        <label for="jadwal-tgl-akhir" class="block text-[11px] font-medium text-[#6E6E73] mb-1">Tanggal Akhir</label>
                        <input
                            id="jadwal-tgl-akhir"
                            type="date"
                            x-model="jadwalFilter.tanggal_akhir"
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs sm:text-sm text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            :disabled="jadwalLoading"
                            class="flex-1 min-h-[44px] rounded-xl bg-[#0071E3] px-4 py-2 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors cursor-pointer disabled:opacity-50 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                            <span x-show="!jadwalLoading">Terapkan</span>
                            <span x-show="jadwalLoading" style="display: none;">Memuat...</span>
                        </button>
                        <button
                            type="button"
                            @click="resetJadwalFilter()"
                            class="min-h-[44px] rounded-xl border border-black/[0.1] bg-white px-3.5 py-2 text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            Reset
                        </button>
                    </div>
                </form>

                <div x-show="jadwalError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 flex items-center justify-between gap-3" style="display: none;">
                    <span x-text="jadwalError"></span>
                    <button type="button" @click="fetchJadwal()" class="min-h-[44px] px-4 py-2 rounded-xl bg-rose-200 hover:bg-rose-300 text-rose-950 font-semibold cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-rose-700">
                        Coba Lagi
                    </button>
                </div>

                <div x-show="jadwalLoading" role="status" class="space-y-2.5" style="display: none;">
                    <p class="text-xs text-[#6E6E73]">Mengambil jadwal sesi dari SIMPATI...</p>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>

                <div x-show="!jadwalLoading && !jadwalError && jadwalList.length === 0" class="py-12 text-center text-sm text-[#6E6E73]" style="display: none;">
                    <i class="fa-regular fa-calendar text-2xl text-slate-400 mb-2"></i>
                    <p>Tidak ada jadwal sesi yang ditemukan untuk filter ini.</p>
                </div>

                <div x-show="!jadwalLoading && jadwalList.length > 0" class="overflow-x-auto rounded-xl border border-black/[0.06]">
                    <table class="min-w-full divide-y divide-black/[0.06] text-xs sm:text-sm">
                        <thead class="bg-[#F5F5F7] text-[#6E6E73] text-left">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Tanggal &amp; Waktu</th>
                                <th class="px-4 py-3 font-semibold">Jalur</th>
                                <th class="px-4 py-3 font-semibold">Sesi &amp; Ruangan</th>
                                <th class="px-4 py-3 font-semibold text-right">Kuota</th>
                                <th class="px-4 py-3 font-semibold text-right">Terisi</th>
                                <th class="px-4 py-3 font-semibold text-right">Sisa</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05] bg-white">
                            <template x-for="row in jadwalList" :key="row.sesi_id || (row.tanggal + '-' + row.sesi_kode + '-' + row.ruangan_kode)">
                                <tr class="hover:bg-[#FAFAFB]">
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums">
                                        <div class="font-medium text-[#1D1D1F]" x-text="row.tanggal || '-'"></div>
                                        <div class="text-xs text-[#6E6E73]" x-text="formatTimeRange(row.waktu_mulai, row.waktu_selesai)"></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-[#1D1D1F]" x-text="row.jalur_nama || '-'"></div>
                                        <div class="text-xs text-[#6E6E73]" x-text="'Kode ' + (row.jalur_kode || '-')"></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-[#1D1D1F]" x-text="(row.sesi || '-') + ' - ' + (row.ruangan || '-')"></div>
                                        <div class="text-xs text-[#6E6E73] line-clamp-1" x-text="row.lokasi || '-'"></div>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums text-[#1D1D1F]" x-text="formatNumber(row.kuota)"></td>
                                    <td class="px-4 py-3 text-right tabular-nums text-[#1D1D1F]" x-text="formatNumber(row.terisi)"></td>
                                    <td class="px-4 py-3 text-right tabular-nums font-semibold" :class="(row.sisa || 0) > 0 ? 'text-emerald-700' : 'text-rose-700'" x-text="formatNumber(row.sisa)"></td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-medium capitalize"
                                            :class="badgeClass(row.status_kuota)"
                                            x-text="row.status_kuota || '-'"
                                        ></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 3: MINIMAL SKOR PRODI --}}
            <div x-show="activeTab === 'skor'" class="p-5 sm:p-6 space-y-5" style="display: none;">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label for="skor-search" class="sr-only">Cari program studi</label>
                        <input
                            id="skor-search"
                            type="search"
                            x-model="skorSearch"
                            @input="skorPage = 1"
                            placeholder="Cari nama program studi atau kode prodi..."
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3.5 py-2 text-xs sm:text-sm text-[#1D1D1F] placeholder-[#6E6E73] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                    </div>
                    <div>
                        <label for="skor-fakultas" class="sr-only">Filter fakultas</label>
                        <select
                            id="skor-fakultas"
                            x-model="skorFakultas"
                            @change="skorPage = 1"
                            class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-2 text-xs sm:text-sm text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="">Semua Fakultas</option>
                            @foreach($fakultasList as $fak)
                                <option value="{{ $fak['kode'] }}">{{ $fak['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="filteredSkor.length === 0" class="py-12 text-center text-sm text-[#6E6E73]" style="display: none;">
                    <i class="fa-regular fa-file-lines text-2xl text-slate-400 mb-2"></i>
                    <p>Tidak ada program studi yang sesuai dengan pencarian.</p>
                </div>

                <div x-show="filteredSkor.length > 0" class="overflow-x-auto rounded-xl border border-black/[0.06]">
                    <table class="min-w-full divide-y divide-black/[0.06] text-xs sm:text-sm">
                        <thead class="bg-[#F5F5F7] text-[#6E6E73] text-left">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Kode</th>
                                <th class="px-4 py-3 font-semibold">Program Studi</th>
                                <th class="px-4 py-3 font-semibold">Fakultas</th>
                                <th class="px-4 py-3 font-semibold text-right">Skor Minimal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/[0.05] bg-white">
                            <template x-for="row in paginatedSkor" :key="(row.fakultas_kode || '') + '-' + (row.prodi_kode || row.prodi_nama)">
                                <tr class="hover:bg-[#FAFAFB]">
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums text-[#6E6E73]" x-text="row.prodi_kode || '-'"></td>
                                    <td class="px-4 py-3 font-medium text-[#1D1D1F]" x-text="row.prodi_nama || '-'"></td>
                                    <td class="px-4 py-3 text-[#6E6E73]" x-text="row.fakultas_nama || '-'"></td>
                                    <td class="px-4 py-3 text-right tabular-nums">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-[#F5F5F7] font-semibold text-[#1D1D1F]" x-text="row.skor_minimal ?? '-'"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Minimal Skor Prodi --}}
                <div x-show="filteredSkor.length > 0" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1 text-xs text-[#6E6E73]">
                    <div class="flex flex-wrap items-center gap-3 tabular-nums">
                        <span>
                            Menampilkan <strong class="text-[#1D1D1F]" x-text="skorStartIndex"></strong> - <strong class="text-[#1D1D1F]" x-text="skorEndIndex"></strong> dari <strong class="text-[#1D1D1F]" x-text="filteredSkor.length"></strong> prodi
                        </span>
                        <label for="skor-per-page" class="sr-only">Baris per halaman</label>
                        <select
                            id="skor-per-page"
                            x-model.number="skorPerPage"
                            @change="skorPage = 1"
                            class="min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3 py-1.5 text-xs text-[#1D1D1F] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="10">10 / halaman</option>
                            <option value="25">25 / halaman</option>
                            <option value="50">50 / halaman</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 tabular-nums">
                        <button
                            type="button"
                            @click="skorPage = Math.max(1, skorPage - 1)"
                            :disabled="skorPage <= 1"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            Sebelumnya
                        </button>
                        <span class="px-2 font-medium text-[#1D1D1F]">
                            Hal <span x-text="skorPage"></span> / <span x-text="skorTotalPages"></span>
                        </span>
                        <button
                            type="button"
                            @click="skorPage = Math.min(skorTotalPages, skorPage + 1)"
                            :disabled="skorPage >= skorTotalPages"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] transition-colors cursor-pointer disabled:opacity-40 disabled:pointer-events-none focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>

            {{-- TAB 4: INFORMASI, FAQ & BANK --}}
            <div x-show="activeTab === 'informasi'" class="p-5 sm:p-6 space-y-8" style="display: none;">
                {{-- Informasi Publik --}}
                <section class="space-y-3">
                    <div>
                        <h3 class="text-base font-semibold text-[#1D1D1F]">Informasi &amp; Pengumuman</h3>
                        <p class="text-xs text-[#6E6E73] mt-0.5">Ketentuan dan informasi resmi pelaksanaan layanan dari SIMPATI</p>
                    </div>
                    @if(empty($informasi))
                        <div class="rounded-xl border border-black/[0.06] bg-[#FAFAFB] p-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#6E6E73]">
                            <span>Belum ada informasi publik yang tersedia dari SIMPATI.</span>
                            <a href="{{ route('simpati.index', ['tahun' => $tahun, 'refresh' => 1]) }}" class="inline-flex items-center min-h-[44px] px-3.5 rounded-xl border border-black/[0.1] bg-white font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]">
                                Muat Ulang Data
                            </a>
                        </div>
                    @else
                        <ol class="space-y-2.5">
                            @foreach($informasi as $idx => $info)
                                <li class="rounded-xl border border-black/[0.06] bg-[#FAFAFB] px-4 py-3 text-xs sm:text-sm text-[#1D1D1F] flex items-start gap-3">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white border border-black/[0.08] text-[11px] font-semibold text-[#6E6E73] shrink-0 tabular-nums">
                                        {{ $idx + 1 }}
                                    </span>
                                    <div class="prose prose-sm max-w-none text-[#1D1D1F] [&_p]:m-0">
                                        {!! $info['informasi_html'] ?: e($info['informasi'] ?? '-') !!}
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>

                {{-- Bank Pembayaran Aktif --}}
                <section class="space-y-3 pt-4 border-t border-black/[0.06]">
                    <div>
                        <h3 class="text-base font-semibold text-[#1D1D1F]">Bank Pembayaran Aktif</h3>
                        <p class="text-xs text-[#6E6E73] mt-0.5">Kanal pembayaran resmi yang aktif pada SIMPATI</p>
                    </div>
                    @if(empty($bank))
                        <div class="rounded-xl border border-black/[0.06] bg-[#FAFAFB] p-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#6E6E73]">
                            <span>Belum ada data bank pembayaran aktif dari SIMPATI.</span>
                            <a href="{{ route('simpati.index', ['tahun' => $tahun, 'refresh' => 1]) }}" class="inline-flex items-center min-h-[44px] px-3.5 rounded-xl border border-black/[0.1] bg-white font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]">
                                Muat Ulang Data
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach($bank as $b)
                                <div class="rounded-xl border border-black/[0.07] bg-[#FAFAFB] p-4 flex flex-col justify-between gap-2">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-semibold text-[#1D1D1F]">
                                                {{ $b['nama'] ?? '-' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-white border border-black/[0.08] text-[11px] font-semibold text-[#0071E3]">
                                                {{ $b['kode'] ?? $b['nama_singkat'] ?? '-' }}
                                            </span>
                                        </div>
                                        <p class="text-xs font-medium text-[#6E6E73] mt-1">
                                            {{ $b['pembayaran_nama'] ?? '-' }}
                                        </p>
                                    </div>
                                    @if(!empty($b['catatan']))
                                        <p class="text-xs text-[#6E6E73] pt-2 border-t border-black/[0.05] leading-relaxed">
                                            {{ $b['catatan'] }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- FAQ --}}
                <section class="space-y-3 pt-4 border-t border-black/[0.06]">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-[#1D1D1F]">Pertanyaan Umum (FAQ)</h3>
                            <p class="text-xs text-[#6E6E73] mt-0.5">Daftar pertanyaan yang sering diajukan peserta SIMPATI</p>
                        </div>
                        <div class="w-full sm:w-72">
                            <label for="faq-search" class="sr-only">Cari FAQ</label>
                            <input
                                id="faq-search"
                                type="search"
                                x-model="faqSearch"
                                placeholder="Cari pertanyaan atau jawaban..."
                                class="w-full min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3.5 py-2 text-xs text-[#1D1D1F] placeholder-[#6E6E73] focus:bg-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                            >
                        </div>
                    </div>

                    <div x-show="filteredFaq.length === 0" class="py-8 text-center text-xs text-[#6E6E73]" style="display: none;">
                        Tidak ada FAQ yang cocok dengan kata kunci tersebut.
                    </div>

                    <div class="divide-y divide-black/[0.06] rounded-xl border border-black/[0.06] overflow-hidden">
                        <template x-for="item in filteredFaq" :key="item.id || item.pertanyaan">
                            <div class="bg-white">
                                <button
                                    type="button"
                                    @click="toggleFaq(item.id || item.pertanyaan)"
                                    :aria-expanded="openFaqId === (item.id || item.pertanyaan)"
                                    class="w-full min-h-[48px] px-4 py-3.5 text-left flex items-center justify-between gap-4 hover:bg-[#FAFAFB] transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-inset"
                                >
                                    <span class="text-xs sm:text-sm font-medium text-[#1D1D1F]" x-text="item.pertanyaan || '-'"></span>
                                    <i
                                        class="fa-solid fa-chevron-down text-xs text-[#6E6E73] transition-transform duration-150 shrink-0"
                                        :class="openFaqId === (item.id || item.pertanyaan) ? 'rotate-180' : ''"
                                    ></i>
                                </button>
                                <div
                                    x-show="openFaqId === (item.id || item.pertanyaan)"
                                    class="px-4 pb-4 text-xs sm:text-sm text-[#4B4B50] leading-relaxed [&_p]:mb-2 [&_p:last-child]:mb-0"
                                    x-html="item.jawaban_html || ''"
                                    style="display: none;"
                                ></div>
                            </div>
                        </template>
                    </div>
                </section>
            </div>
        </div>

        {{-- Modal Detail Jalur + Ringkasan Kuota + Sesi --}}
        <div
            x-show="detailModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="simpati-detail-title"
            @click.self="closeDetailModal()"
            style="display: none;"
        >
            <div class="bg-white rounded-2xl border border-black/[0.08] shadow-xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-black/[0.06] flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="simpati-detail-title" class="text-base sm:text-lg font-semibold text-[#1D1D1F] truncate" x-text="detailData?.jalur_nama || 'Detail Jalur'"></h2>
                        <p class="text-xs text-[#6E6E73]" x-show="detailData" x-text="'Kode ' + (detailData?.jalur_kode || '-') + ' • ' + (detailData?.kategori || '-')"></p>
                    </div>
                    <button
                        type="button"
                        x-ref="detailCloseBtn"
                        @click="closeDetailModal()"
                        class="flex h-11 w-11 items-center justify-center rounded-xl text-[#6E6E73] hover:bg-black/[0.05] hover:text-[#1D1D1F] cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        aria-label="Tutup detail jalur"
                    >
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-5 text-xs sm:text-sm">
                    <div x-show="detailLoading" role="status" class="space-y-4">
                        <p class="text-xs text-[#6E6E73]">Memuat detail jalur dan ringkasan kuota...</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="h-16 rounded-xl skeleton-shimmer"></div>
                            <div class="h-16 rounded-xl skeleton-shimmer"></div>
                            <div class="h-16 rounded-xl skeleton-shimmer"></div>
                            <div class="h-16 rounded-xl skeleton-shimmer"></div>
                        </div>
                        <div class="h-20 rounded-xl skeleton-shimmer"></div>
                        <div class="h-24 rounded-xl skeleton-shimmer"></div>
                    </div>

                    <div x-show="detailError && !detailLoading" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-800">
                        <p x-text="detailError"></p>
                    </div>

                    <template x-if="!detailLoading && !detailError && detailData">
                        <div class="space-y-5">
                            {{-- Ringkasan Kuota --}}
                            <div x-show="detailData.kuota_ringkasan" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="rounded-xl bg-[#F5F5F7] p-3">
                                    <span class="block text-[11px] text-[#6E6E73]">Total Kuota</span>
                                    <span class="text-base font-semibold text-[#1D1D1F] tabular-nums" x-text="formatNumber(detailData.kuota_ringkasan?.total_kuota)"></span>
                                </div>
                                <div class="rounded-xl bg-[#F5F5F7] p-3">
                                    <span class="block text-[11px] text-[#6E6E73]">Terisi</span>
                                    <span class="text-base font-semibold text-[#1D1D1F] tabular-nums" x-text="formatNumber(detailData.kuota_ringkasan?.total_terisi)"></span>
                                </div>
                                <div class="rounded-xl bg-[#F5F5F7] p-3">
                                    <span class="block text-[11px] text-[#6E6E73]">Sisa</span>
                                    <span class="text-base font-semibold text-[#0071E3] tabular-nums" x-text="formatNumber(detailData.kuota_ringkasan?.total_sisa)"></span>
                                </div>
                                <div class="rounded-xl bg-[#F5F5F7] p-3">
                                    <span class="block text-[11px] text-[#6E6E73]">Status</span>
                                    <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded-md border text-[11px] font-medium capitalize" :class="badgeClass(detailData.kuota_ringkasan?.status_kuota)" x-text="detailData.kuota_ringkasan?.status_kuota || '-'"></span>
                                </div>
                            </div>

                            {{-- Deskripsi & Benefit --}}
                            <div x-show="detailData.jalur_deskripsi_html" class="space-y-1">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-[#6E6E73]">Deskripsi</h3>
                                <div class="rounded-xl border border-black/[0.06] bg-[#FAFAFB] p-3.5 text-xs sm:text-sm text-[#1D1D1F] [&_h2]:text-sm [&_h2]:font-semibold [&_p]:mb-1.5 [&_p:last-child]:mb-0" x-html="detailData.jalur_deskripsi_html"></div>
                            </div>

                            <div x-show="detailData.jalur_benefit_html" class="space-y-1">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-[#6E6E73]">Benefit</h3>
                                <div class="rounded-xl border border-black/[0.06] bg-[#FAFAFB] p-3.5 text-xs sm:text-sm text-[#1D1D1F] [&_p]:m-0" x-html="detailData.jalur_benefit_html"></div>
                            </div>

                            {{-- Biaya & Lokasi --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="rounded-xl border border-black/[0.06] p-3.5 space-y-1">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#6E6E73]">Biaya</span>
                                    <p class="text-xs text-[#1D1D1F]">Civitas: <strong class="tabular-nums" x-text="formatRupiah(detailData.biaya_civitas)"></strong></p>
                                    <p class="text-xs text-[#1D1D1F]">Umum: <strong class="tabular-nums" x-text="formatRupiah(detailData.biaya_umum)"></strong></p>
                                </div>
                                <div class="rounded-xl border border-black/[0.06] p-3.5 space-y-1">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#6E6E73]">Lokasi</span>
                                    <p class="text-xs font-medium text-[#1D1D1F]" x-text="detailData.lokasi?.nama || '-'"></p>
                                    <p class="text-[11px] text-[#6E6E73]" x-text="detailData.lokasi?.alamat || ''"></p>
                                </div>
                            </div>

                            {{-- Persyaratan --}}
                            <div x-show="Array.isArray(detailData.persyaratan) && detailData.persyaratan.length > 0" class="space-y-2">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-[#6E6E73]">Persyaratan</h3>
                                <ul class="space-y-1.5">
                                    <template x-for="(syarat, idx) in detailData.persyaratan" :key="idx">
                                        <li class="rounded-lg bg-[#F5F5F7] px-3 py-2 text-xs text-[#1D1D1F] flex items-center justify-between gap-2">
                                            <div>
                                                <span class="font-medium" x-text="syarat.label || '-'"></span>
                                                <span class="text-[#6E6E73]" x-show="syarat.catatan" x-text="' (' + syarat.catatan + ')'"></span>
                                            </div>
                                            <span class="text-[11px] uppercase text-[#6E6E73]" x-text="syarat.tipe || ''"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            {{-- Jadwal Sesi untuk Jalur ini --}}
                            <div class="space-y-2">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-[#6E6E73]">
                                    Sesi Mendatang (<span x-text="detailJadwal.length"></span>)
                                </h3>
                                <div x-show="detailJadwal.length === 0" class="text-xs text-[#6E6E73] py-2">
                                    Belum ada jadwal sesi mendatang untuk jalur ini.
                                </div>
                                <div x-show="detailJadwal.length > 0" class="space-y-2">
                                    <template x-for="sesi in detailJadwal" :key="sesi.sesi_id || (sesi.tanggal + sesi.sesi_kode)">
                                        <div class="rounded-xl border border-black/[0.06] px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs">
                                            <div>
                                                <p class="font-medium text-[#1D1D1F] tabular-nums" x-text="(sesi.tanggal || '-') + ' • ' + formatTimeRange(sesi.waktu_mulai, sesi.waktu_selesai)"></p>
                                                <p class="text-[#6E6E73]" x-text="(sesi.sesi || '-') + ' - ' + (sesi.ruangan || '-')"></p>
                                            </div>
                                            <div class="text-right tabular-nums shrink-0">
                                                <p class="font-semibold text-[#1D1D1F]" x-text="'Sisa ' + formatNumber(sesi.sisa) + ' / ' + formatNumber(sesi.kuota)"></p>
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[10px] font-medium capitalize" :class="badgeClass(sesi.status_kuota)" x-text="sesi.status_kuota || '-'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function simpatiPage(initial) {
            return {
                activeTab: 'jalur',
                tahun: initial.tahun,
                statistik: initial.statistik,
                statistikLoading: false,
                statistikError: null,
                chartInstance: null,

                jalur: Array.isArray(initial.jalur) ? initial.jalur : [],
                jalurSearch: '',
                jalurJenis: '',
                jalurGrup: '',

                jadwalList: Array.isArray(initial.jadwal) ? initial.jadwal : [],
                jadwalLoading: false,
                jadwalError: null,
                jadwalFilter: {
                    jalur_kode: '',
                    tanggal_mulai: '',
                    tanggal_akhir: '',
                },

                minimalSkor: Array.isArray(initial.minimalSkor) ? initial.minimalSkor : [],
                skorSearch: '',
                skorFakultas: '',
                skorPage: 1,
                skorPerPage: 10,

                faq: Array.isArray(initial.faq) ? initial.faq : [],
                faqSearch: '',
                openFaqId: null,

                detailModalOpen: false,
                detailLoading: false,
                detailError: null,
                detailData: null,
                detailJadwal: [],
                lastFocusedEl: null,

                endpoints: initial.endpoints,

                init() {
                    this.$nextTick(() => {
                        requestAnimationFrame(() => this.renderStatistikChart());
                    });
                },

                get hasStatistikBulanan() {
                    return this.statistik && Array.isArray(this.statistik.pendaftar_per_bulan) && this.statistik.pendaftar_per_bulan.length > 0;
                },

                get kpiTotalPendaftar() {
                    if (!this.statistik || !Array.isArray(this.statistik.pendaftar_per_bulan)) return null;
                    return this.statistik.pendaftar_per_bulan.reduce((sum, r) => sum + Number(r.total_pendaftar || 0), 0);
                },

                get kpiSudahBayar() {
                    if (!this.statistik || !Array.isArray(this.statistik.pendaftar_per_bulan)) return null;
                    return this.statistik.pendaftar_per_bulan.reduce((sum, r) => sum + Number(r.sudah_bayar || 0), 0);
                },

                get kpiPctBayar() {
                    if (!this.kpiTotalPendaftar || this.kpiTotalPendaftar <= 0 || this.kpiSudahBayar === null) return null;
                    return Math.round((this.kpiSudahBayar / this.kpiTotalPendaftar) * 1000) / 10;
                },

                get filteredJalur() {
                    const q = this.jalurSearch.trim().toLowerCase();
                    return this.jalur.filter((item) => {
                        if (this.jalurJenis && String(item.jalur_jenis || '').toLowerCase() !== this.jalurJenis) return false;
                        if (this.jalurGrup && String(item.jalur_grup || '').toLowerCase() !== this.jalurGrup) return false;
                        if (q !== '') {
                            const hay = [item.jalur_nama, item.jalur_kode, item.kategori, item.lokasi?.nama].join(' ').toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    });
                },

                get filteredSkor() {
                    const q = this.skorSearch.trim().toLowerCase();
                    return this.minimalSkor.filter((row) => {
                        if (this.skorFakultas && String(row.fakultas_kode || '') !== this.skorFakultas) return false;
                        if (q !== '') {
                            const hay = [row.prodi_nama, row.prodi_kode, row.fakultas_nama].join(' ').toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    });
                },

                get skorTotalPages() {
                    return Math.max(1, Math.ceil(this.filteredSkor.length / this.skorPerPage));
                },

                get paginatedSkor() {
                    const safePage = Math.min(this.skorPage, this.skorTotalPages);
                    const start = (safePage - 1) * this.skorPerPage;
                    return this.filteredSkor.slice(start, start + this.skorPerPage);
                },

                get skorStartIndex() {
                    if (this.filteredSkor.length === 0) return 0;
                    const safePage = Math.min(this.skorPage, this.skorTotalPages);
                    return ((safePage - 1) * this.skorPerPage) + 1;
                },

                get skorEndIndex() {
                    const safePage = Math.min(this.skorPage, this.skorTotalPages);
                    return Math.min(safePage * this.skorPerPage, this.filteredSkor.length);
                },

                get filteredFaq() {
                    const q = this.faqSearch.trim().toLowerCase();
                    if (q === '') return this.faq;
                    return this.faq.filter((item) => {
                        const hay = [item.pertanyaan, item.jawaban].join(' ').toLowerCase();
                        return hay.includes(q);
                    });
                },

                toggleFaq(id) {
                    this.openFaqId = this.openFaqId === id ? null : id;
                },

                async loadStatistik() {
                    this.statistikLoading = true;
                    this.statistikError = null;
                    try {
                        const res = await fetch(`${this.endpoints.statistik}?tahun=${encodeURIComponent(this.tahun)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const json = await res.json();
                        if (!res.ok || !json.status) {
                            throw new Error(json.message || 'Gagal memuat statistik SIMPATI.');
                        }
                        this.statistik = json.data;
                        this.$nextTick(() => this.renderStatistikChart());
                    } catch (err) {
                        this.statistikError = err.message || 'Gagal memuat statistik SIMPATI.';
                    } finally {
                        this.statistikLoading = false;
                    }
                },

                renderStatistikChart() {
                    const canvas = document.getElementById('simpati-statistik-chart');
                    if (!canvas || typeof window.Chart === 'undefined') return;
                    if (this.chartInstance) {
                        this.chartInstance.destroy();
                        this.chartInstance = null;
                    }
                    if (!this.hasStatistikBulanan) return;

                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const rows = [...this.statistik.pendaftar_per_bulan].sort((a, b) => Number(a.bulan) - Number(b.bulan));
                    const labels = rows.map((r) => monthNames[(Number(r.bulan) || 1) - 1] || `Bln ${r.bulan}`);
                    const totalData = rows.map((r) => Number(r.total_pendaftar || 0));
                    const bayarData = rows.map((r) => Number(r.sudah_bayar || 0));

                    this.chartInstance = new window.Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [
                                {
                                    label: 'Total Pendaftar',
                                    data: totalData,
                                    backgroundColor: '#0071E3',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                },
                                {
                                    label: 'Sudah Bayar',
                                    data: bayarData,
                                    backgroundColor: '#10B981',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: 400,
                                easing: 'easeOutQuart',
                            },
                            animations: {
                                x: { duration: 0 },
                                width: { duration: 0 },
                            },
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        usePointStyle: true,
                                        boxWidth: 8,
                                        font: { size: 12, weight: '500' },
                                        color: '#475569',
                                        padding: 16,
                                    },
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(15, 23, 42, 0.92)',
                                    padding: 10,
                                    cornerRadius: 8,
                                    callbacks: {
                                        label: (ctx) => ` ${ctx.dataset.label}: ${Number(ctx.parsed.y || 0).toLocaleString('id-ID')}`,
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: { color: '#475569', font: { size: 11 } },
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#F1F5F9' },
                                    ticks: {
                                        color: '#64748B',
                                        font: { size: 11 },
                                        callback: (v) => Number(v).toLocaleString('id-ID'),
                                    },
                                },
                            },
                        },
                    });
                },

                async fetchJadwal() {
                    this.jadwalLoading = true;
                    this.jadwalError = null;
                    try {
                        const params = new URLSearchParams();
                        if (this.jadwalFilter.jalur_kode) params.set('jalur_kode', this.jadwalFilter.jalur_kode);
                        if (this.jadwalFilter.tanggal_mulai) params.set('tanggal_mulai', this.jadwalFilter.tanggal_mulai);
                        if (this.jadwalFilter.tanggal_akhir) params.set('tanggal_akhir', this.jadwalFilter.tanggal_akhir);
                        params.set('limit', '100');

                        const res = await fetch(`${this.endpoints.jadwal}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const json = await res.json();
                        if (!res.ok || !json.status) {
                            throw new Error(json.message || 'Gagal memuat jadwal dari SIMPATI.');
                        }
                        this.jadwalList = Array.isArray(json.data) ? json.data : [];
                    } catch (err) {
                        this.jadwalError = err.message || 'Gagal memuat jadwal dari SIMPATI.';
                    } finally {
                        this.jadwalLoading = false;
                    }
                },

                resetJadwalFilter() {
                    this.jadwalFilter = { jalur_kode: '', tanggal_mulai: '', tanggal_akhir: '' };
                    this.fetchJadwal();
                },

                async openDetailModal(jalurId, triggerEl = null) {
                    if (!jalurId) return;
                    this.lastFocusedEl = triggerEl || document.activeElement;
                    this.detailModalOpen = true;
                    this.detailLoading = true;
                    this.detailError = null;
                    this.detailData = null;
                    this.detailJadwal = [];
                    this.$nextTick(() => this.$refs.detailCloseBtn?.focus());

                    try {
                        const res = await fetch(`${this.endpoints.jalurDetailBase}/${encodeURIComponent(jalurId)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const json = await res.json();
                        if (!res.ok || !json.status) {
                            throw new Error(json.message || 'Gagal mengambil detail jalur.');
                        }
                        this.detailData = json.data;
                        this.detailJadwal = Array.isArray(json.jadwal) ? json.jadwal : [];
                    } catch (err) {
                        this.detailError = err.message || 'Gagal mengambil detail jalur.';
                    } finally {
                        this.detailLoading = false;
                    }
                },

                closeDetailModal() {
                    if (!this.detailModalOpen) return;
                    this.detailModalOpen = false;
                    const el = this.lastFocusedEl;
                    this.lastFocusedEl = null;
                    this.$nextTick(() => el?.focus?.());
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const n = Number(val);
                    return Number.isFinite(n) ? n.toLocaleString('id-ID') : '-';
                },

                formatRupiah(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const n = Number(val);
                    return Number.isFinite(n) ? 'Rp ' + n.toLocaleString('id-ID') : '-';
                },

                formatDateRange(start, end) {
                    const s = start ? String(start).slice(0, 10) : '';
                    const e = end ? String(end).slice(0, 10) : '';
                    if (!s && !e) return '-';
                    if (s === e) return s;
                    return `${s || '-'} s.d. ${e || '-'}`;
                },

                formatTimeRange(start, end) {
                    const s = start ? String(start).slice(0, 5) : '';
                    const e = end ? String(end).slice(0, 5) : '';
                    if (!s && !e) return '-';
                    return `${s || '-'} - ${e || '-'}`;
                },

                badgeClass(status) {
                    switch (String(status || '').toLowerCase()) {
                        case 'tersedia':
                            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                        case 'hampir penuh':
                            return 'bg-amber-50 text-amber-800 border-amber-200';
                        case 'penuh':
                            return 'bg-rose-50 text-rose-800 border-rose-200';
                        default:
                            return 'bg-slate-100 text-slate-700 border-slate-200';
                    }
                },
            };
        }
    </script>
    @endpush
</x-layout>
