<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>MR-{{ $konteks->tahun_penilaian }}</span>
                <span>&middot;</span>
                <span>Tahun Penilaian {{ $konteks->tahun_penilaian }} / Pelaksanaan {{ $konteks->tahun_pelaksanaan ?? $konteks->tahun_penilaian }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $konteks->nama_upr ?: ($konteks->layanan?->nama_layanan ?? 'Unit Pemilik Risiko') }}
            </h1>
            <p class="text-sm text-muted mt-1">
                {{ $konteks->nama_instansi ?: ($konteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah') }}
                &mdash; Peta Proses Manajemen Risiko Pemerintah Digital
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('export.mr', $konteks) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-border bg-surface-soft hover:bg-border text-sm font-medium text-text transition-colors">
                <svg class="w-4 h-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel (.xlsx)
            </a>
            @if($isEditable && $nextStep)
                <a href="{{ $nextStep['url'] }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all shrink-0">
                    <span>Lanjutkan: Langkah {{ $nextStep['no'] }}</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </a>
            @endif
        </div>
    </div>

    @if(! $isEditable)
        <div class="mb-6 rounded-lg bg-info/10 border border-info/20 px-4 py-3 text-sm text-info">
            Anda melihat dokumen Manajemen Risiko ini dalam mode <strong>read-only</strong>.
        </div>
    @endif

    {{-- Baris Ringkasan Atas: Progres Alur MR & Profil Sebaran Risiko --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        {{-- Kartu Progres 7 Tahapan & Selera Risiko --}}
        <div class="rounded-xl border border-border bg-surface p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="font-semibold text-text-strong uppercase tracking-wider">Kelengkapan Alur MR</span>
                    <span class="font-bold text-accent">{{ $completedCount }} / {{ $totalSteps }} Tahapan Selesai</span>
                </div>
                <div class="h-2 rounded-full bg-border overflow-hidden mb-3">
                    <div class="h-2 rounded-full bg-accent transition-all duration-300"
                         style="width: {{ $totalSteps > 0 ? round(($completedCount / $totalSteps) * 100) : 0 }}%"></div>
                </div>
                <p class="text-xs text-muted leading-relaxed">
                    Ikuti urutan <strong>Formulir 0.0 sampai 3.1</strong> di bawah ini untuk melengkapi penetapan konteks, penilaian risiko, hingga pemantauan mitigasi.
                </p>
            </div>

            <div class="mt-4 pt-3 border-t border-border space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-muted">Batas Selera Risiko:</span>
                    <span class="font-bold font-mono px-2.5 py-0.5 rounded border {{ $seleraColor }}">
                        Skor {{ $seleraRisiko }} ({{ $seleraLabel }})
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-muted">Sasaran UPR:</span>
                    <span class="font-semibold text-text-strong">
                        {{ $jmlSasaran }} sasaran &middot; {{ $jmlIndikator }} indikator
                    </span>
                </div>
            </div>
        </div>

        {{-- Kartu Ringkasan Profil & Sebaran Risiko --}}
        <div class="lg:col-span-2 rounded-xl border border-border bg-surface p-5 flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-text-strong uppercase tracking-wider">Ringkasan Profil &amp; Sebaran Risiko SPBE</h2>
                    <p class="text-xs text-muted mt-0.5">
                        Risiko dengan besaran di atas <strong>{{ $seleraRisiko }}</strong> wajib memiliki rencana aksi penanganan/mitigasi.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('risiko.peta', $konteks) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-border bg-surface-soft hover:bg-border text-xs font-semibold text-text transition-colors">
                        Lihat Heatmap 5&times;5 &rarr;
                    </a>
                </div>
            </div>

            {{-- Baris KPI Risiko --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-3">
                <div class="rounded-lg border border-border bg-surface-soft p-3">
                    <p class="text-[11px] text-muted uppercase font-semibold">Total Risiko</p>
                    <p class="text-xl font-bold text-text-strong mt-0.5">{{ $totalRisiko }}</p>
                    <p class="text-[11px] text-muted mt-0.5">{{ $risikoDiterima }} di bawah/sesuai selera</p>
                </div>
                <div class="rounded-lg border border-danger/30 bg-danger/10 p-3">
                    <p class="text-[11px] text-danger uppercase font-semibold">Wajib Mitigasi (&gt; {{ $seleraRisiko }})</p>
                    <p class="text-xl font-bold text-danger mt-0.5">{{ $risikoWajibMitigasi }}</p>
                    <p class="text-[11px] text-muted mt-0.5">Melampaui selera risiko</p>
                </div>
                <div class="col-span-2 sm:col-span-1 rounded-lg border border-accent/30 bg-accent/10 p-3">
                    <p class="text-[11px] text-accent uppercase font-semibold">Realisasi Pemantauan</p>
                    <p class="text-xl font-bold text-text-strong mt-0.5">{{ $totalPemantauan }}</p>
                    <p class="text-[11px] text-muted mt-0.5">{{ $risikoDipantau }} dari {{ $totalRisiko }} risiko dipantau</p>
                </div>
            </div>

            {{-- Distribusi 4 Kategori Level Besaran Risiko --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                <div class="rounded-lg border border-risk-low/30 bg-risk-low-bg p-2.5">
                    <p class="text-[11px] font-semibold text-risk-low">Rendah (1–4)</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ $distribusiLevel['Rendah'] ?? 0 }} <span class="text-[10px] font-normal text-muted">risiko</span></p>
                </div>
                <div class="rounded-lg border border-risk-medium/30 bg-risk-medium-bg p-2.5">
                    <p class="text-[11px] font-semibold text-risk-medium">Sedang (5–9)</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ $distribusiLevel['Sedang'] ?? 0 }} <span class="text-[10px] font-normal text-muted">risiko</span></p>
                </div>
                <div class="rounded-lg border border-risk-high/30 bg-risk-high-bg p-2.5">
                    <p class="text-[11px] font-semibold text-risk-high">Tinggi (10–16)</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ $distribusiLevel['Tinggi'] ?? 0 }} <span class="text-[10px] font-normal text-muted">risiko</span></p>
                </div>
                <div class="rounded-lg border border-risk-critical/30 bg-risk-critical-bg p-2.5">
                    <p class="text-[11px] font-semibold text-risk-critical">Sangat Tinggi (17–25)</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ $distribusiLevel['Sangat Tinggi'] ?? 0 }} <span class="text-[10px] font-normal text-muted">risiko</span></p>
                </div>
            </div>
        </div>
    </div>

    {{-- Peta Visual 3 Tahap & 7 Langkah Manajemen Risiko --}}
    @php
        $tahapMeta = [
            1 => [
                'nama'     => 'TAHAP 1: PENETAPAN KONTEKS (FORMULIR 0.0)',
                'sub'      => 'Menetapkan profil Unit Pemilik Risiko (UPR), selera risiko, sasaran & indikator kinerja, serta struktur pelaksana.',
                'border'   => 'border-blue-500/30',
                'headerBg' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
                'colSpan'  => 'lg:col-span-2',
                'gridCols' => 'grid-cols-1 lg:grid-cols-3',
            ],
            2 => [
                'nama'     => 'TAHAP 2: PENILAIAN & PENANGANAN RISIKO (FORMULIR 1.0 & 2.0)',
                'sub'      => 'Mengidentifikasi peristiwa risiko, menghitung besaran risiko, merumuskan rencana mitigasi, dan menandai layanan digital prioritas.',
                'border'   => 'border-emerald-500/30',
                'headerBg' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                'colSpan'  => '',
                'gridCols' => 'grid-cols-1',
            ],
            3 => [
                'nama'     => 'TAHAP 3: VISUALISASI & PEMANTAUAN (FORMULIR 3.0 & 3.1)',
                'sub'      => 'Memetakan sebaran risiko pada matriks 5×5 serta memantau realisasi pelaksanaan mitigasi beserta bukti dukungnya.',
                'border'   => 'border-amber-500/30',
                'headerBg' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                'colSpan'  => '',
                'gridCols' => 'grid-cols-1',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach([1, 2, 3] as $tahapNo)
            @php
                $meta = $tahapMeta[$tahapNo];
                $tahapSteps = collect($steps)->where('tahap', $tahapNo);
            @endphp
            <div class="rounded-xl border {{ $meta['border'] }} {{ $meta['colSpan'] }} bg-surface overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 border-b border-border {{ $meta['headerBg'] }}">
                    <h3 class="text-sm font-bold tracking-wide">{{ $meta['nama'] }}</h3>
                    <p class="text-xs text-muted mt-0.5">{{ $meta['sub'] }}</p>
                </div>

                <div class="p-4 grid {{ $meta['gridCols'] }} gap-3 flex-1">
                    @foreach($tahapSteps as $step)
                        <a href="{{ $step['url'] }}"
                           class="group flex items-start justify-between gap-4 p-4 rounded-xl border border-border bg-surface-soft hover:bg-surface hover:border-accent/50 transition-all">
                            <div class="flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold shrink-0 {{ $step['done'] ? 'bg-emerald-500/15 text-emerald-500 border border-emerald-500/30' : 'bg-primary/10 text-primary border border-primary/20' }}">
                                    @if($step['done'])
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        {{ $step['no'] }}
                                    @endif
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-text-strong group-hover:text-accent transition-colors">
                                            Langkah {{ $step['no'] }}: {{ $step['judul'] }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-surface border border-border text-muted">
                                            {{ $step['formulir'] }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-muted mt-1 leading-relaxed">{{ $step['deskripsi'] }}</p>
                                    <div class="mt-2 inline-flex items-center gap-1.5 text-[11px] font-medium {{ $step['done'] ? 'text-emerald-500' : 'text-muted' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $step['done'] ? 'bg-emerald-500' : 'bg-muted/60' }}"></span>
                                        <span>{{ $step['status_text'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="text-xs font-semibold text-accent group-hover:translate-x-0.5 transition-transform shrink-0 self-center">
                                {{ $isEditable ? 'Buka' : 'Lihat' }} &rarr;
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
