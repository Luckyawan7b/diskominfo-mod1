@props([
    'progres',
    'compact' => false,
    'showLegend' => true,
])

@php
    $modulList = $progres['modul'] ?? [];
    $persenTotal = (int) ($progres['persen_keseluruhan'] ?? 0);
    $modulLengkap = (int) ($progres['modul_lengkap'] ?? 0);
    $modulSebagian = (int) ($progres['modul_sebagian'] ?? 0);
    $totalModul = (int) ($progres['total_modul'] ?? 5);
    $tahun = $progres['tahun'] ?? date('Y');

    $summaryTone = match (true) {
        $modulLengkap === $totalModul => 'text-success',
        $modulLengkap > 0 || $modulSebagian > 0 => 'text-accent',
        default => 'text-muted',
    };
@endphp

<div {{ $attributes->class(['w-full']) }}>
    {{-- Header metadata --}}
    <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
        @if(! $compact)
            <span class="text-muted">Progres Tahun {{ $tahun }}</span>
        @else
            <span class="font-semibold {{ $summaryTone }}">{{ $persenTotal }}%</span>
        @endif

        <span class="font-semibold {{ $summaryTone }} tabular-nums">
            @if(! $compact)
                {{ $persenTotal }}% &middot; {{ $modulLengkap }}/{{ $totalModul }} Lengkap
                @if($modulSebagian > 0)
                    <span class="font-normal text-warning">({{ $modulSebagian }} berjalan)</span>
                @endif
            @else
                {{ $modulLengkap }}/{{ $totalModul }} Lengkap
            @endif
        </span>
    </div>

    {{-- Segmented Progress Bar (5 Modul) --}}
    <div class="grid grid-cols-5 gap-1.5" role="progressbar" aria-valuenow="{{ $persenTotal }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres 5 modul tahun {{ $tahun }}">
        @foreach($modulList as $m)
            @php
                $barClass = match ($m['status']) {
                    'lengkap' => 'bg-success',
                    'sebagian' => 'bg-warning',
                    default => 'bg-transparent',
                };
                $tooltip = "{$m['kode']} — {$m['nama']}: {$m['tahap_selesai']}/{$m['total_tahap']} tahap ({$m['status_label']})";
                if (! empty($m['tahap_berikutnya'])) {
                    $tooltip .= " · Berikutnya: {$m['tahap_berikutnya']}";
                }
            @endphp
            <div class="{{ $compact ? 'h-1.5' : 'h-2' }} rounded-full bg-border overflow-hidden" title="{{ $tooltip }}">
                <div class="h-full rounded-full transition-all duration-500 {{ $barClass }}"
                     style="width: {{ (int) $m['persen'] }}%"></div>
            </div>
        @endforeach
    </div>

    {{-- 5 Chip Status Modul --}}
    <div class="flex flex-wrap items-center gap-1.5 {{ $compact ? 'mt-1.5' : 'mt-2.5' }}">
        @foreach($modulList as $m)
            @php
                $chipClass = match ($m['status']) {
                    'lengkap' => 'bg-success-bg text-success border-success/30',
                    'sebagian' => 'bg-warning-bg text-warning border-warning/30',
                    default => 'bg-surface-soft text-muted border-border',
                };
                $tooltip = "{$m['kode']} — {$m['nama']}: {$m['tahap_selesai']}/{$m['total_tahap']} tahap ({$m['status_label']})";
                if (! empty($m['tahap_berikutnya'])) {
                    $tooltip .= " · Berikutnya: {$m['tahap_berikutnya']}";
                }
            @endphp
            <span
                title="{{ $tooltip }}"
                class="inline-flex items-center gap-1 {{ $compact ? 'px-1.5 py-0.5 text-[10px]' : 'px-2 py-0.5 text-[11px]' }} rounded-md border font-mono font-semibold leading-none transition-colors {{ $chipClass }}"
            >
                @if($m['status'] === 'lengkap')
                    <svg class="w-2.5 h-2.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                @elseif($m['status'] === 'sebagian')
                    <span class="w-1.5 h-1.5 rounded-full bg-warning shrink-0" aria-hidden="true"></span>
                @endif
                <span>{{ $m['kode'] }}</span>
                @if($m['status'] === 'sebagian' && ! $compact)
                    <span class="opacity-80 font-sans font-medium text-[10px]">{{ $m['tahap_selesai'] }}/{{ $m['total_tahap'] }}</span>
                @endif
            </span>
        @endforeach
    </div>

    {{-- Legenda lengkap 5 modul --}}
    @if($showLegend && ! $compact)
        <p class="text-[11px] text-muted mt-2 leading-snug">
            MR Risiko &middot; MPN Pengetahuan &middot; MPR Perubahan &middot; MKB Keberlangsungan &middot; MRP Relasi
        </p>
    @endif
</div>
