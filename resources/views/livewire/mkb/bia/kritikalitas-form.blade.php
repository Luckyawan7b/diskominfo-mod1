<div class="pb-24">
    {{-- Floating Toast Notification --}}
    <div
        x-data="{
            show: false,
            title: 'Berhasil',
            message: '',
            timeout: null,
            init() {
                @if (session('notify'))
                    this.notify(@js(session('notify')), 'Berhasil');
                @elseif (session('success'))
                    this.notify(@js(session('success')), 'Berhasil');
                @endif
            },
            notify(msg, customTitle = 'Berhasil') {
                this.message = msg || '';
                this.title = customTitle || 'Berhasil';
                this.show = true;
                clearTimeout(this.timeout);
                this.timeout = setTimeout(() => { this.show = false; }, 4000);
            }
        }"
        x-on:notify.window="notify($event.detail.message, $event.detail.title || 'Berhasil')"
        x-show="show"
        x-cloak
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:translate-x-4"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave-end="opacity-0 translate-y-3 sm:translate-y-0 sm:translate-x-4"
        style="display: none;"
        role="status"
        aria-live="polite"
        class="fixed top-20 right-4 sm:right-6 z-50 max-w-sm w-full bg-surface border border-emerald-500/30 rounded-xl shadow-xl p-4 flex items-start gap-3 backdrop-blur-md"
    >
        <div class="w-8 h-8 rounded-full bg-emerald-500/15 text-emerald-500 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <div class="flex-1 min-w-0 pt-0.5">
            <p class="text-sm font-semibold text-text-strong" x-text="title"></p>
            <p class="text-xs text-muted mt-0.5 break-words leading-relaxed" x-text="message"></p>
        </div>
        <button type="button" @click="show = false" class="text-muted hover:text-text p-1 rounded-md transition-colors shrink-0 cursor-pointer" title="Tutup">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Top Navigation --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-muted mb-1">
                <a href="{{ route('konteks-mkb.form', $konteks) }}" class="hover:text-accent transition font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Ringkasan Konteks MKB ({{ $konteks->tahun_penilaian }})
                </a>
                <span>/</span>
                <span class="text-text font-semibold">Aspek 2A: Kritikalitas Layanan (BIA 1.0)</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                Formulir 9 — Penilaian Kritikalitas Layanan (BIA 1.0)
            </h1>
            <p class="text-xs text-muted mt-1">
                Jawab 30 indikator di bawah ini untuk mengukur seberapa kritis layanan digital Anda dan menentukan apakah wajib menyusun dokumen <strong>DRP (≥ 70%)</strong> atau <strong>BCP (40% – 69,9%)</strong>.
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('mkb.penetapan-konteks.form', $konteks) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition">
                ← Aspek 1
            </a>
            <a href="{{ route('mkb.dampak.index', $konteks) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:border-accent/40 hover:text-accent transition">
                Lanjut ke BIA 1.1 (Form 10) →
            </a>
        </div>
    </div>

    @if (!$isEditable)
        <div class="mb-5 p-3.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/50 flex items-center gap-3">
            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <p class="text-xs text-amber-800 dark:text-amber-300 font-medium">
                Mode Baca Saja (Read-Only) — Kuesioner ini tidak dapat diubah.
            </p>
        </div>
    @endif

    {{-- Card 1: Identitas Layanan yang Dinilai + Rekap Skor Live --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <div class="lg:col-span-7 bg-surface border border-border rounded-xl p-5 shadow-2xs space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-text-strong">Identitas Layanan yang Dinilai</h2>
                <span class="text-[11px] text-muted">Otomatis terhubung dengan Formulir 1</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">Nama Layanan / Sistem TIK <span class="text-rose-500">*</span></label>
                    <input type="text"
                           wire:model="nama_layanan_tik"
                           @disabled(!$isEditable)
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    @error('nama_layanan_tik') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">Perangkat Daerah / Instansi <span class="text-rose-500">*</span></label>
                    <input type="text"
                           wire:model="instansi"
                           @disabled(!$isEditable)
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    @error('instansi') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-text-strong mb-1">Sistem / Layanan Pendukung Terkait</label>
                <input type="text"
                       wire:model="layanan_pendukung"
                       @disabled(!$isEditable)
                       placeholder="Contoh: Jaringan Intra Pemda, Pusat Data Kominfo, Layanan TTE BSrE, Dukcapil"
                       class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
            </div>
        </div>

        {{-- Live Score Summary Box --}}
        <div class="lg:col-span-5 bg-surface border border-border rounded-xl p-5 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-muted">Hasil Kalkulasi Otomatis (BIA 1.0)</span>
                    <span class="text-xs font-semibold text-text-strong">{{ $answeredCount }} / {{ $totalKriteria }} Terjawab</span>
                </div>

                @php
                    $kesimpulan = $rekap['kesimpulan'] ?? 'NON BCP/DRP';
                    $badgeStyles = match ($kesimpulan) {
                        'DRP' => 'bg-rose-100 text-rose-700 border-rose-300 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
                        'BCP' => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                        default => 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-700',
                    };
                @endphp

                <div class="flex items-center justify-between p-3.5 rounded-xl bg-surface-soft border border-border mb-3">
                    <div>
                        <p class="text-[11px] text-muted">Total Nilai Tertimbang</p>
                        <p class="text-2xl font-extrabold text-text-strong">
                            {{ number_format($rekap['total_nilai'], 2, ',', '.') }}
                            <span class="text-xs font-normal text-muted">/ 144,00 ({{ number_format($rekap['persentase_nilai'], 1, ',', '.') }}%)</span>
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-3 py-1 rounded-lg text-xs font-extrabold border {{ $badgeStyles }}">
                            {{ $kesimpulan }}
                        </span>
                        <p class="text-[10px] text-muted mt-1">
                            @if ($kesimpulan === 'DRP')
                                Kritikalitas Tinggi (≥ 70%)
                            @elseif ($kesimpulan === 'BCP')
                                Kritikalitas Sedang (40% – 69,9%)
                            @else
                                Kritikalitas Rendah (< 40%)
                            @endif
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-[11px]">
                    <div class="px-2.5 py-1.5 rounded-lg bg-surface-soft border border-border flex justify-between">
                        <span class="text-muted">1. Dampak Operasional:</span>
                        <span class="font-bold text-text-strong">{{ number_format($rekap['skor_dampak_operasional'], 2, ',', '.') }} / 56</span>
                    </div>
                    <div class="px-2.5 py-1.5 rounded-lg bg-surface-soft border border-border flex justify-between">
                        <span class="text-muted">2. Ketergantungan Pengguna:</span>
                        <span class="font-bold text-text-strong">{{ number_format($rekap['skor_ketergantungan_pengguna'], 2, ',', '.') }} / 40</span>
                    </div>
                    <div class="px-2.5 py-1.5 rounded-lg bg-surface-soft border border-border flex justify-between">
                        <span class="text-muted">3. Solusi Alternatif:</span>
                        <span class="font-bold text-text-strong">{{ number_format($rekap['skor_solusi_alternatif'], 2, ',', '.') }} / 24</span>
                    </div>
                    <div class="px-2.5 py-1.5 rounded-lg bg-surface-soft border border-border flex justify-between">
                        <span class="text-muted">4. Ketergantungan Sistem:</span>
                        <span class="font-bold text-text-strong">{{ number_format($rekap['skor_ketergantungan_sistem'], 2, ',', '.') }} / 24</span>
                    </div>
                </div>
            </div>

            <div class="mt-3 pt-2.5 border-t border-border text-[11px] text-muted">
                @if ($kesimpulan === 'DRP')
                    <strong class="text-rose-600 dark:text-rose-400">Rekomendasi Kesiapan (DRP):</strong> Layanan sangat kritis. Wajib menyiapkan pencadangan sistem/database terpisah (DRC/Cloud) dan prosedur pemulihan teknis cepat oltre layanan alternatif.
                @elseif ($kesimpulan === 'BCP')
                    <strong class="text-amber-700 dark:text-amber-400">Rekomendasi Kesiapan (BCP):</strong> Layanan penting. Wajib menyiapkan prosedur pelayanan alternatif/manual (workaround) dan backup berkala selama sistem utama diperbaiki.
                @else
                    <strong>Rekomendasi Kesiapan (NON BCP/DRP):</strong> Gangguan dapat ditoleransi lebih lama; cukup ditangani melalui prosedur operasional pemeliharaan TI standar.
                @endif
            </div>
        </div>
    </div>

    {{-- Category Filter Pills --}}
    @php
        $catDescriptions = [
            'dampak_operasional' => [
                'badge' => 'Bagian 1 dari 4 • Bobot Maks 56',
                'question' => 'Pertanyaan Pemandu: "Setelah layanan mati berapa jam (t), dampak buruk di bawah ini mulai terjadi pada instansi/masyarakat?"',
                'hint' => 'Semakin cepat dampak buruk muncul (misal ≤ 3 jam sudah lumpuh), semakin tinggi tingkat kekritisannya.',
            ],
            'ketergantungan_pengguna' => [
                'badge' => 'Bagian 2 dari 4 • Bobot Maks 40',
                'question' => 'Pertanyaan Pemandu: "Seberapa besar ketergantungan pengguna (pegawai, masyarakat, pimpinan, instansi lain) terhadap aplikasi ini?"',
                'hint' => 'Pilih Tinggi/Sering jika aktivitas harian pengguna langsung terhenti tanpa aplikasi ini.',
            ],
            'solusi_alternatif' => [
                'badge' => 'Bagian 3 dari 4 • Bobot Maks 24',
                'question' => 'Pertanyaan Pemandu: "Jika aplikasi mati, apakah ada cara manual / alternatif sementara (workaround) untuk tetap melayani?"',
                'hint' => 'Pilih Tinggi / Tidak Tergantikan jika sama sekali tidak bisa dikerjakan secara manual.',
            ],
            'ketergantungan_sistem' => [
                'badge' => 'Bagian 4 dari 4 • Bobot Maks 24',
                'question' => 'Pertanyaan Pemandu: "Seberapa besar ketergantungan layanan ini pada pembaruan data real-time, integrasi sistem lain, dan jaringan?"',
                'hint' => 'Pilih Tinggi jika kehilangan data beberapa menit saja atau putus jaringan langsung menggagalkan layanan.',
            ],
        ];

        $waktuHumanLabels = [
            't ≤ 3'     => '≤ 3 Jam (Sangat Cepat)',
            '3<t≤8'     => '3 – 8 Jam (< 1 Hari Kerja)',
            '8<t≤16'    => '8 – 16 Jam (1 – 2 Hari Kerja)',
            '16<t≤24'   => '16 – 24 Jam (1 Hari Penuh)',
            '24<t≤48'   => '24 – 48 Jam (2 Hari)',
            't >48'     => '> 48 Jam / Tidak Terdampak',
        ];
    @endphp

    {{-- 4 Kategori Kriteria BIA --}}
    <div class="space-y-6">
        @foreach ($groupedKriteria as $kategoriKey => $items)
            <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                {{-- Header Kategori --}}
                <div class="px-6 py-4 border-b border-border bg-surface-soft/60">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-primary/10 text-primary">
                                {{ $catDescriptions[$kategoriKey]['badge'] ?? 'Kriteria BIA' }}
                            </span>
                            <h2 class="text-sm font-bold text-text-strong">
                                {{ $kategoriLabels[$kategoriKey] ?? $kategoriKey }}
                            </h2>
                        </div>
                    </div>
                    <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mt-1.5">
                        {{ $catDescriptions[$kategoriKey]['question'] ?? '' }}
                    </p>
                    <p class="text-[11px] text-muted mt-0.5">
                        {{ $catDescriptions[$kategoriKey]['hint'] ?? '' }}
                    </p>
                </div>

                {{-- Daftar Pertanyaan dalam Kategori --}}
                <div class="divide-y divide-border">
                    @foreach ($items as $kriteria)
                        @php
                            $ans = $answers[$kriteria->id] ?? null;
                            $selectedPilihan = $ans['pilihan'] ?? '';
                            $selectedSkor = $ans['skor_pilihan'] ?? null;
                            $nilaiTertimbang = $ans['nilai_tertimbang'] ?? 0;
                        @endphp
                        <div wire:key="kriteria-{{ $kriteria->id }}" class="p-5 hover:bg-surface-soft/30 transition">
                            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                                {{-- Teks Kriteria --}}
                                <div class="lg:w-5/12">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-6 h-6 rounded-lg bg-surface-soft border border-border text-xs font-bold text-text-strong flex items-center justify-center shrink-0 mt-0.5">
                                            {{ $kriteria->urutan_global }}
                                        </span>
                                        <div>
                                            <p class="text-xs font-semibold text-text-strong leading-relaxed">
                                                {{ $kriteria->kriteria }}
                                            </p>
                                            <div class="flex items-center gap-3 mt-1.5 text-[11px] text-muted">
                                                <span>Bobot: <strong class="text-text">{{ $kriteria->bobot }}%</strong></span>
                                                @if ($selectedSkor !== null && $selectedPilihan !== '')
                                                    <span>•</span>
                                                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">
                                                        Skor: {{ $selectedSkor }} → Nilai: {{ number_format($nilaiTertimbang, 2, ',', '.') }}
                                                    </span>
                                                    @if ($isEditable)
                                                        <span>•</span>
                                                        <button type="button"
                                                                wire:click="clearOption({{ $kriteria->id }})"
                                                                class="text-rose-600 hover:text-rose-700 font-semibold hover:underline cursor-pointer">
                                                            Hapus Pilihan
                                                        </button>
                                                    @endif
                                                @else
                                                    <span>•</span>
                                                    <span class="text-amber-600 dark:text-amber-400">Belum dipilih</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tombol Pilihan Opsi --}}
                                <div class="lg:w-7/12 space-y-2.5">
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                        @foreach ($kriteria->opsi_pilihan as $opsi)
                                            @php
                                                $isSelected = $selectedPilihan === $opsi['label'] && $selectedSkor === (int) $opsi['skor'];
                                                $displayLabel = $waktuHumanLabels[$opsi['label']] ?? $opsi['label'];
                                            @endphp
                                            <button type="button"
                                                    @if ($isEditable)
                                                        wire:click="selectOption({{ $kriteria->id }}, '{{ addslashes($opsi['label']) }}', {{ (int) $opsi['skor'] }})"
                                                    @endif
                                                    @disabled(!$isEditable)
                                                    class="px-3 py-2 rounded-lg border text-left transition flex flex-col justify-between cursor-pointer disabled:cursor-not-allowed {{ $isSelected ? 'border-primary bg-primary text-white shadow-2xs' : 'border-border bg-surface hover:border-accent/50 text-text' }}">
                                                <span class="text-[11px] font-bold leading-snug {{ $isSelected ? 'text-white' : 'text-text-strong' }}">
                                                    {{ $displayLabel }}
                                                </span>
                                                <span class="text-[10px] mt-1 {{ $isSelected ? 'text-white/80' : 'text-muted' }}">
                                                    @if (isset($waktuHumanLabels[$opsi['label']]))
                                                        Kode: {{ $opsi['label'] }} •
                                                    @endif
                                                    Skor {{ $opsi['skor'] }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>

                                    {{-- Keterangan Tambahan (Opsional) --}}
                                    <div>
                                        <input type="text"
                                               wire:model.blur="answers.{{ $kriteria->id }}.keterangan"
                                               @disabled(!$isEditable)
                                               placeholder="Catatan / alasan singkat (opsional)..."
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-[11px] text-text placeholder:text-muted/70 focus:border-accent focus:outline-hidden disabled:opacity-60">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Sticky Bottom Action Bar --}}
    <div class="fixed bottom-0 left-0 right-0 z-40 bg-surface/95 backdrop-blur-md border-t border-border px-6 py-3.5 shadow-lg">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <div>
                    <span class="text-muted">Progres Pengisian:</span>
                    <strong class="text-text-strong ml-1">{{ $answeredCount }} / {{ $totalKriteria }} kriteria</strong>
                </div>
                <span class="text-border">|</span>
                <div>
                    <span class="text-muted">Total Skor:</span>
                    <strong class="text-text-strong ml-1">{{ number_format($rekap['total_nilai'], 2, ',', '.') }} / 144 ({{ number_format($rekap['persentase_nilai'], 1, ',', '.') }}%)</strong>
                </div>
                <span class="text-border">|</span>
                <div>
                    <span class="text-muted">Kesimpulan:</span>
                    <span class="ml-1 px-2 py-0.5 rounded-md text-[11px] font-extrabold border {{ $badgeStyles }}">
                        {{ $kesimpulan }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($isEditable)
                    <button type="button"
                            wire:click="save"
                            class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Simpan Formulir 9 (BIA 1.0)
                    </button>
                    <button type="button"
                            wire:click="saveAndNext"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                        Lanjut ke Formulir 10 (BIA 1.1) →
                    </button>
                @else
                    <a href="{{ route('mkb.dampak.index', $konteks) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition">
                        Lanjut ke Formulir 10 (BIA 1.1) →
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
