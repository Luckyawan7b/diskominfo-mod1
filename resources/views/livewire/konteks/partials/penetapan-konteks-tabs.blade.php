@php
    $activeStep = $activeStep ?? 'identitas';
    $stepTabs = [
        'identitas' => [
            'num'   => '1A',
            'title' => 'Identitas & Selera Risiko',
            'sub'   => 'Formulir 1 & 4 • Profil UPR & Batas Risiko',
            'url'   => route('mr.penetapan-konteks.form', $konteks),
        ],
        'sasaran' => [
            'num'   => '1B',
            'title' => 'Sasaran UPR',
            'sub'   => 'Formulir 2 • Sasaran, Indikator & Target',
            'url'   => route('sasaran.form', $konteks),
        ],
        'struktur' => [
            'num'   => '1C',
            'title' => 'Struktur Pelaksana',
            'sub'   => 'Formulir 3 • Pemilik, Koordinator & Pengelola',
            'url'   => route('struktur.form', $konteks),
        ],
    ];
@endphp

{{-- Top Navigation / Breadcrumb --}}
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-xs text-muted mb-1">
            <a href="{{ route('konteks.form', $konteks) }}" class="hover:text-accent transition font-medium flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Ringkasan Konteks MR ({{ $konteks->tahun_penilaian }} / {{ $konteks->tahun_pelaksanaan ?? $konteks->tahun_penilaian }})
            </a>
            <span>/</span>
            <span class="text-text font-semibold">Tahap 1: Penetapan Konteks (Formulir 0.0)</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-bold text-text-strong tracking-tight">
            {{ $pageTitle ?? 'Tahap 1: Penetapan Konteks Manajemen Risiko' }}
        </h1>
        <p class="text-xs sm:text-sm text-muted mt-1">
            {{ $pageSubtitle ?? 'Tetapkan identitas Unit Pemilik Risiko (UPR), selera risiko, sasaran & indikator kinerja, serta struktur pelaksana.' }}
        </p>
    </div>

    @if(isset($headerActions))
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $headerActions }}
        </div>
    @endif
</div>

@if (isset($isEditable) && !$isEditable)
    <div class="mb-5 p-3.5 rounded-xl bg-info/10 border border-info/20 flex items-center gap-3">
        <svg class="w-5 h-5 text-info shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        <p class="text-xs text-info font-medium">
            Mode Baca Saja (Read-Only) — Anda melihat penetapan konteks ini tanpa akses pengubahan.
        </p>
    </div>
@endif

{{-- Horizontal Step Wizard Tabs (Langkah 1A, 1B, 1C) --}}
<div class="bg-surface border border-border rounded-xl p-1.5 mb-6 grid grid-cols-1 sm:grid-cols-3 gap-1.5 shadow-2xs">
    @foreach ($stepTabs as $tabKey => $info)
        @php
            $isActive = $activeStep === $tabKey;
        @endphp
        <a href="{{ $info['url'] }}"
           class="flex items-center gap-3 p-3 rounded-lg text-left transition-all {{ $isActive ? 'bg-primary text-white shadow-xs' : 'hover:bg-surface-soft text-text' }}">
            <span class="w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 {{ $isActive ? 'bg-white/20 text-white' : 'bg-surface-soft border border-border text-muted' }}">
                {{ $info['num'] }}
            </span>
            <div class="min-w-0">
                <p class="text-xs font-bold truncate {{ $isActive ? 'text-white' : 'text-text-strong' }}">
                    {{ $info['title'] }}
                </p>
                <p class="text-[11px] truncate {{ $isActive ? 'text-white/80' : 'text-muted' }}">
                    {{ $info['sub'] }}
                </p>
            </div>
        </a>
    @endforeach
</div>
