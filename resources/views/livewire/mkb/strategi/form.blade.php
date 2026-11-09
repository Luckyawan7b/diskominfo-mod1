<div class="pb-16">
    {{-- Floating Toast Notification --}}
    <div x-data="{ show: false, title: '', message: '' }"
         x-on:notify.window="title = $event.detail.title || 'Berhasil'; message = $event.detail.message || ''; show = true; setTimeout(() => show = false, 3500)"
         x-show="show"
         x-transition
         style="display: none;"
         class="fixed bottom-6 right-6 z-50 max-w-sm bg-surface border border-emerald-200 dark:border-emerald-800/60 rounded-xl shadow-lg p-4 flex items-start gap-3">
        <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-text-strong" x-text="title"></p>
            <p class="text-xs text-muted mt-0.5 leading-relaxed" x-text="message"></p>
        </div>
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
                <span class="text-text font-semibold">Aspek 3: Strategi Pemulihan (Formulir 11)</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                Formulir 11 — Strategi dan Langkah Pemulihan Layanan (BCS)
            </h1>
            <p class="text-xs text-muted mt-1">
                Setiap potensi gangguan dari <strong>Formulir 10 (BIA 1.1)</strong> otomatis ditampilkan di bawah ini. Bapak/Ibu cukup mengklik tombol <strong>"Susun Otomatis dari Skenario BIA"</strong> tanpa perlu mengetik ulang dari nol.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($isEditable && !empty($cards))
                <button type="button"
                        wire:click="autoFillAllFromBia"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Susun Otomatis Semua dari BIA 1.1
                </button>
                <button type="button"
                        wire:click="saveAll"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                    Simpan Semua Strategi
                </button>
                <button type="button"
                        wire:click="saveAndNext"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition cursor-pointer">
                    Lanjut ke Aspek 4 (Uji Coba / Form 12) →
                </button>
            @else
                <a href="{{ route('mkb.uji-coba.index', $konteks) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition">
                    Lanjut ke Aspek 4 (Uji Coba / Form 12) →
                </a>
            @endif
        </div>
    </div>

    @if (empty($cards))
        <div class="bg-surface border border-dashed border-border rounded-xl p-10 text-center">
            <h3 class="text-sm font-bold text-text-strong">Belum Ada Skenario Gangguan pada Formulir 10 (BIA 1.1)</h3>
            <p class="text-xs text-muted mt-1 max-w-md mx-auto">
                Formulir 11 terhubung langsung dengan daftar potensi gangguan pada Formulir 10. Silakan isi minimal 1 skenario gangguan pada Formulir 10 terlebih dahulu.
            </p>
            <div class="mt-4">
                <a href="{{ route('mkb.dampak.index', $konteks) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white transition">
                    ← Buka Formulir 10 (Analisis Dampak Bisnis)
                </a>
            </div>
        </div>
    @else
        <div class="space-y-6">
            @foreach ($cards as $index => $card)
                <div wire:key="strat-card-{{ $card['dampak_id'] }}"
                     class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                    {{-- Header Kartu Strategi (Data dari Formulir 10) --}}
                    <div class="px-6 py-4 border-b border-border bg-surface-soft/60 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-primary text-white">
                                    Prioritas #{{ $card['prioritas_pemulihan'] }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-surface border border-border text-text-strong">
                                    MTPD: {{ $card['mtpd'] ?: '-' }} • RTO: {{ $card['rto'] ?: '-' }} • RPO: {{ $card['rpo'] ?: '-' }}
                                </span>
                                @if (!empty($card['strategi_id']))
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        ✓ Tersimpan
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                        Belum Disimpan
                                    </span>
                                @endif
                            </div>
                            <h2 class="text-sm font-bold text-text-strong">
                                {{ $card['potensi_insiden'] }}
                            </h2>
                        </div>

                        @if ($isEditable)
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button"
                                        wire:click="copyFromSkenario({{ $index }})"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                                    Salin dari Skenario 1, 2, 3 (Form 10)
                                </button>
                                <button type="button"
                                        wire:click="saveStrategi({{ $index }})"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white transition cursor-pointer">
                                    Simpan Kartu Ini
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="p-6 space-y-4">
                        {{-- Referensi Skenario 1, 2, 3 dari Formulir 10 --}}
                        @if ($card['skenario_1'] || $card['skenario_2'] || $card['skenario_3'])
                            <div class="p-3.5 rounded-xl bg-surface-soft/50 border border-border text-[11px] space-y-1.5">
                                <p class="font-bold text-muted uppercase tracking-wider">Referensi Skenario dari Formulir 10 (BIA 1.1):</p>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <span class="font-semibold text-text-strong">Skenario 1 (Respons Awal):</span>
                                        <p class="text-muted mt-0.5">{{ $card['skenario_1'] ?: '-' }}</p>
                                    </div>
                                    <div>
                                        <span class="font-semibold text-text-strong">Skenario 2 (Cadangan):</span>
                                        <p class="text-muted mt-0.5">{{ $card['skenario_2'] ?: '-' }}</p>
                                    </div>
                                    <div>
                                        <span class="font-semibold text-text-strong">Skenario 3 (Normalisasi):</span>
                                        <p class="text-muted mt-0.5">{{ $card['skenario_3'] ?: '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Input Formulir 11 --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-text-strong mb-1">
                                    Jenis Kejadian / Klasifikasi Gangguan <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       wire:model="cards.{{ $index }}.jenis_kejadian"
                                       @disabled(!$isEditable)
                                       placeholder="Contoh: Kegagalan Server Aplikasi Utama"
                                       class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                                @error("cards.$index.jenis_kejadian") <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-text-strong mb-1">
                                    Kategori Pemulihan <span class="text-rose-500">*</span>
                                </label>
                                <select wire:model="cards.{{ $index }}.kategori_pemulihan"
                                        @disabled(!$isEditable)
                                        class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                                    @foreach ($kategoriOpts as $kOpt)
                                        <option value="{{ $kOpt }}">{{ $kOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-5">
                                <label class="block text-xs font-semibold text-text-strong mb-1">
                                    Metode / Strategi Pemulihan Utama <span class="text-rose-500">*</span>
                                </label>
                                <p class="text-[11px] text-muted mb-1.5">Ringkasan cara memulihkan layanan dalam batas waktu RTO.</p>
                                <x-textarea-auto wire:model="cards.{{ $index }}.metode_pemulihan"
                                                 rows="5"
                                                 :disabled="!$isEditable"
                                                 placeholder="Jelaskan pendekatan utama untuk memulihkan gangguan ini..."
                                                 class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                                @error("cards.$index.metode_pemulihan") <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-7">
                                <label class="block text-xs font-semibold text-text-strong mb-1">
                                    Tahapan / Langkah-Langkah Pemulihan Operasional (SOP Darurat) <span class="text-rose-500">*</span>
                                </label>
                                <p class="text-[11px] text-muted mb-1.5">Urutan langkah konkret yang dijalankan tim dari awal gangguan hingga layanan kembali normal.</p>
                                <x-textarea-auto wire:model="cards.{{ $index }}.langkah_pemulihan"
                                                 rows="5"
                                                 :disabled="!$isEditable"
                                                 placeholder="1. Deteksi & pelaporan awal...&#10;2. Respons cepat...&#10;3. Pengalihan ke cadangan...&#10;4. Normalisasi & rekonsiliasi..."
                                                 class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                                @error("cards.$index.langkah_pemulihan") <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
