<div class="py-10 sm:py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header + Horizontal Tabs --}}
        @php
            $totalModul = (int) $progres['total_modul'];
            $modulLengkap = (int) $progres['modul_lengkap'];
            $persenTotal = (int) $progres['persen_keseluruhan'];
            $bundleUrl = route('export.layanan.bundle', $layanan);

            $segmentHtml = '';
            foreach ($progres['modul'] as $m) {
                $barClass = match ($m['status']) {
                    'lengkap' => 'bg-success',
                    'sebagian' => 'bg-warning',
                    default => 'bg-transparent',
                };
                $title = e("{$m['kode']}: {$m['tahap_selesai']}/{$m['total_tahap']} ({$m['status_label']})");
                $segmentHtml .= '<div class="h-1.5 rounded-full bg-border overflow-hidden" title="' . $title . '"><div class="h-full rounded-full transition-all ' . $barClass . '" style="width: ' . (int) $m['persen'] . '%"></div></div>';
            }

            $tahunOptionsHtml = '';
            foreach ($daftarTahun as $th) {
                $selected = $th === $tahunAktif ? ' selected' : '';
                $tahunOptionsHtml .= '<option value="' . $th . '" class="bg-surface text-text"' . $selected . '>' . $th . '</option>';
            }
        @endphp

        @include('livewire.layanan.partials.layanan-header-tabs', [
            'layanan'          => $layanan,
            'activeMainTab'    => 'modul',
            'tahunAktif'       => $tahunAktif,
            'subtitle'         => 'Pilih modul yang ingin Anda kelola (Tahun Penilaian ' . $tahunAktif . ')',
            'filledModulCount' => $modulLengkap,
            'totalModulCount'  => $totalModul,
            'rightSlot'        => new \Illuminate\Support\HtmlString('
                <div class="rounded-xl border border-border bg-surface p-4 min-w-[235px] w-full sm:w-auto">
                    <div class="flex items-center justify-between gap-3 pb-2.5 mb-2.5 border-b border-border">
                        <label for="dashboard-tahun-select" class="text-xs font-medium text-muted">Tahun Penilaian</label>
                        <select id="dashboard-tahun-select" wire:model.live="tahun" aria-label="Pilih tahun penilaian layanan" class="rounded-lg border border-border bg-field px-2.5 py-1 text-xs font-semibold text-text-strong focus:outline-none focus:ring-2 focus:ring-accent cursor-pointer">' . $tahunOptionsHtml . '</select>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <div>
                            <span class="text-2xl font-bold text-text-strong tabular-nums">' . $persenTotal . '%</span>
                            <span class="text-xs text-muted ml-1">' . $modulLengkap . '/' . $totalModul . ' Lengkap</span>
                        </div>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full ' . ($progres['lengkap_semua'] ? 'bg-success-bg text-success' : 'bg-surface-soft text-muted') . '">' . ($progres['lengkap_semua'] ? 'Tuntas' : 'Berjalan') . '</span>
                    </div>
                    <div class="grid grid-cols-5 gap-1 mt-2">' . $segmentHtml . '</div>
                    <a href="' . e($bundleUrl) . '"
                       id="export-bundle-layanan-' . $layanan->id . '"
                       title="Unduh Bundel Dokumen Seluruh Modul (.zip)"
                       class="mt-3 w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-success-bg text-success border border-success/30 hover:bg-success/15 text-xs font-semibold transition-colors">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Export Bundel (.zip)
                    </a>
                </div>
            '),
        ])

        {{-- Banner Kelengkapan Modul Kontekstual (khusus layanan Berjalan yang belum lengkap) --}}
        @if($progres['wajib_notifikasi'] && ! $progres['lengkap_semua'])
            @php
                $modulKurang = collect($progres['modul'])->filter(fn ($m) => $m['status'] !== 'lengkap');
                $bannerClasses = match ($urgensi['token']) {
                    'danger' => 'border-danger/30 bg-danger-bg text-danger',
                    'warning' => 'border-warning/30 bg-warning-bg text-warning',
                    default => 'border-info/30 bg-info-bg text-info',
                };
                $pillClasses = match ($urgensi['token']) {
                    'danger' => 'bg-danger text-white',
                    'warning' => 'bg-warning text-white',
                    default => 'bg-info text-white',
                };
            @endphp
            <div class="mb-6 rounded-2xl border p-4 {{ $bannerClasses }}">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($tahunAktif === $tahunBerjalan)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $pillClasses }}">{{ $urgensi['label'] }}</span>
                        @endif
                        <p class="text-sm font-semibold text-text-strong">
                            {{ $modulKurang->count() }} modul perlu dilengkapi pada tahun {{ $tahunAktif }}:
                        </p>
                    </div>
                    @if($tahunAktif === $tahunBerjalan)
                        <span class="text-xs font-medium opacity-90 shrink-0">{{ $urgensi['pesan_waktu'] }}</span>
                    @endif
                </div>
                <div class="flex flex-wrap gap-1.5 mt-2.5">
                    @foreach($modulKurang as $mk)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface border border-border text-xs text-text">
                            <strong class="font-mono">{{ $mk['kode'] }}</strong>
                            <span class="text-muted">&middot; {{ $mk['status'] === 'sebagian' ? "{$mk['tahap_selesai']}/{$mk['total_tahap']} tahap" : 'Belum Diisi' }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Module grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($modules as $index => $module)
                @if($module['active'])
                    @php
                        $tag = isset($module['wireAction']) && $module['wireAction'] ? 'button' : 'a';
                        $attrStr = $tag === 'a'
                            ? 'href="' . $module['route'] . '"'
                            : 'wire:click="' . $module['wireAction'] . '" type="button"';

                        $statusBadgeClass = match ($module['status']) {
                            'lengkap' => 'bg-success-bg text-success border-success/30',
                            'sebagian' => 'bg-warning-bg text-warning border-warning/30',
                            default => 'bg-surface-soft text-muted border-border',
                        };
                        $barFillClass = match ($module['status']) {
                            'lengkap' => 'bg-success',
                            'sebagian' => 'bg-warning',
                            default => 'bg-transparent',
                        };
                        $ctaText = match ($module['status']) {
                            'lengkap' => 'Lihat / Edit',
                            'sebagian' => 'Lanjutkan Pengisian',
                            default => 'Mulai Isi',
                        };
                    @endphp
                    {{-- Active module card --}}
                    <{{ $tag }} {!! $attrStr !!}
                       class="group relative rounded-2xl border p-6 transition-all duration-300 hover:scale-[1.02] hover:shadow-xl cursor-pointer text-left w-full flex flex-col card-tint-{{ $module['tint'] }} card-border-{{ $module['tint'] }}">

                        {{-- Badge count --}}
                        @if(isset($module['badge_count']) && $module['badge_count'] > 0)
                            <div class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-danger text-white text-xs font-bold flex items-center justify-center shadow-lg animate-pulse" title="{{ $module['badge_count'] }} item butuh perhatian">
                                {{ $module['badge_count'] }}
                            </div>
                        @endif

                        {{-- 3-Tier Status Pill --}}
                        <div class="absolute top-3.5 right-3.5">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $statusBadgeClass }}">
                                @if($module['status'] === 'lengkap')
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    Lengkap
                                @elseif($module['status'] === 'sebagian')
                                    <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                                    Sedang Diisi &middot; {{ $module['tahap_selesai'] }}/{{ $module['total_tahap'] }}
                                @else
                                    Belum Diisi
                                @endif
                            </span>
                        </div>

                        {{-- Icon --}}
                        <div class="w-14 h-14 rounded-xl flex items-center justify-center mb-4 group-hover:scale-110 transition-all duration-300 icon-gradient-{{ $module['tint'] }} icon-shadow-{{ $module['tint'] }}">
                            @include('partials.icons.' . $module['icon'], ['class' => 'w-7 h-7 text-white drop-shadow-sm'])
                        </div>

                        <h3 class="text-lg font-semibold text-text-strong mb-1">{{ $module['name'] }}</h3>
                        <p class="text-sm text-muted leading-relaxed">{{ $module['description'] }}</p>

                        {{-- Mini progress bar per modul --}}
                        <div class="mt-4 pt-3 border-t border-border/70">
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="font-mono font-semibold text-muted">{{ $module['kode'] }}</span>
                                <span class="font-semibold text-text tabular-nums">{{ $module['persen'] }}% ({{ $module['tahap_selesai'] }}/{{ $module['total_tahap'] }} tahap)</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-border overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $barFillClass }}"
                                     style="width: {{ (int) $module['persen'] }}%"></div>
                            </div>
                            @if(! empty($module['tahap_berikutnya']))
                                <p class="text-[11px] text-muted mt-1.5 truncate" title="{{ $module['tahap_berikutnya'] }}">
                                    Berikutnya: {{ $module['tahap_berikutnya'] }}
                                </p>
                            @else
                                <p class="text-[11px] text-success font-medium mt-1.5">
                                    Seluruh tahapan tahun {{ $tahunAktif }} lengkap
                                </p>
                            @endif
                        </div>

                        {{-- Arrow indicator --}}
                        <div class="mt-4 flex items-center gap-1 text-text group-hover:text-{{ $module['tint'] }} text-sm font-medium transition-colors duration-300">
                            <span>{{ $ctaText }}</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </div>
                    </{{ $tag }}>
                @else
                    {{-- Coming soon card --}}
                    <div class="relative rounded-2xl border border-border bg-surface-soft p-6 opacity-50 cursor-not-allowed">
                        <div class="absolute top-4 right-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface text-muted border border-border">
                                Segera Hadir
                            </span>
                        </div>
                        <div class="w-14 h-14 rounded-xl bg-surface-raised flex items-center justify-center mb-4">
                            @include('partials.icons.' . $module['icon'], ['class' => 'w-7 h-7 text-muted'])
                        </div>
                        <h3 class="text-lg font-semibold text-muted mb-1">{{ $module['name'] }}</h3>
                        <p class="text-sm text-muted leading-relaxed">{{ $module['description'] }}</p>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- User summary bar --}}
        <div class="mt-10 text-center">
            <p class="text-sm text-muted">
                Masuk sebagai <span class="text-text font-medium">{{ auth()->user()->name }}</span>
                <span class="text-border-strong mx-1">&bull;</span>
                <span class="text-muted">{{ auth()->user()->role->label }}</span>
                @if(auth()->user()->nama_dinas)
                    <span class="text-border-strong mx-1">&bull;</span>
                    <span class="text-muted">{{ auth()->user()->nama_dinas }}</span>
                @endif
            </p>
        </div>

    </div>
</div>
