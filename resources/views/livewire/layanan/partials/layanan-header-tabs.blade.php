@php
    $statusLabel = match($layanan->status_layanan) {
        'berjalan'     => ['label' => 'Berjalan',     'class' => 'bg-success-bg text-success border-success/20'],
        'direncanakan' => ['label' => 'Direncanakan', 'class' => 'bg-info-bg text-info border-info/20'],
        'dihentikan'   => ['label' => 'Dihentikan',   'class' => 'bg-danger-bg text-danger border-danger/20'],
        default        => ['label' => '-',            'class' => 'bg-surface-soft text-muted border-border'],
    };
    $isOwnerOperator = auth()->check() && auth()->user()->isOperator() && $layanan->created_by === auth()->id();
    $currentTab = $activeMainTab ?? 'modul';
@endphp

<div class="mb-8">
    {{-- Breadcrumb back --}}
    <a href="{{ route('layanan.index') }}" class="inline-flex items-center gap-1.5 text-sm text-muted hover:text-text transition-colors mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Kembali ke Daftar Layanan
    </a>

    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                @if($layanan->is_prioritas)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-warning text-white">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        Prioritas
                    </span>
                @endif
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $statusLabel['class'] }}">
                    {{ $statusLabel['label'] }}
                </span>
                <span class="text-xs text-muted font-medium uppercase tracking-wider">Layanan</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-text-strong truncate">{{ $layanan->nama_layanan }}</h1>
            <p class="text-muted mt-1 text-sm">
                @if($layanan->bidang_bagian) {{ $layanan->bidang_bagian }} · @endif
                {{ $subtitle ?? 'Pilih modul yang ingin Anda kelola' }}
            </p>
        </div>

        @if(isset($rightSlot))
            <div class="flex flex-col gap-3 shrink-0 items-end">
                {{ $rightSlot }}
            </div>
        @endif
    </div>

    {{-- GitHub-style Horizontal Tabs --}}
    <div class="mt-6 border-b border-border flex items-center gap-1 overflow-x-auto">
        <a href="{{ isset($tahunAktif) ? route('layanan.dashboard', ['layanan' => $layanan, 'tahun' => $tahunAktif]) : route('layanan.dashboard', $layanan) }}"
           wire:navigate
           class="inline-flex items-center gap-2 px-4 py-2.5 border-b-2 text-sm font-medium transition-colors whitespace-nowrap {{ $currentTab === 'modul' ? 'border-primary text-primary font-semibold' : 'border-transparent text-muted hover:text-text hover:border-border-strong' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
            </svg>
            <span>5 Modul Manajemen</span>
            @if(isset($filledModulCount, $totalModulCount))
                <span class="px-1.5 py-0.5 text-xs rounded-full {{ $currentTab === 'modul' ? 'bg-primary/15 text-primary' : 'bg-surface-soft text-muted' }}">
                    {{ $filledModulCount }}/{{ $totalModulCount }}
                </span>
            @endif
        </a>

        @if($isOwnerOperator)
            <a href="{{ route('layanan.pengaturan', $layanan) }}"
               wire:navigate
               class="inline-flex items-center gap-2 px-4 py-2.5 border-b-2 text-sm font-medium transition-colors whitespace-nowrap {{ $currentTab === 'pengaturan' ? 'border-primary text-primary font-semibold' : 'border-transparent text-muted hover:text-text hover:border-border-strong' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Pengaturan</span>
            </a>
        @endif
    </div>
</div>
