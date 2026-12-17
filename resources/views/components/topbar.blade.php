@props(['title' => null])

@php
    $navItems = [
        [
            'key' => 'beranda',
            'name' => 'Beranda',
            'url' => url('/'),
            'active' => request()->is('/'),
        ],
        [
            'key' => 'akademik',
            'name' => 'Akademik',
            'active' => request()->is('akademik*'),
            'children' => [
                [
                    'name' => 'Ringkasan Akademik',
                    'desc' => 'Mahasiswa aktif, sebaran fakultas & peminat',
                    'url' => route('akademik'),
                    'active' => request()->is('akademik'),
                ],
                [
                    'name' => 'Mahasiswa Lulus',
                    'desc' => 'Daftar & filter data lulusan',
                    'url' => route('akademik.mahasiswa-lulus'),
                    'active' => request()->is('akademik/mahasiswa-lulus*'),
                ],
                [
                    'name' => 'Monitoring Perkuliahan',
                    'desc' => 'Rekap perkuliahan per unit & dosen',
                    'url' => route('akademik.perkuliahan'),
                    'active' => request()->is('akademik/perkuliahan*'),
                ],
            ],
        ],
        [
            'key' => 'pegawai',
            'name' => 'SDM & Pegawai',
            'active' => request()->is('pegawai*'),
            'children' => [
                [
                    'name' => 'Statistik Pegawai',
                    'desc' => 'Sebaran dosen & tenaga kependidikan',
                    'url' => route('pegawai'),
                    'active' => request()->is('pegawai') && !request()->is('pegawai/*'),
                ],
                [
                    'name' => 'Direktori Dosen & Staf',
                    'desc' => 'Profil lengkap dosen dan staf',
                    'url' => route('pegawai.profil-dosen', ['kategori' => 'semua']),
                    'active' => request()->is('pegawai/profil-dosen*') || request()->is('pegawai/profil-staf*'),
                ],
            ],
        ],
        [
            'key' => 'aset',
            'name' => 'Aset',
            'url' => route('aset.index'),
            'active' => request()->is('aset*'),
        ],
        [
            'key' => 'bahasa',
            'name' => 'Layanan Bahasa',
            'url' => route('simpati.index'),
            'active' => request()->is('simpati*'),
        ],
        [
            'key' => 'siamiu',
            'name' => 'Audit Mutu',
            'url' => route('siamiu.index'),
            'active' => request()->is('siamiu*'),
        ],
        [
            'key' => 'kkm',
            'name' => 'KKM',
            'url' => route('kkm.index'),
            'active' => request()->is('kkm*'),
        ],
        [
            'key' => 'kerjasama',
            'name' => 'Kerjasama',
            'url' => route('kerjasama.index'),
            'active' => request()->is('kerjasama*'),
        ],
        [
            'key' => 'pmb',
            'name' => 'PMB',
            'url' => route('pmb.index'),
            'active' => request()->is('pmb*'),
        ],
        [
            'key' => 'spmi',
            'name' => 'SPMI',
            'url' => route('spmi.index'),
            'active' => request()->is('spmi*'),
        ],
    ];
@endphp

<header x-data="{ mobileDrawerOpen: false, openDropdown: null }"
    @keydown.escape.window="mobileDrawerOpen = false; openDropdown = null"
    @click.outside="openDropdown = null"
    class="sticky top-0 z-50 w-full select-none bg-white/80 backdrop-blur-md border-b border-black/[0.06]">

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-14 items-center justify-between gap-4">

            {{-- Brand --}}
            <a href="/" class="flex items-center gap-2.5 shrink-0 rounded-lg py-1 transition-opacity hover:opacity-80 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]">
                <img src="{{ asset('images/untirta_logo.png') }}"
                    alt="Logo Untirta"
                    style="width: 28px; height: 28px; object-fit: contain;">
                <div class="leading-tight">
                    <span class="block text-[13px] font-semibold tracking-tight text-[#1D1D1F]">
                        SATUDATA
                    </span>
                    <span class="block text-[10px] font-medium text-[#6E6E73]">UNTIRTA</span>
                </div>
            </a>

            {{-- Desktop Navigation (5 menu utama berbasis domain) --}}
            <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-1">
                @foreach ($navItems as $item)
                    @if (!empty($item['children']))
                        <div class="relative">
                            <button type="button"
                                @click="openDropdown = openDropdown === '{{ $item['key'] }}' ? null : '{{ $item['key'] }}'"
                                :aria-expanded="openDropdown === '{{ $item['key'] }}'"
                                aria-haspopup="true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] {{ $item['active'] ? 'bg-black/[0.05] text-[#1D1D1F] font-semibold' : 'text-[#6E6E73] hover:text-[#1D1D1F] hover:bg-black/[0.03]' }}">
                                <span>{{ $item['name'] }}</span>
                                <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-150"
                                    :class="openDropdown === '{{ $item['key'] }}' ? 'rotate-180' : ''"></i>
                            </button>

                            <div x-show="openDropdown === '{{ $item['key'] }}'"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                                class="absolute left-0 mt-2 w-64 rounded-2xl border border-black/[0.08] bg-white p-1.5 shadow-lg shadow-black/[0.08] z-50"
                                x-cloak>
                                @foreach ($item['children'] as $child)
                                    <a href="{{ $child['url'] }}"
                                        @click="openDropdown = null"
                                        @if ($child['active']) aria-current="page" @endif
                                        class="block rounded-xl px-3 py-2.5 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] {{ $child['active'] ? 'bg-[#0071E3]/10 text-[#0071E3]' : 'text-[#1D1D1F] hover:bg-black/[0.04]' }}">
                                        <span class="block text-[13px] font-medium leading-snug">{{ $child['name'] }}</span>
                                        <span class="block text-[11px] mt-0.5 {{ $child['active'] ? 'text-[#0071E3]/80' : 'text-[#6E6E73]' }}">{{ $child['desc'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ $item['url'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] {{ $item['active'] ? 'bg-black/[0.05] text-[#1D1D1F] font-semibold' : 'text-[#6E6E73] hover:text-[#1D1D1F] hover:bg-black/[0.03]' }}">
                            {{ $item['name'] }}
                        </a>
                    @endif
                @endforeach
            </nav>

            {{-- Right Actions --}}
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                    class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full bg-[#0071E3] text-white hover:bg-[#0077ED] transition-colors text-xs font-medium cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3] focus-visible:ring-offset-2"
                    data-tirta-chat-open
                    aria-label="Buka asisten data TirtaAgent"
                    title="Tanya TirtaAgent">
                    <i class="fa-solid fa-message text-[11px]"></i>
                    <span>TirtaAgent</span>
                </button>

                <button type="button"
                    @click="mobileDrawerOpen = !mobileDrawerOpen"
                    :aria-expanded="mobileDrawerOpen"
                    class="flex md:hidden h-11 w-11 items-center justify-center rounded-xl text-[#1D1D1F] hover:bg-black/[0.05] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-[#0071E3]"
                    aria-label="Buka menu navigasi">
                    <i class="fa-solid fa-bars text-base" x-show="!mobileDrawerOpen"></i>
                    <i class="fa-solid fa-xmark text-lg" x-show="mobileDrawerOpen" x-cloak></i>
                </button>
            </div>

        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div x-show="mobileDrawerOpen"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="md:hidden border-t border-black/[0.06] bg-white px-4 py-3 shadow-lg"
        x-cloak>
        <nav aria-label="Navigasi mobile" class="flex flex-col gap-1">
            @foreach ($navItems as $item)
                @if (!empty($item['children']))
                    <div class="pt-2 first:pt-0">
                        <div class="px-3.5 pb-1 text-[11px] font-semibold uppercase tracking-wide text-[#6E6E73]">
                            {{ $item['name'] }}
                        </div>
                        @foreach ($item['children'] as $child)
                            <a href="{{ $child['url'] }}"
                                @click="mobileDrawerOpen = false"
                                @if ($child['active']) aria-current="page" @endif
                                class="flex items-center min-h-[44px] px-3.5 rounded-xl text-sm font-medium transition-colors {{ $child['active'] ? 'bg-[#0071E3]/10 text-[#0071E3] font-semibold' : 'text-[#1D1D1F] hover:bg-black/[0.04]' }}">
                                {{ $child['name'] }}
                            </a>
                        @endforeach
                    </div>
                @else
                    <a href="{{ $item['url'] }}"
                        @click="mobileDrawerOpen = false"
                        @if ($item['active']) aria-current="page" @endif
                        class="flex items-center min-h-[44px] px-3.5 rounded-xl text-sm font-medium transition-colors {{ $item['active'] ? 'bg-[#0071E3]/10 text-[#0071E3] font-semibold' : 'text-[#1D1D1F] hover:bg-black/[0.04]' }}">
                        {{ $item['name'] }}
                    </a>
                @endif
            @endforeach
        </nav>
    </div>
</header>
