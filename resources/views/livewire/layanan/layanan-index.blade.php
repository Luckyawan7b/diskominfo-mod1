<div class="py-10 sm:py-14">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-text-strong">Daftar Layanan</h1>
                <p class="text-muted mt-1">
                    {{ $totalLayanan }} layanan terdaftar &middot; Progres 5 modul tahun penilaian <strong class="text-text">{{ $tahunAktif }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <div class="flex items-center gap-2 rounded-xl border border-border bg-surface px-3 py-2">
                    <label for="layanan-tahun-select" class="text-xs font-medium text-muted whitespace-nowrap">Tahun:</label>
                    <select
                        id="layanan-tahun-select"
                        wire:model.live="tahun"
                        aria-label="Pilih tahun penilaian"
                        class="bg-transparent text-sm font-semibold text-text-strong focus:outline-none cursor-pointer pr-1"
                    >
                        @foreach($daftarTahun as $th)
                            <option value="{{ $th }}" class="bg-surface text-text">{{ $th }}</option>
                        @endforeach
                    </select>
                </div>

                <a href="{{ route('layanan.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Layanan Baru
                </a>
            </div>
        </div>

        {{-- Banner Kelengkapan Pengisian Modul Tahunan (Operator, Tahun Berjalan) --}}
        @if($ringkasanNotifikasi && $ringkasanNotifikasi['total_layanan_wajib'] > 0 && $tahunAktif === $tahunBerjalan)
            @php
                $urgensi = $ringkasanNotifikasi['urgensi'];
                $belumLengkap = $ringkasanNotifikasi['total_belum_lengkap'];
                $totalWajib = $ringkasanNotifikasi['total_layanan_wajib'];
                $bannerClasses = match ($urgensi['token']) {
                    'danger' => 'border-danger/30 bg-danger-bg text-danger',
                    'warning' => 'border-warning/30 bg-warning-bg text-warning',
                    default => 'border-info/30 bg-info-bg text-info',
                };
                $badgeClasses = match ($urgensi['token']) {
                    'danger' => 'bg-danger text-white',
                    'warning' => 'bg-warning text-white',
                    default => 'bg-info text-white',
                };
            @endphp

            @if($belumLengkap > 0)
                <div x-data="{ open: true }" x-show="open" class="mb-6 rounded-2xl border p-4 sm:p-5 {{ $bannerClasses }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $badgeClasses }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClasses }}">
                                        {{ $urgensi['label'] }}
                                    </span>
                                    <span class="text-xs font-medium opacity-90">{{ $urgensi['pesan_waktu'] }}</span>
                                </div>
                                <p class="text-sm font-semibold text-text-strong mt-1.5">
                                    {{ $belumLengkap }} dari {{ $totalWajib }} layanan berstatus Berjalan belum lengkap 5/5 modul untuk tahun {{ $tahunBerjalan }}.
                                </p>
                                <div class="flex flex-wrap items-center gap-2 mt-2.5">
                                    @foreach(array_slice($ringkasanNotifikasi['daftar_belum_lengkap'], 0, 3) as $itemKurang)
                                        <a href="{{ $itemKurang['url'] }}"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface border border-border text-xs font-medium text-text hover:border-primary hover:text-primary transition-colors">
                                            <span class="truncate max-w-[180px]">{{ $itemKurang['nama_layanan'] }}</span>
                                            <span class="text-muted">({{ $itemKurang['modul_lengkap'] }}/5)</span>
                                        </a>
                                    @endforeach
                                    @if($belumLengkap > 3)
                                        <span class="text-xs text-text">+{{ $belumLengkap - 3 }} layanan lainnya</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <button type="button" @click="open = false" class="p-1 rounded-lg hover:bg-black/5 transition-colors cursor-pointer shrink-0" aria-label="Tutup banner kelengkapan">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            @else
                <div class="mb-6 rounded-xl border border-success/30 bg-success-bg px-4 py-3 flex items-center gap-3 text-sm text-success">
                    <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium">
                        Seluruh {{ $totalWajib }} layanan berstatus Berjalan telah lengkap 5/5 modul untuk tahun {{ $tahunBerjalan }}.
                    </span>
                </div>
            @endif
        @endif



        @if(($jumlahTerhapus ?? 0) > 0)
            <div class="mb-6 rounded-xl border border-border bg-surface-soft px-4 py-3 flex items-center gap-3 text-xs text-muted">
                <svg class="w-4 h-4 text-muted shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    Terdapat <strong class="text-text">{{ $jumlahTerhapus }} layanan</strong> yang telah dihapus di Tempat Sampah. Layanan yang terhapus beserta data modulnya dapat dipulihkan melalui Admin.
                </span>
            </div>
        @endif

        {{-- Empty state --}}
        @if($totalLayanan === 0)
            <div class="rounded-2xl border border-border bg-surface-soft p-16 text-center">
                <div class="w-16 h-16 rounded-2xl bg-surface-raised flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
                <h2 class="text-lg font-semibold text-text mb-2">Belum ada layanan</h2>
                <p class="text-muted text-sm mb-6">Mulailah dengan menambahkan deskripsi layanan pertama Anda.</p>
                <a href="{{ route('layanan.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-sm font-semibold text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Layanan Pertama
                </a>
            </div>
        @else

            {{-- ═══ LAYANAN PRIORITAS ════════════════════════════════════ --}}
            @if($prioritas->count() > 0)
                <div class="mb-8">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-2 h-2 rounded-full bg-warning animate-pulse"></span>
                        <h2 class="text-sm font-semibold text-warning uppercase tracking-wider">Layanan Prioritas</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($prioritas as $layanan)
                            @include('livewire.layanan.partials.layanan-card', [
                                'layanan' => $layanan,
                                'isPrioritas' => true,
                                'progres' => $progresMap[$layanan->id],
                                'tahun' => $tahunAktif,
                            ])
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ═══ LAYANAN REGULER ══════════════════════════════════════ --}}
            @if($reguler->count() > 0)
                <div>
                    @if($prioritas->count() > 0)
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-2 h-2 rounded-full bg-border-strong"></span>
                            <h2 class="text-sm font-semibold text-muted uppercase tracking-wider">Layanan Lainnya</h2>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($reguler as $layanan)
                            @include('livewire.layanan.partials.layanan-card', [
                                'layanan' => $layanan,
                                'isPrioritas' => false,
                                'progres' => $progresMap[$layanan->id],
                                'tahun' => $tahunAktif,
                            ])
                        @endforeach
                    </div>
                </div>
            @endif

        @endif

        {{-- User summary bar --}}
        <div class="mt-12 text-center">
            <p class="text-sm text-muted">
                Masuk sebagai <span class="text-text font-medium">{{ auth()->user()->name }}</span>
                <span class="text-border-strong mx-1">•</span>
                <span class="text-muted">{{ auth()->user()->role->label }}</span>
                @if(auth()->user()->nama_dinas)
                    <span class="text-border-strong mx-1">•</span>
                    <span class="text-muted">{{ auth()->user()->nama_dinas }}</span>
                @endif
            </p>
        </div>

    </div>
</div>
