<div class="py-10 sm:py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header + Horizontal Tabs --}}
        @php
            $totalModul  = count($modules);
            $filledModul = collect($modules)->where('filled', true)->count();
            $progPct     = $totalModul > 0 ? round(($filledModul / $totalModul) * 100) : 0;
            $bundleUrl   = route('export.layanan.bundle', $layanan);
        @endphp

        @include('livewire.layanan.partials.layanan-header-tabs', [
            'layanan'          => $layanan,
            'activeMainTab'    => 'modul',
            'subtitle'         => 'Pilih modul yang ingin Anda kelola',
            'filledModulCount' => $filledModul,
            'totalModulCount'  => $totalModul,
            'rightSlot'        => new \Illuminate\Support\HtmlString('
                <div class="rounded-xl border border-border bg-surface p-4 min-w-[180px] text-center w-full">
                    <div class="text-2xl font-bold text-text-strong">' . $filledModul . '/' . $totalModul . '</div>
                    <div class="text-xs text-muted mt-0.5">Modul Terisi</div>
                    <div class="h-1.5 rounded-full bg-border mt-2">
                        <div class="h-1.5 rounded-full bg-accent transition-all" style="width: ' . $progPct . '%"></div>
                    </div>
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

        {{-- Module grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($modules as $index => $module)
                @if($module['active'])
                    @php
                        $tag      = isset($module['wireAction']) && $module['wireAction']
                            ? 'button'
                            : 'a';
                        $attrStr  = $tag === 'a'
                            ? 'href="' . $module['route'] . '"'
                            : 'wire:click="' . $module['wireAction'] . '" type="button"';
                    @endphp
                    {{-- Active module card --}}
                    <{{ $tag }} {!! $attrStr !!}
                       class="group relative rounded-2xl border p-6 transition-all duration-300 hover:scale-[1.02] hover:shadow-xl cursor-pointer text-left w-full card-tint-{{ $module['tint'] }} card-border-{{ $module['tint'] }}">

                        {{-- Badge count --}}
                        @if(isset($module['badge_count']) && $module['badge_count'] > 0)
                            <div class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-danger text-white text-xs font-bold flex items-center justify-center shadow-lg animate-pulse" title="{{ $module['badge_count'] }} item butuh perhatian">
                                {{ $module['badge_count'] }}
                            </div>
                        @endif

                        {{-- Filled indicator --}}
                        @if($module['filled'])
                            <div class="absolute top-3 right-3">
                                <svg class="w-4 h-4 text-success" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                        @endif

                        {{-- Icon --}}
                        <div class="w-14 h-14 rounded-xl flex items-center justify-center mb-4 group-hover:scale-110 transition-all duration-300 icon-gradient-{{ $module['tint'] }} icon-shadow-{{ $module['tint'] }}">
                            @include('partials.icons.' . $module['icon'], ['class' => 'w-7 h-7 text-white drop-shadow-sm'])
                        </div>

                        <h3 class="text-lg font-semibold text-text-strong mb-1">{{ $module['name'] }}</h3>
                        <p class="text-sm text-muted leading-relaxed">{{ $module['description'] }}</p>

                        {{-- Arrow indicator --}}
                        <div class="mt-4 flex items-center gap-1 text-text group-hover:text-{{ $module['tint'] }} text-sm font-medium transition-colors duration-300">
                            <span>{{ $module['filled'] ? 'Lihat / Edit' : 'Mulai Isi' }}</span>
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
