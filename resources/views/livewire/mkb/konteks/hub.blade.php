<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>{{ $konteks->id_layanan_prioritas ?: 'MKB-' . $konteks->tahun_penilaian }}</span>
                <span>&middot;</span>
                <span>Tahun Penilaian {{ $konteks->tahun_penilaian }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $konteks->nama_layanan_prioritas ?: ($konteks->layanan?->nama_layanan ?? 'Layanan') }}
            </h1>
            <p class="text-sm text-muted mt-1">
                {{ $konteks->nama_instansi ?: ($konteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah') }}
                &mdash; Peta Proses Manajemen Keberlangsungan Bisnis (BCP / DRP)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('export.mkb', $konteks) }}"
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
            Anda melihat dokumen MKB (BCP/DRP) ini dalam mode <strong>read-only</strong>.
        </div>
    @endif

    {{-- Ringkasan Progres & Status Kritikalitas BIA 1.0 --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        {{-- Kartu Progres 8 Langkah --}}
        <div class="rounded-xl border border-border bg-surface p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="font-semibold text-text-strong uppercase tracking-wider">Kelengkapan Alur MKB</span>
                    <span class="font-bold text-accent">{{ $completedCount }} / {{ $totalSteps }} Tahapan Selesai</span>
                </div>
                <div class="h-2 rounded-full bg-border overflow-hidden mb-3">
                    <div class="h-2 rounded-full bg-accent transition-all duration-300"
                         style="width: {{ $totalSteps > 0 ? round(($completedCount / $totalSteps) * 100) : 0 }}%"></div>
                </div>
                <p class="text-xs text-muted leading-relaxed">
                    Ikuti urutan <strong>Langkah 1 sampai 8</strong> di bawah ini sesuai standar Proses Manajemen Keberlangsungan Bisnis Pemerintah Digital.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-border flex items-center justify-between text-xs">
                <span class="text-muted">Kategori Layanan:</span>
                <span class="font-semibold text-text-strong px-2 py-0.5 rounded bg-surface-soft border border-border">
                    {{ $konteks->kategori_layanan ?: 'Belum ditetapkan' }}
                </span>
            </div>
        </div>

        {{-- Kartu Hasil Penilaian Kritikalitas (Formulir 9 / BIA 1.0) --}}
        <div class="lg:col-span-2 rounded-xl border border-border bg-surface p-5">
            @php
                $persen = (float) ($kritikalitas?->persentase_nilai ?? 0);
                $kesimpulan = $kritikalitas?->kesimpulan;
                $tierInfo = match(true) {
                    !$kritikalitas => [
                        'badge' => 'Belum Dinilai',
                        'color' => 'bg-surface-soft text-muted border-border',
                        'tier' => 'Silakan isi Formulir 9 (Langkah 5A) untuk mengetahui apakah layanan ini wajib menyusun BCP atau DRP.',
                    ],
                    $persen > 90 => [
                        'badge' => 'DRP — Hot Recovery (> 90%)',
                        'color' => 'bg-danger/15 text-danger border-danger/30',
                        'tier' => 'Wajib menyusun DRP & BCP penuh. Rekomendasi: Redundansi penuh (kapasitas 75%–100%), sinkronisasi data real-time, target waktu pemulihan 1–3 jam.',
                    ],
                    $persen >= 70 => [
                        'badge' => 'DRP — Warm Standby (70%–90%)',
                        'color' => 'bg-danger/15 text-danger border-danger/30',
                        'tier' => 'Wajib menyusun DRP (termasuk BCP). Rekomendasi: Server cadangan aktif berkala (kapasitas 50%–75%), sinkronisasi data periodik, target waktu pemulihan 4–8 jam.',
                    ],
                    $persen >= 50 => [
                        'badge' => 'BCP — Cold Standby (50%–70%)',
                        'color' => 'bg-warning/15 text-warning border-warning/30',
                        'tier' => 'Fokus pada BCP & Pemulihan TIK dasar. Rekomendasi: Perangkat cadangan/manual backup-restore dan prosedur pelayanan alternatif (pemulihan 8–16 jam).',
                    ],
                    $persen >= 40 => [
                        'badge' => 'BCP — Operasional Dasar (40%–50%)',
                        'color' => 'bg-warning/15 text-warning border-warning/30',
                        'tier' => 'Fokus pada prosedur operasional alternatif (BCP) agar pelayanan tetap berjalan secara manual/terbatas saat gangguan.',
                    ],
                    default => [
                        'badge' => 'NON BCP/DRP (< 40%)',
                        'color' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                        'tier' => 'Dampak gangguan rendah; tidak memerlukan infrastruktur DRC khusus, cukup prosedur penanganan gangguan standar.',
                    ],
                };
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-text-strong uppercase tracking-wider">Hasil Analisis Kritikalitas Layanan (Formulir 9 — BIA 1.0)</h2>
                    <p class="text-xs text-muted mt-0.5">Menentukan tingkat kekritisan layanan berdasarkan 4 aspek penilaian (Total Bobot 144)</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full border text-xs font-bold {{ $tierInfo['color'] }}">
                    {{ $tierInfo['badge'] }}
                </span>
            </div>

            <p class="text-xs text-text bg-surface-soft border border-border rounded-lg p-3 mb-4 leading-relaxed">
                {{ $tierInfo['tier'] }}
            </p>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-center">
                <div class="rounded-lg border border-border bg-surface-soft p-2.5">
                    <p class="text-[11px] text-muted">Dampak Operasional</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ number_format((float) ($kritikalitas?->skor_dampak_operasional ?? 0), 1) }} <span class="text-[10px] font-normal text-muted">/ 56</span></p>
                </div>
                <div class="rounded-lg border border-border bg-surface-soft p-2.5">
                    <p class="text-[11px] text-muted">Ketergantungan Pengguna</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ number_format((float) ($kritikalitas?->skor_ketergantungan_pengguna ?? 0), 1) }} <span class="text-[10px] font-normal text-muted">/ 40</span></p>
                </div>
                <div class="rounded-lg border border-border bg-surface-soft p-2.5">
                    <p class="text-[11px] text-muted">Solusi Alternatif</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ number_format((float) ($kritikalitas?->skor_solusi_alternatif ?? 0), 1) }} <span class="text-[10px] font-normal text-muted">/ 24</span></p>
                </div>
                <div class="rounded-lg border border-border bg-surface-soft p-2.5">
                    <p class="text-[11px] text-muted">Ketergantungan Sistem</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">{{ number_format((float) ($kritikalitas?->skor_ketergantungan_sistem ?? 0), 1) }} <span class="text-[10px] font-normal text-muted">/ 24</span></p>
                </div>
                <div class="col-span-2 sm:col-span-1 rounded-lg border border-accent/30 bg-accent/10 p-2.5">
                    <p class="text-[11px] text-accent font-semibold">Total Skor BIA</p>
                    <p class="text-sm font-bold text-text-strong mt-0.5">
                        {{ number_format((float) ($kritikalitas?->total_nilai ?? 0), 1) }}
                        <span class="text-xs text-accent">({{ number_format($persen, 1) }}%)</span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Peta Visual 4 Aspek & 8 Langkah (Sesuai Sheet 1: Gambar Proses) --}}
    @php
        $aspekMeta = [
            1 => [
                'nama' => 'ASPEK 1: PENETAPAN KONTEKS',
                'sub'  => 'Menetapkan ruang lingkup layanan, siapa yang bertugas, cara komunikasi darurat, dan kebutuhan sumber daya.',
                'border' => 'border-blue-500/30',
                'headerBg' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
            ],
            2 => [
                'nama' => 'ASPEK 2: ANALISIS DAMPAK BISNIS (BIA)',
                'sub'  => 'Menilai tingkat kekritisan layanan dan mengidentifikasi potensi gangguan beserta target waktu pulihnya.',
                'border' => 'border-emerald-500/30',
                'headerBg' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            ],
            3 => [
                'nama' => 'ASPEK 3: STRATEGI PEMULIHAN (BCS)',
                'sub'  => 'Menyusun langkah-langkah kerja berurutan untuk mengatasi setiap gangguan yang telah diidentifikasi.',
                'border' => 'border-amber-500/30',
                'headerBg' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
            ],
            4 => [
                'nama' => 'ASPEK 4: UJI COBA & EVALUASI',
                'sub'  => 'Melakukan simulasi latihan pemulihan, mencatat waktu aktual, dan mengevaluasi hal yang perlu diperbaiki.',
                'border' => 'border-purple-500/30',
                'headerBg' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach([1, 2, 3, 4] as $aspekNo)
            @php
                $meta = $aspekMeta[$aspekNo];
                $aspekSteps = collect($steps)->where('aspek', $aspekNo);
            @endphp
            <div class="rounded-xl border {{ $meta['border'] }} bg-surface overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 border-b border-border {{ $meta['headerBg'] }}">
                    <h3 class="text-sm font-bold tracking-wide">{{ $meta['nama'] }}</h3>
                    <p class="text-xs text-muted mt-0.5">{{ $meta['sub'] }}</p>
                </div>

                <div class="p-4 space-y-3 flex-1">
                    @foreach($aspekSteps as $step)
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
