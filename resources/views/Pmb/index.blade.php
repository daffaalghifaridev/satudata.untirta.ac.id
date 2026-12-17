<x-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    @php
        $fmtNum = static fn ($val) => $val !== null ? number_format((int) $val, 0, ',', '.') : '-';
        $fmtPct = static fn ($val) => $val !== null ? number_format((float) $val, 1, ',', '.') . '%' : '-';

        $genderFakultas = $selected['gender_fakultas'] ?? [];
        $regFakultas = $selected['registrasi_fakultas'] ?? [];
        $regJenjang = $selected['registrasi_jenjang'] ?? [];
        $regJalur = $selected['registrasi_jalur'] ?? [];
        $regProdi = $selected['registrasi_prodi'] ?? [];
        $jalurFakultas = $selected['jalur_fakultas'] ?? ['columns' => [], 'rows' => [], 'totals' => []];

        $hasJenjangOrJalur = !empty($regJenjang) || !empty($regJalur);
        $minYear = !empty($availableYears) ? min($availableYears) : 2020;
        $maxYear = !empty($availableYears) ? max($availableYears) : 2026;
        $refreshUrl = route('pmb.index', ['tahun' => $selectedYear, 'refresh' => 1]);
    @endphp

    <div
        x-data="pmbPage({
            selectedYear: {{ (int) $selectedYear }},
            trend: @js($trend),
            genderFakultas: @js($genderFakultas),
            regProdi: @js($regProdi),
        })"
        class="space-y-6"
    >
        {{-- Header & Filter Tahun --}}
        <div class="rounded-2xl border border-black/[0.06] bg-white px-5 py-4 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#1D1D1F]">
                        PMB: Penerimaan Mahasiswa Baru
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6E6E73] mt-1">
                        Statistik peminat, kelulusan, progres registrasi, jalur masuk, dan sebaran mahasiswa baru UNTIRTA tahun {{ $minYear }} sampai {{ $maxYear }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <form method="GET" action="{{ route('pmb.index') }}" class="flex items-center gap-2">
                        <label for="pmb-tahun-select" class="sr-only">Pilih Tahun PMB</label>
                        <select
                            id="pmb-tahun-select"
                            name="tahun"
                            onchange="this.form.submit()"
                            class="min-h-[44px] rounded-xl border border-black/[0.1] bg-[#F5F5F7] px-3.5 py-2 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-1"
                        >
                            @foreach($availableYears as $yr)
                                <option value="{{ $yr }}" @selected($yr === $selectedYear)>PMB {{ $yr }}</option>
                            @endforeach
                        </select>
                    </form>

                    <a
                        href="{{ $refreshUrl }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-[#0071E3] px-4 py-2 text-xs font-medium text-white hover:bg-[#0077ED] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                    >
                        <i class="fa-solid fa-rotate text-[11px]"></i>
                        <span>Muat Ulang Data</span>
                    </a>
                </div>
            </div>

            <div class="pt-3 border-t border-black/[0.05] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E6E73]">
                <span>
                    Menampilkan rincian tahun <strong class="text-[#1D1D1F] tabular-nums">{{ $selectedYear }}</strong> dengan tren historis {{ $minYear }} sampai {{ $maxYear }}.
                </span>
                <a
                    href="{{ $selected['source_url'] ?? 'https://tirtareg.github.io/26pmb/' }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-medium text-[#0071E3] hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] rounded"
                >
                    Sumber: Registrasi UNTIRTA ({{ $selectedYear }})
                </a>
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
                        <p class="font-semibold">Sebagian data PMB belum dapat diambil dari sumber.</p>
                        <p class="text-amber-800 mt-0.5">
                            Tahun terdampak: {{ implode(', ', array_keys($errors)) }}.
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

        {{-- KPI Asimetris Tahun Terpilih --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-5 bg-white rounded-2xl border border-black/[0.08] p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-[#6E6E73]">Mahasiswa Baru Diterima ({{ $selectedYear }})</span>
                        <h2 class="text-3xl sm:text-4xl font-semibold text-[#1D1D1F] mt-1.5 tracking-tight tabular-nums">
                            {{ $fmtNum($kpi['diterima']) }}
                        </h2>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-medium text-[#6E6E73]">Total Peminat</span>
                        <p class="text-xl sm:text-2xl font-semibold text-[#0071E3] mt-1.5 tabular-nums">
                            {{ $fmtNum($kpi['peminat']) }}
                        </p>
                    </div>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E6E73] tabular-nums">
                    <span>
                        Lulus seleksi:
                        <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['lulus']) }}</strong>
                        ({{ $fmtPct($kpi['pct_lulus']) }})
                    </span>
                    <span>
                        Rasio diterima:
                        <strong class="text-emerald-700">{{ $fmtPct($kpi['pct_registrasi']) }}</strong>
                    </span>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Registrasi Berkas ({{ $selectedYear }})</span>
                    <h2 class="text-2xl sm:text-3xl font-semibold text-emerald-700 mt-1.5 tracking-tight tabular-nums">
                        {{ $fmtNum($kpi['registrasi_ya']) }}
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-1 tabular-nums">
                        Calon mahasiswa telah menyelesaikan registrasi berkas
                    </p>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Tidak / belum registrasi</span>
                    <strong class="text-amber-700">{{ $fmtNum($kpi['registrasi_tidak']) }}</strong>
                </div>
            </div>

            <div class="lg:col-span-3 bg-[#FAFAFB] rounded-2xl border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="text-xs font-medium text-[#6E6E73]">Sebaran Gender ({{ $selectedYear }})</span>
                    <div class="mt-2 space-y-1.5 text-sm tabular-nums">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-[#6E6E73]">Perempuan</span>
                            <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['perempuan']) }}</strong>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-[#6E6E73]">Laki-Laki</span>
                            <strong class="text-[#1D1D1F]">{{ $fmtNum($kpi['laki_laki']) }}</strong>
                        </div>
                    </div>
                </div>
                <div class="pt-3 border-t border-black/[0.05] flex items-center justify-between text-xs text-[#6E6E73] tabular-nums">
                    <span>Program studi</span>
                    <strong class="text-[#1D1D1F]">{{ count($regProdi) }} prodi</strong>
                </div>
            </div>
        </div>

        {{-- Tren PMB 2020-2026 --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-black/[0.06]">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Tren PMB UNTIRTA ({{ $minYear }} sampai {{ $maxYear }})
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Perbandingan total peminat (sumbu kiri) terhadap jumlah lulus seleksi dan diterima (sumbu kanan) tiap tahun
                    </p>
                </div>
            </div>

            <div class="relative w-full" style="height: 290px;">
                <canvas id="pmb-trend-chart"></canvas>
            </div>

            {{-- Ringkasan Angka Lintas Tahun --}}
            <div class="overflow-x-auto pt-2 border-t border-black/[0.05]">
                <table class="w-full text-left border-collapse text-xs tabular-nums">
                    <thead>
                        <tr class="text-[#6E6E73] border-b border-black/[0.05]">
                            <th class="py-2 pr-4 font-semibold">Tahun</th>
                            <th class="py-2 px-3 text-right font-semibold">Peminat</th>
                            <th class="py-2 px-3 text-right font-semibold">Lulus</th>
                            <th class="py-2 px-3 text-right font-semibold">Registrasi</th>
                            <th class="py-2 px-3 text-right font-semibold">Diterima</th>
                            <th class="py-2 pl-3 text-right font-semibold">L / P</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/[0.04]">
                        @foreach($trend as $row)
                            <tr class="{{ $row['year'] === $selectedYear ? 'bg-[#0071E3]/[0.05] font-semibold' : 'hover:bg-[#FAFAFB]' }}">
                                <td class="py-2 pr-4">
                                    <a
                                        href="{{ route('pmb.index', ['tahun' => $row['year']]) }}"
                                        class="text-[#0071E3] hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] rounded"
                                    >
                                        {{ $row['year'] }}
                                    </a>
                                </td>
                                <td class="py-2 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($row['peminat']) }}</td>
                                <td class="py-2 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($row['lulus']) }}</td>
                                <td class="py-2 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($row['registrasi_ya']) }}</td>
                                <td class="py-2 px-3 text-right text-emerald-700">{{ $fmtNum($row['diterima']) }}</td>
                                <td class="py-2 pl-3 text-right text-[#6E6E73]">{{ $fmtNum($row['laki_laki']) }} / {{ $fmtNum($row['perempuan']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Sebaran Fakultas & Progres Registrasi per Fakultas --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-6 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-4 border-b border-black/[0.06]">
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Sebaran Mahasiswa Baru per Fakultas ({{ $selectedYear }})
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Komposisi mahasiswa laki-laki dan perempuan di tiap fakultas
                    </p>
                </div>

                @if(!empty($genderFakultas))
                    <div class="relative w-full mt-5" style="height: 290px;">
                        <canvas id="pmb-gender-chart"></canvas>
                    </div>
                @else
                    <div class="flex-1 flex items-center justify-center py-12 text-xs text-[#6E6E73]">
                        Data sebaran fakultas belum tersedia.
                    </div>
                @endif
            </div>

            <div class="lg:col-span-6 bg-white rounded-2xl border border-black/[0.06] p-5 sm:p-6 flex flex-col">
                <div class="pb-4 border-b border-black/[0.06]">
                    <h2 class="text-base sm:text-lg font-semibold text-[#1D1D1F] tracking-tight">
                        Progres Registrasi per Fakultas ({{ $selectedYear }})
                    </h2>
                    <p class="text-xs text-[#6E6E73] mt-0.5">
                        Jumlah peminat, lulus seleksi, registrasi berkas, dan diterima tiap fakultas
                    </p>
                </div>

                @if(!empty($regFakultas))
                    <div class="overflow-x-auto mt-3">
                        <table class="w-full text-left border-collapse text-xs sm:text-sm tabular-nums">
                            <thead>
                                <tr class="border-b border-black/[0.06] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                    <th class="py-2.5 pr-3">Fakultas</th>
                                    <th class="py-2.5 px-2 text-right">Peminat</th>
                                    <th class="py-2.5 px-2 text-right">Lulus</th>
                                    <th class="py-2.5 px-2 text-right">Reg.</th>
                                    <th class="py-2.5 pl-2 text-right">Diterima</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/[0.05]">
                                @foreach($regFakultas as $f)
                                    <tr class="hover:bg-[#FAFAFB]">
                                        <td class="py-2.5 pr-3 font-medium text-[#1D1D1F]">{{ $f['label'] }}</td>
                                        <td class="py-2.5 px-2 text-right text-[#6E6E73]">{{ $fmtNum($f['peminat']) }}</td>
                                        <td class="py-2.5 px-2 text-right text-[#1D1D1F]">{{ $fmtNum($f['lulus']) }}</td>
                                        <td class="py-2.5 px-2 text-right text-[#1D1D1F]">{{ $fmtNum($f['ya']) }}</td>
                                        <td class="py-2.5 pl-2 text-right font-semibold text-emerald-700">{{ $fmtNum($f['diterima']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="flex-1 flex items-center justify-center py-12 text-xs text-[#6E6E73]">
                        Data progres registrasi fakultas belum tersedia.
                    </div>
                @endif
            </div>
        </div>

        {{-- Detail Tabbed Section: Prodi, Jalur Masuk, Jenjang --}}
        <div class="bg-white rounded-2xl border border-black/[0.06] overflow-hidden">
            <div class="px-5 pt-4 border-b border-black/[0.06] flex flex-wrap items-center gap-2" role="tablist" aria-label="Rincian Data PMB">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'prodi'"
                    @click="activeTab = 'prodi'"
                    class="min-h-[44px] px-4 py-2 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                    :class="activeTab === 'prodi' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                >
                    Program Studi ({{ count($regProdi) }})
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'jalur'"
                    @click="activeTab = 'jalur'"
                    class="min-h-[44px] px-4 py-2 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                    :class="activeTab === 'jalur' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                >
                    Jalur Masuk per Fakultas
                </button>

                @if($hasJenjangOrJalur)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'jenjang'"
                        @click="activeTab = 'jenjang'"
                        class="min-h-[44px] px-4 py-2 text-xs sm:text-sm font-medium border-b-2 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        :class="activeTab === 'jenjang' ? 'border-[#0071E3] text-[#0071E3]' : 'border-transparent text-[#6E6E73] hover:text-[#1D1D1F]'"
                    >
                        Rekap Jenjang &amp; Jalur
                    </button>
                @endif
            </div>

            {{-- Tab 1: Program Studi --}}
            <div x-show="activeTab === 'prodi'">
                <div class="px-5 py-4 border-b border-black/[0.06] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-[#FAFAFB]/60">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <label for="pmb-prodi-fakultas" class="sr-only">Filter fakultas</label>
                        <select
                            id="pmb-prodi-fakultas"
                            x-model="prodiFakultas"
                            @change="prodiPage = 1"
                            class="h-10 rounded-xl border border-black/[0.1] bg-white px-3 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="">Semua Fakultas</option>
                            @foreach($prodiFakultasList as $fk)
                                <option value="{{ $fk }}">{{ $fk }}</option>
                            @endforeach
                        </select>

                        <label for="pmb-prodi-jenjang" class="sr-only">Filter jenjang</label>
                        <select
                            id="pmb-prodi-jenjang"
                            x-model="prodiJenjang"
                            @change="prodiPage = 1"
                            class="h-10 rounded-xl border border-black/[0.1] bg-white px-3 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="">Semua Jenjang</option>
                            @foreach($prodiJenjangList as $jj)
                                <option value="{{ $jj }}">{{ $jj }}</option>
                            @endforeach
                        </select>

                        <label for="pmb-prodi-perpage" class="sr-only">Jumlah baris per halaman</label>
                        <select
                            id="pmb-prodi-perpage"
                            x-model.number="prodiPerPage"
                            @change="prodiPage = 1"
                            class="h-10 rounded-xl border border-black/[0.1] bg-white px-3 text-xs font-medium text-[#1D1D1F] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                            <option value="10">10 / hal</option>
                            <option value="20">20 / hal</option>
                            <option value="50">50 / hal</option>
                        </select>
                    </div>

                    <div class="relative w-full lg:w-72 shrink-0">
                        <label for="pmb-prodi-search" class="sr-only">Cari program studi</label>
                        <i class="fa-solid fa-magnifying-glass text-xs text-[#6E6E73] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="pmb-prodi-search"
                            type="search"
                            x-model="prodiSearch"
                            @input="prodiPage = 1"
                            placeholder="Cari program studi..."
                            class="h-10 w-full rounded-xl border border-black/[0.1] bg-white pl-9 pr-3 text-xs text-[#1D1D1F] placeholder:text-[#6E6E73] focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                        >
                    </div>
                </div>

                @if(empty($regProdi))
                    <div class="px-5 py-12 text-center text-xs text-[#6E6E73]">
                        Data progres registrasi program studi belum tersedia.
                    </div>
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm tabular-nums">
                            <thead>
                                <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                    <th class="py-3 px-5">Program Studi</th>
                                    <th class="py-3 px-4">Fakultas</th>
                                    <th class="py-3 px-3">Jenjang</th>
                                    <th class="py-3 px-3 text-right">Peminat</th>
                                    <th class="py-3 px-3 text-right">Lulus</th>
                                    <th class="py-3 px-3 text-right">Registrasi</th>
                                    <th class="py-3 px-5 text-right">Diterima</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/[0.05]">
                                <template x-for="(p, idx) in pagedProdi" :key="p.label + '-' + p.jenjang + '-' + idx">
                                    <tr class="hover:bg-[#FAFAFB]">
                                        <td class="py-3 px-5 font-medium text-[#1D1D1F]" x-text="p.label"></td>
                                        <td class="py-3 px-4 text-xs text-[#6E6E73]" x-text="p.fakultas || '-'"></td>
                                        <td class="py-3 px-3">
                                            <span class="inline-flex items-center rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[11px] font-medium text-[#1D1D1F]" x-text="p.jenjang || '-'"></span>
                                        </td>
                                        <td class="py-3 px-3 text-right text-[#6E6E73]" x-text="formatNumber(p.peminat)"></td>
                                        <td class="py-3 px-3 text-right text-[#1D1D1F]" x-text="formatNumber(p.lulus)"></td>
                                        <td class="py-3 px-3 text-right text-[#1D1D1F]" x-text="formatNumber(p.ya)"></td>
                                        <td class="py-3 px-5 text-right font-semibold text-emerald-700" x-text="formatNumber(p.diterima)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="md:hidden divide-y divide-black/[0.06]">
                        <template x-for="(p, idx) in pagedProdi" :key="p.label + '-' + p.jenjang + '-' + idx">
                            <div class="p-4 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-semibold text-[#1D1D1F]" x-text="p.label"></h3>
                                        <p class="text-[11px] text-[#6E6E73]" x-text="p.fakultas || '-'"></p>
                                    </div>
                                    <span class="rounded-md bg-[#F5F5F7] border border-black/[0.06] px-2 py-0.5 text-[11px] font-medium text-[#1D1D1F] shrink-0" x-text="p.jenjang || '-'"></span>
                                </div>
                                <div class="grid grid-cols-4 gap-2 text-xs tabular-nums">
                                    <div class="rounded-lg bg-[#FAFAFB] p-2 border border-black/[0.05]">
                                        <span class="block text-[10px] text-[#6E6E73]">Peminat</span>
                                        <strong class="text-[#1D1D1F]" x-text="formatNumber(p.peminat)"></strong>
                                    </div>
                                    <div class="rounded-lg bg-[#FAFAFB] p-2 border border-black/[0.05]">
                                        <span class="block text-[10px] text-[#6E6E73]">Lulus</span>
                                        <strong class="text-[#1D1D1F]" x-text="formatNumber(p.lulus)"></strong>
                                    </div>
                                    <div class="rounded-lg bg-[#FAFAFB] p-2 border border-black/[0.05]">
                                        <span class="block text-[10px] text-[#6E6E73]">Reg.</span>
                                        <strong class="text-[#1D1D1F]" x-text="formatNumber(p.ya)"></strong>
                                    </div>
                                    <div class="rounded-lg bg-emerald-50/70 p-2 border border-emerald-200/60">
                                        <span class="block text-[10px] text-emerald-800">Diterima</span>
                                        <strong class="text-emerald-800" x-text="formatNumber(p.diterima)"></strong>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div
                        x-show="filteredProdi.length === 0"
                        class="px-5 py-10 text-center text-xs text-[#6E6E73]"
                        style="display: none;"
                    >
                        Tidak ada program studi yang sesuai dengan filter.
                    </div>

                    {{-- Pagination Program Studi --}}
                    <div
                        x-show="filteredProdi.length > 0"
                        class="px-5 py-3.5 border-t border-black/[0.06] bg-[#FAFAFB] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#6E6E73]"
                    >
                        <span class="tabular-nums">
                            Menampilkan <strong class="text-[#1D1D1F]" x-text="prodiPageStart"></strong> - <strong class="text-[#1D1D1F]" x-text="prodiPageEnd"></strong> dari <strong class="text-[#1D1D1F]" x-text="filteredProdi.length"></strong> program studi
                        </span>

                        <div x-show="prodiTotalPages > 1" class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="prodiPage = Math.max(1, prodiPage - 1)"
                                :disabled="prodiPage <= 1"
                                class="h-9 px-3 rounded-lg border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                            >
                                Sebelumnya
                            </button>

                            <template x-for="num in prodiPageNumbers" :key="num">
                                <button
                                    type="button"
                                    @click="prodiPage = num"
                                    class="h-9 min-w-[36px] px-2.5 rounded-lg border text-xs font-medium tabular-nums transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                                    :class="prodiPage === num ? 'bg-[#0071E3] border-[#0071E3] text-white' : 'bg-white border-black/[0.1] text-[#1D1D1F] hover:bg-[#F5F5F7]'"
                                    x-text="num"
                                ></button>
                            </template>

                            <button
                                type="button"
                                @click="prodiPage = Math.min(prodiTotalPages, prodiPage + 1)"
                                :disabled="prodiPage >= prodiTotalPages"
                                class="h-9 px-3 rounded-lg border border-black/[0.1] bg-white text-xs font-medium text-[#1D1D1F] hover:bg-[#F5F5F7] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Tab 2: Jalur Masuk per Fakultas --}}
            <div x-show="activeTab === 'jalur'" style="display: none;">
                @if(empty($jalurFakultas['rows']))
                    <div class="px-5 py-12 text-center text-xs text-[#6E6E73]">
                        Data rekap jalur masuk per fakultas belum tersedia untuk tahun {{ $selectedYear }}.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs tabular-nums">
                            <thead>
                                <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold text-[#6E6E73]">
                                    <th class="py-3 px-4 sticky left-0 bg-[#FAFAFB] z-10">Fakultas</th>
                                    @foreach($jalurFakultas['columns'] as $col)
                                        <th class="py-3 px-3 text-right whitespace-nowrap">{{ $col }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/[0.05]">
                                @foreach($jalurFakultas['rows'] as $row)
                                    <tr class="hover:bg-[#FAFAFB]">
                                        <td class="py-3 px-4 font-medium text-[#1D1D1F] sticky left-0 bg-white whitespace-nowrap">{{ $row['fakultas'] }}</td>
                                        @foreach($jalurFakultas['columns'] as $col)
                                            <td class="py-3 px-3 text-right {{ strtolower($col) === 'total' ? 'font-semibold text-[#1D1D1F]' : 'text-[#6E6E73]' }}">
                                                {{ $fmtNum($row['values'][$col] ?? null) }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            @if(!empty($jalurFakultas['totals']))
                                <tfoot>
                                    <tr class="border-t border-black/[0.1] bg-[#FAFAFB] font-semibold text-[#1D1D1F]">
                                        <td class="py-3 px-4 sticky left-0 bg-[#FAFAFB]">Total</td>
                                        @foreach($jalurFakultas['columns'] as $col)
                                            <td class="py-3 px-3 text-right">{{ $fmtNum($jalurFakultas['totals'][$col] ?? null) }}</td>
                                        @endforeach
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endif
            </div>

            {{-- Tab 3: Rekap Jenjang & Jalur --}}
            @if($hasJenjangOrJalur)
                <div x-show="activeTab === 'jenjang'" class="p-5 space-y-6" style="display: none;">
                    @if(!empty($regJenjang))
                        <div>
                            <h3 class="text-sm font-semibold text-[#1D1D1F] mb-3">Progres Registrasi per Jenjang ({{ $selectedYear }})</h3>
                            <div class="overflow-x-auto rounded-xl border border-black/[0.06]">
                                <table class="w-full text-left border-collapse text-xs sm:text-sm tabular-nums">
                                    <thead>
                                        <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                            <th class="py-2.5 px-4">Jenjang</th>
                                            <th class="py-2.5 px-3 text-right">Peminat</th>
                                            <th class="py-2.5 px-3 text-right">Lulus</th>
                                            <th class="py-2.5 px-3 text-right">Sudah Reg.</th>
                                            <th class="py-2.5 px-3 text-right">Belum Reg.</th>
                                            <th class="py-2.5 px-4 text-right">Diterima</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-black/[0.05]">
                                        @foreach($regJenjang as $j)
                                            <tr class="hover:bg-[#FAFAFB]">
                                                <td class="py-2.5 px-4 font-medium text-[#1D1D1F]">{{ $j['label'] }}</td>
                                                <td class="py-2.5 px-3 text-right text-[#6E6E73]">{{ $fmtNum($j['peminat']) }}</td>
                                                <td class="py-2.5 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($j['lulus']) }}</td>
                                                <td class="py-2.5 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($j['ya']) }}</td>
                                                <td class="py-2.5 px-3 text-right text-amber-700">{{ $fmtNum($j['tidak']) }}</td>
                                                <td class="py-2.5 px-4 text-right font-semibold text-emerald-700">{{ $fmtNum($j['diterima']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if(!empty($regJalur))
                        <div>
                            <h3 class="text-sm font-semibold text-[#1D1D1F] mb-3">Progres Registrasi per Jalur Masuk ({{ $selectedYear }})</h3>
                            <div class="overflow-x-auto rounded-xl border border-black/[0.06]">
                                <table class="w-full text-left border-collapse text-xs sm:text-sm tabular-nums">
                                    <thead>
                                        <tr class="border-b border-black/[0.06] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6E6E73]">
                                            <th class="py-2.5 px-4">Jalur Masuk</th>
                                            <th class="py-2.5 px-3 text-right">Peminat</th>
                                            <th class="py-2.5 px-3 text-right">Lulus</th>
                                            <th class="py-2.5 px-3 text-right">Sudah Reg.</th>
                                            <th class="py-2.5 px-3 text-right">Belum Reg.</th>
                                            <th class="py-2.5 px-4 text-right">Diterima</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-black/[0.05]">
                                        @foreach($regJalur as $jl)
                                            <tr class="hover:bg-[#FAFAFB]">
                                                <td class="py-2.5 px-4 font-medium text-[#1D1D1F]">{{ $jl['label'] }}</td>
                                                <td class="py-2.5 px-3 text-right text-[#6E6E73]">{{ $fmtNum($jl['peminat']) }}</td>
                                                <td class="py-2.5 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($jl['lulus']) }}</td>
                                                <td class="py-2.5 px-3 text-right text-[#1D1D1F]">{{ $fmtNum($jl['ya']) }}</td>
                                                <td class="py-2.5 px-3 text-right text-amber-700">{{ $fmtNum($jl['tidak']) }}</td>
                                                <td class="py-2.5 px-4 text-right font-semibold text-emerald-700">{{ $fmtNum($jl['diterima']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <script>
        function pmbPage(config) {
            return {
                selectedYear: config.selectedYear,
                trend: Array.isArray(config.trend) ? config.trend : [],
                genderFakultas: Array.isArray(config.genderFakultas) ? config.genderFakultas : [],
                regProdi: Array.isArray(config.regProdi) ? config.regProdi : [],
                activeTab: 'prodi',
                prodiFakultas: '',
                prodiJenjang: '',
                prodiSearch: '',
                prodiPage: 1,
                prodiPerPage: 10,
                charts: {},

                init() {
                    this.$nextTick(() => {
                        this.renderTrendChart();
                        this.renderGenderChart();
                    });
                },

                get filteredProdi() {
                    const q = this.prodiSearch.trim().toLowerCase();
                    return this.regProdi.filter((p) => {
                        if (this.prodiFakultas && p.fakultas !== this.prodiFakultas) return false;
                        if (this.prodiJenjang && p.jenjang !== this.prodiJenjang) return false;
                        if (!q) return true;
                        return String(p.label || '').toLowerCase().includes(q)
                            || String(p.fakultas || '').toLowerCase().includes(q);
                    });
                },

                get prodiTotalPages() {
                    return Math.max(1, Math.ceil(this.filteredProdi.length / this.prodiPerPage));
                },

                get pagedProdi() {
                    const safePage = Math.min(this.prodiPage, this.prodiTotalPages);
                    const start = (safePage - 1) * this.prodiPerPage;
                    return this.filteredProdi.slice(start, start + this.prodiPerPage);
                },

                get prodiPageStart() {
                    if (this.filteredProdi.length === 0) return 0;
                    return (Math.min(this.prodiPage, this.prodiTotalPages) - 1) * this.prodiPerPage + 1;
                },

                get prodiPageEnd() {
                    return Math.min(Math.min(this.prodiPage, this.prodiTotalPages) * this.prodiPerPage, this.filteredProdi.length);
                },

                get prodiPageNumbers() {
                    const total = this.prodiTotalPages;
                    const current = Math.min(this.prodiPage, total);
                    const maxButtons = 5;
                    let start = Math.max(1, current - Math.floor(maxButtons / 2));
                    let end = Math.min(total, start + maxButtons - 1);
                    start = Math.max(1, end - maxButtons + 1);
                    const pages = [];
                    for (let i = start; i <= end; i++) pages.push(i);
                    return pages;
                },

                formatNumber(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    const num = Number(val);
                    if (Number.isNaN(num)) return '-';
                    return new Intl.NumberFormat('id-ID').format(num);
                },

                renderTrendChart() {
                    const canvas = document.getElementById('pmb-trend-chart');
                    if (!canvas || typeof Chart === 'undefined' || this.trend.length === 0) return;

                    if (this.charts.trend) this.charts.trend.destroy();

                    this.charts.trend = new Chart(canvas.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: this.trend.map((r) => String(r.year)),
                            datasets: [
                                {
                                    label: 'Peminat',
                                    data: this.trend.map((r) => r.peminat ?? 0),
                                    borderColor: '#0071E3',
                                    backgroundColor: '#0071E3',
                                    yAxisID: 'yPeminat',
                                    borderWidth: 2.5,
                                    pointRadius: 4,
                                    tension: 0.25,
                                },
                                {
                                    label: 'Lulus Seleksi',
                                    data: this.trend.map((r) => r.lulus ?? 0),
                                    borderColor: '#D97706',
                                    backgroundColor: '#D97706',
                                    yAxisID: 'yMaba',
                                    borderWidth: 2,
                                    pointRadius: 3.5,
                                    borderDash: [5, 4],
                                    tension: 0.25,
                                },
                                {
                                    label: 'Diterima',
                                    data: this.trend.map((r) => r.diterima ?? 0),
                                    borderColor: '#059669',
                                    backgroundColor: '#059669',
                                    yAxisID: 'yMaba',
                                    borderWidth: 2.5,
                                    pointRadius: 4,
                                    tension: 0.25,
                                },
                            ],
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
                                yPeminat: {
                                    type: 'linear',
                                    position: 'left',
                                    beginAtZero: true,
                                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                                    ticks: {
                                        color: '#0071E3',
                                        font: { size: 11 },
                                        callback: (v) => new Intl.NumberFormat('id-ID').format(v),
                                    },
                                },
                                yMaba: {
                                    type: 'linear',
                                    position: 'right',
                                    beginAtZero: true,
                                    grid: { drawOnChartArea: false },
                                    ticks: {
                                        color: '#059669',
                                        font: { size: 11 },
                                        callback: (v) => new Intl.NumberFormat('id-ID').format(v),
                                    },
                                },
                            },
                        },
                    });
                },

                renderGenderChart() {
                    const canvas = document.getElementById('pmb-gender-chart');
                    if (!canvas || typeof Chart === 'undefined' || this.genderFakultas.length === 0) return;

                    if (this.charts.gender) this.charts.gender.destroy();

                    this.charts.gender = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: this.genderFakultas.map((r) => r.fakultas || '-'),
                            datasets: [
                                {
                                    label: 'Laki-Laki',
                                    data: this.genderFakultas.map((r) => r.laki_laki ?? 0),
                                    backgroundColor: '#0071E3',
                                    borderRadius: 4,
                                },
                                {
                                    label: 'Perempuan',
                                    data: this.genderFakultas.map((r) => r.perempuan ?? 0),
                                    backgroundColor: '#059669',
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
