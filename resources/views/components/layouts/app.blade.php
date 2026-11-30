<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ config('app.name') }} — {{ config('app.long_name') }}">
    <title>{{ $title ?? 'Manajemen Risiko' }} — {{ config('app.name') }}</title>
    <script>
        (function () {
            var saved = localStorage.getItem('theme');
            if (saved === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-page antialiased" x-data="{ sidebarOpen: false }">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-black/60 z-30 lg:hidden" @click="sidebarOpen = false" x-cloak></div>

    {{-- Sidebar --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-64 bg-sidebar backdrop-blur-sm border-r border-sidebar-border transform transition-transform duration-300 ease-in-out lg:translate-x-0 flex flex-col">
        {{-- Sidebar header --}}
        <div class="h-16 flex items-center gap-3 px-5 border-b border-sidebar-border">
            <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/20 shadow-sm flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-sidebar-text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <span class="text-sidebar-text font-semibold text-sm">{{ config('app.name') }}</span>
                <p class="text-sidebar-muted text-xs">Layanan Pemerintah Daerah</p>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="p-3 space-y-1 overflow-y-auto flex-1">
            {{-- Global Links (Selalu ada) --}}
            @if(!auth()->user()->isAdmin())
                <a href="{{ route('layanan.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                    </svg>
                    Daftar Layanan
                </a>
                
                <div class="border-t border-sidebar-border my-2"></div>
            @endif

            {{-- Global Module Context Links (Selalu tampil untuk Operator) --}}
            @if(!auth()->user()->isAdmin())
                <a href="{{ route('konteks.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->is('manajemen-risiko*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->is('manajemen-risiko*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span>Daftar Konteks MR</span>
                </a>
                <a href="{{ route('konteks-mpn.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->is('manajemen-pengetahuan*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->is('manajemen-pengetahuan*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Daftar Konteks MPN</span>
                </a>
                <a href="{{ route('konteks-mpr.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->is('manajemen-perubahan*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->is('manajemen-perubahan*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    <span>Daftar Konteks MPR</span>
                </a>
                <a href="{{ route('konteks-mkb.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->is('manajemen-keberlangsungan*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->is('manajemen-keberlangsungan*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Daftar Konteks MKB</span>
                </a>
                <a href="{{ route('konteks-mrp.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->is('manajemen-relasi*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->is('manajemen-relasi*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Daftar Konteks MRP</span>
                </a>
            @endif

            {{-- MR Sidebar (ketika di dalam konteks MR) --}}
            @if(isset($konteks) && $konteks)
                <div class="border-t border-sidebar-border my-2"></div>
                <div class="mb-3">
                    <div class="px-3 py-2 mx-1 rounded-lg bg-black/20 dark:bg-black/30 border border-white/10">
                        <div class="text-sm font-semibold text-sidebar-text leading-tight">
                            {{ $konteks->nama_instansi ?: ($konteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah') }} — {{ $konteks->nama_upr ?: 'Tanpa UPR' }}
                        </div>
                        <div class="text-[11px] text-sidebar-muted mt-1">
                            MR — Penilaian {{ $konteks->tahun_penilaian }} / Pelaksanaan {{ $konteks->tahun_pelaksanaan }}
                        </div>
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.review.konteks', $konteks->layanan_id) : route('konteks.index') }}" class="inline-block mt-2 text-[10px] text-sidebar-muted hover:text-sidebar-text uppercase tracking-wider font-semibold transition-colors">
                            &larr; Ganti Konteks
                        </a>
                        
                        @if(isset($availableKonteks) && $availableKonteks->count() > 1)
                            <div class="mt-2 pt-2 border-t border-sidebar-border" x-data="{ open: false }">
                                <button @click="open = !open" class="flex items-center justify-between w-full text-left text-xs text-sidebar-muted hover:text-sidebar-text transition-colors cursor-pointer">
                                    <span>Context Switcher</span>
                                    <svg :class="open ? 'rotate-180' : ''" class="w-3 h-3 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="open" x-cloak class="mt-2 space-y-1">
                                    @foreach($availableKonteks as $ak)
                                        <a href="{{ route('konteks.form', $ak) }}" class="block px-2 py-1.5 rounded-md text-[11px] {{ $ak->id === $konteks->id ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-text' }}">
                                            {{ $ak->nama_upr }} (Pnl. {{ $ak->tahun_penilaian }} / Plk. {{ $ak->tahun_pelaksanaan }})
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <p class="px-4 py-1 text-[10px] font-semibold text-sidebar-muted uppercase tracking-widest">Modul Risiko</p>

                <a href="{{ route('konteks.form', $konteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('konteks.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Peta Alur MR (Hub)
                </a>

                <a href="{{ route('mr.penetapan-konteks.form', $konteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mr.penetapan-konteks.*') || request()->routeIs('sasaran.form') || request()->routeIs('struktur.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    1. Penetapan Konteks (F0.0)
                </a>

                <a href="{{ route('risiko.index', $konteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('risiko.*') && !request()->routeIs('risiko.peta') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    2. Daftar Risiko (F1.0)
                </a>
                
                <a href="{{ route('layanan-digital.index', $konteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('layanan-digital.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    3. Layanan Digital (F2.0)
                </a>
                
                <a href="{{ route('risiko.peta', $konteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('risiko.peta') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    4. Peta Risiko (F3.0)
                </a>
                
                <a href="{{ route('pemantauan.form', $konteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('pemantauan.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    5. Pemantauan (F3.1)
                </a>
            @endif

            {{-- MPN Sidebar (ketika di dalam konteks MPN) --}}
            @if(isset($mpnKonteks) && $mpnKonteks)
                <div class="border-t border-sidebar-border my-2"></div>
                <div class="mb-3">
                    <div class="px-3 py-2 mx-1 rounded-lg bg-black/20 dark:bg-black/30 border border-white/10">
                        <div class="text-sm font-semibold text-sidebar-text leading-tight">
                            {{ $mpnKonteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah' }}
                        </div>
                        <div class="text-[11px] text-sidebar-muted mt-1">
                            MPN — Penilaian {{ $mpnKonteks->tahun_penilaian }} / Pelaksanaan {{ $mpnKonteks->tahun_pelaksanaan }}
                        </div>
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.review.mpn.konteks', $mpnKonteks->layanan_id) : route('konteks-mpn.index') }}" class="inline-block mt-2 text-[10px] text-sidebar-muted hover:text-sidebar-text uppercase tracking-wider font-semibold transition-colors">
                            &larr; Ganti Konteks
                        </a>

                        @if(isset($availableKonteks) && $availableKonteks->count() > 1)
                            <div class="mt-2 pt-2 border-t border-sidebar-border" x-data="{ openMpn: false }">
                                <button @click="openMpn = !openMpn" class="flex items-center justify-between w-full text-left text-xs text-sidebar-muted hover:text-sidebar-text transition-colors cursor-pointer">
                                    <span>Context Switcher</span>
                                    <svg :class="openMpn ? 'rotate-180' : ''" class="w-3 h-3 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="openMpn" x-cloak class="mt-2 space-y-1">
                                    @foreach($availableKonteks as $ak)
                                        <a href="{{ route('konteks-mpn.form', $ak) }}" class="block px-2 py-1.5 rounded-md text-[11px] {{ $ak->id === $mpnKonteks->id ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-text' }}">
                                            Pnl. {{ $ak->tahun_penilaian }} / Plk. {{ $ak->tahun_pelaksanaan }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <p class="px-4 py-1 text-[10px] font-semibold text-sidebar-muted uppercase tracking-widest">Modul Pengetahuan</p>

                <a href="{{ route('konteks-mpn.form', $mpnKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('konteks-mpn.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Hub Konteks MPN
                </a>

                {{-- Indikator Capaian — Fase 2 --}}
                <a href="{{ route('mpn.indikator-capaian.form', $mpnKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mpn.indikator-capaian.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Indikator Capaian (Formulir 1 & 4)
                </a>

                {{-- Daftar Pengetahuan — Fase 3 --}}
                <a href="{{ route('mpn.pengetahuan.index', $mpnKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mpn.pengetahuan.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Daftar Pengetahuan (Formulir 1, 2, 3)
                </a>
            @endif

            {{-- MPR Sidebar (ketika di dalam konteks MPR) --}}
            @if(isset($mprKonteks) && $mprKonteks)
                <div class="border-t border-sidebar-border my-2"></div>
                <div class="mb-3">
                    <div class="px-3 py-2 mx-1 rounded-lg bg-black/20 dark:bg-black/30 border border-white/10">
                        <div class="text-sm font-semibold text-sidebar-text leading-tight">
                            {{ $mprKonteks->nama_instansi ?: ($mprKonteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah') }}
                        </div>
                        <div class="text-[11px] text-sidebar-muted mt-1">
                            MPR — Penilaian {{ $mprKonteks->tahun_penilaian }}
                        </div>
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.review.mpr.konteks', $mprKonteks->layanan_id) : route('konteks-mpr.index') }}" class="inline-block mt-2 text-[10px] text-sidebar-muted hover:text-sidebar-text uppercase tracking-wider font-semibold transition-colors">
                            &larr; Ganti Konteks
                        </a>

                        @if(isset($availableKonteks) && $availableKonteks->count() > 1)
                            <div class="mt-2 pt-2 border-t border-sidebar-border" x-data="{ openMpr: false }">
                                <button @click="openMpr = !openMpr" class="flex items-center justify-between w-full text-left text-xs text-sidebar-muted hover:text-sidebar-text transition-colors cursor-pointer">
                                    <span>Context Switcher</span>
                                    <svg :class="openMpr ? 'rotate-180' : ''" class="w-3 h-3 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="openMpr" x-cloak class="mt-2 space-y-1">
                                    @foreach($availableKonteks as $ak)
                                        <a href="{{ route('konteks-mpr.form', $ak) }}" class="block px-2 py-1.5 rounded-md text-[11px] {{ $ak->id === $mprKonteks->id ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-text' }}">
                                            Pnl. {{ $ak->tahun_penilaian }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <p class="px-4 py-1 text-[10px] font-semibold text-sidebar-muted uppercase tracking-widest">Modul Perubahan</p>

                <a href="{{ route('konteks-mpr.form', $mprKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('konteks-mpr.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Hub Konteks MPR
                </a>

                <a href="{{ route('mpr.analisis-prioritas.form', $mprKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mpr.analisis-prioritas.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Analisis Prioritas (F0)
                </a>

                <a href="{{ route('mpr.perubahan.index', $mprKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mpr.perubahan.*') || request()->routeIs('mpr.analisis-risiko.*') || request()->routeIs('mpr.analisis-organisasi.*') || request()->routeIs('mpr.persetujuan.*') || request()->routeIs('mpr.perencanaan.*') || request()->routeIs('mpr.logbook.*') || request()->routeIs('mpr.evaluasi.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Daftar Perubahan (F1)
                </a>
            @endif

            {{-- MKB Sidebar (ketika di dalam konteks MKB) --}}
            @if(isset($mkbKonteks) && $mkbKonteks)
                <div class="border-t border-sidebar-border my-2"></div>
                <div class="mb-3">
                    <div class="px-3 py-2 mx-1 rounded-lg bg-black/20 dark:bg-black/30 border border-white/10">
                        <div class="text-sm font-semibold text-sidebar-text leading-tight">
                            {{ $mkbKonteks->nama_instansi ?: ($mkbKonteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah') }}
                        </div>
                        <div class="text-[11px] text-sidebar-muted mt-1">
                            MKB (BCP/DRP) — Penilaian {{ $mkbKonteks->tahun_penilaian }}
                        </div>
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.review.mkb.konteks', $mkbKonteks->layanan_id) : route('konteks-mkb.index') }}" class="inline-block mt-2 text-[10px] text-sidebar-muted hover:text-sidebar-text uppercase tracking-wider font-semibold transition-colors">
                            &larr; Ganti Konteks
                        </a>

                        @if(isset($availableKonteks) && $availableKonteks->count() > 1)
                            <div class="mt-2 pt-2 border-t border-sidebar-border" x-data="{ openMkb: false }">
                                <button @click="openMkb = !openMkb" class="flex items-center justify-between w-full text-left text-xs text-sidebar-muted hover:text-sidebar-text transition-colors cursor-pointer">
                                    <span>Context Switcher</span>
                                    <svg :class="openMkb ? 'rotate-180' : ''" class="w-3 h-3 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="openMkb" x-cloak class="mt-2 space-y-1">
                                    @foreach($availableKonteks as $ak)
                                        <a href="{{ route('konteks-mkb.form', $ak) }}" class="block px-2 py-1.5 rounded-md text-[11px] {{ $ak->id === $mkbKonteks->id ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-text' }}">
                                            Pnl. {{ $ak->tahun_penilaian }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <p class="px-4 py-1 text-[10px] font-semibold text-sidebar-muted uppercase tracking-widest">Modul Keberlangsungan</p>

                <a href="{{ route('konteks-mkb.form', $mkbKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('konteks-mkb.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Peta Alur MKB (Hub)
                </a>

                <a href="{{ route('mkb.penetapan-konteks.form', $mkbKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mkb.penetapan-konteks.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    1. Penetapan Konteks (F1–F8)
                </a>

                <a href="{{ route('mkb.kritikalitas.form', $mkbKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mkb.kritikalitas.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    2A. Kritikalitas Layanan (F9)
                </a>

                <a href="{{ route('mkb.dampak.index', $mkbKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mkb.dampak.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    2B. Analisis Dampak (F10)
                </a>

                <a href="{{ route('mkb.strategi.form', $mkbKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mkb.strategi.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    3. Strategi Pemulihan (F11)
                </a>

                <a href="{{ route('mkb.uji-coba.index', $mkbKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mkb.uji-coba.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    4. Uji Coba & Evaluasi (F12–13)
                </a>
            @endif

            {{-- MRP Sidebar (ketika di dalam konteks MRP) --}}
            @if(isset($mrpKonteks) && $mrpKonteks)
                <div class="border-t border-sidebar-border my-2"></div>
                <div class="mb-3">
                    <div class="px-3 py-2 mx-1 rounded-lg bg-black/20 dark:bg-black/30 border border-white/10">
                        <div class="text-sm font-semibold text-sidebar-text leading-tight">
                            {{ $mrpKonteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah' }}
                        </div>
                        <div class="text-[11px] text-sidebar-muted mt-1">
                            MRP — Penilaian {{ $mrpKonteks->tahun_penilaian }}
                        </div>
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.review.mrp.konteks', $mrpKonteks->layanan_id) : route('konteks-mrp.index') }}" class="inline-block mt-2 text-[10px] text-sidebar-muted hover:text-sidebar-text uppercase tracking-wider font-semibold transition-colors">
                            &larr; Ganti Konteks
                        </a>

                        @if(isset($availableKonteks) && $availableKonteks->count() > 1)
                            <div class="mt-2 pt-2 border-t border-sidebar-border" x-data="{ openMrp: false }">
                                <button @click="openMrp = !openMrp" class="flex items-center justify-between w-full text-left text-xs text-sidebar-muted hover:text-sidebar-text transition-colors cursor-pointer">
                                    <span>Context Switcher</span>
                                    <svg :class="openMrp ? 'rotate-180' : ''" class="w-3 h-3 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="openMrp" x-cloak class="mt-2 space-y-1">
                                    @foreach($availableKonteks as $ak)
                                        <a href="{{ route('konteks-mrp.form', $ak) }}" class="block px-2 py-1.5 rounded-md text-[11px] {{ $ak->id === $mrpKonteks->id ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-text' }}">
                                            Pnl. {{ $ak->tahun_penilaian }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <p class="px-4 py-1 text-[10px] font-semibold text-sidebar-muted uppercase tracking-widest">Modul Relasi Pengguna</p>

                <a href="{{ route('konteks-mrp.form', $mrpKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('konteks-mrp.form') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Ringkasan MRP (Hub)
                </a>

                <a href="{{ route('mrp.permintaan.index', $mrpKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mrp.permintaan.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Form 2 — Permintaan Layanan
                </a>

                <a href="{{ route('mrp.kueri.index', $mrpKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mrp.kueri.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Form 3a — Kueri & Keluhan
                </a>

                <a href="{{ route('mrp.insiden.index', $mrpKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mrp.insiden.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Form 3b — Manajemen Insiden
                </a>

                <a href="{{ route('mrp.masalah.index', $mrpKonteks) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('mrp.masalah.*') ? 'bg-sidebar-hover text-sidebar-text font-medium' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover' }}">
                    Form 3c — Manajemen Masalah
                </a>
            @endif

            @if(auth()->user()->isAdmin())
                @php
                    $hasActiveContext = (isset($konteks) && $konteks)
                        || (isset($mpnKonteks) && $mpnKonteks)
                        || (isset($mprKonteks) && $mprKonteks)
                        || (isset($mkbKonteks) && $mkbKonteks)
                        || (isset($mrpKonteks) && $mrpKonteks);
                @endphp
                @if($hasActiveContext)
                    <div class="border-t border-sidebar-border my-2"></div>
                @endif
                <p class="px-3 pt-2 pb-1 text-[11px] font-semibold text-sidebar-muted/80 uppercase tracking-wider">Administrasi</p>

                <a href="{{ route('admin.review.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.review.*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->routeIs('admin.review.*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Monitoring</span>
                </a>
                <a href="{{ route('admin.user.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.user.*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->routeIs('admin.user.*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span>Kelola User</span>
                </a>
                <a href="{{ route('admin.trash.index') }}"
                   class="relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.trash.*') ? 'bg-sidebar-active text-sidebar-text font-semibold shadow-sm' : 'text-sidebar-muted hover:text-sidebar-text hover:bg-sidebar-hover font-medium' }}">
                    @if(request()->routeIs('admin.trash.*'))
                        <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sidebar-accent"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Tempat Sampah</span>
                    <span
                        x-data="{ count: {{ (int) ($adminTrashCount ?? 0) }} }"
                        x-on:trash-count-updated.window="count = Number($event.detail.count ?? 0)"
                        x-show="count > 0"
                        x-text="count > 99 ? '99+' : count"
                        x-cloak
                        aria-label="Jumlah data di tempat sampah"
                        class="ml-auto inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-semibold bg-sidebar-badge-bg text-sidebar-badge-text"
                    ></span>
                </a>
            @endif
        </nav>
    </aside>

    {{-- Main content --}}
    <div class="lg:ml-64 min-h-screen flex flex-col">
        {{-- Topbar --}}
        <header class="h-16 bg-topbar/95 backdrop-blur-sm border-b border-topbar-border flex items-center justify-between px-4 sm:px-6 lg:px-8 sticky top-0 z-20">
            {{-- Mobile hamburger --}}
            <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg text-topbar-muted hover:text-topbar-text hover:bg-topbar-hover transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            {{-- Breadcrumb --}}
            <div class="flex items-center gap-2 text-sm">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.review.index') }}" class="text-topbar-muted hover:text-topbar-text transition-colors">Admin</a>
                @else
                    <a href="{{ route('layanan.index') }}" class="text-topbar-muted hover:text-topbar-text transition-colors">Layanan</a>
                @endif
                @if(isset($layanan) && $layanan)
                    <svg class="w-4 h-4 text-topbar-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-topbar-text max-w-[140px] truncate" title="{{ $layanan->nama_layanan }}">{{ $layanan->nama_layanan }}</span>
                @endif
                @if(isset($breadcrumb))
                    @foreach($breadcrumb as $label => $url)
                        <svg class="w-4 h-4 text-topbar-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        @if($url)
                            <a href="{{ $url }}" class="text-topbar-text hover:font-semibold transition-colors">{{ $label }}</a>
                        @else
                            <span class="text-topbar-text font-medium">{{ $label }}</span>
                        @endif
                    @endforeach
                @endif
            </div>

            {{-- User menu --}}
            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-medium text-topbar-text">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-topbar-muted">{{ auth()->user()->role->label }}</p>
                </div>
                <div class="hidden sm:block h-5 w-px bg-topbar-border"></div>
                @auth
                    <livewire:components.notifikasi-bell />
                @endauth
                <button
                    type="button"
                    id="theme-toggle-app"
                    x-data="{ dark: document.documentElement.getAttribute('data-theme') === 'dark' }"
                    x-init="$watch('dark', value => {
                        document.documentElement.setAttribute('data-theme', value ? 'dark' : 'light');
                        localStorage.setItem('theme', value ? 'dark' : 'light');
                    })"
                    @click="dark = !dark"
                    :aria-pressed="dark.toString()"
                    aria-label="Ganti tema gelap/terang"
                    class="p-2 rounded-lg text-topbar-muted hover:bg-topbar-hover hover:text-topbar-text transition-colors cursor-pointer"
                >
                    <svg x-show="!dark" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.36 6.36l-.7-.7M6.34 6.34l-.7-.7m12.02 0l-.7.7M6.34 17.66l-.7.7M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg x-show="dark" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="p-2 rounded-lg text-topbar-muted hover:text-topbar-text hover:bg-topbar-hover transition-colors cursor-pointer" title="Keluar" aria-label="Keluar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </header>

        {{-- Flash messages --}}
        @if(session('success'))
            <div x-data="{ open: true }" x-show="open" class="px-4 sm:px-6 lg:px-8 mt-4">
                <div class="rounded-xl bg-success-bg border border-success/30 px-4 py-3 text-success text-sm flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                    <button type="button" @click="open = false" class="p-1 rounded-md hover:bg-success/10 transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div x-data="{ open: true }" x-show="open" class="px-4 sm:px-6 lg:px-8 mt-4">
                <div class="rounded-xl bg-danger-bg border border-danger/30 px-4 py-3 text-danger text-sm flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="font-medium">{{ session('error') }}</span>
                    </div>
                    <button type="button" @click="open = false" class="p-1 rounded-md hover:bg-danger/10 transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        @endif

        {{-- Page content --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            {{ $slot }}
        </main>
    </div>

    {{-- Modal Konfirmasi Global (Alpine.js + Livewire) --}}
    {{-- Diletakkan di sini agar tidak terpengaruh page-morphing wire:navigate --}}
    <x-confirm-modal />
</body>
</html>
