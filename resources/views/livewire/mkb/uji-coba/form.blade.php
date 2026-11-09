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
                <a href="{{ route('mkb.uji-coba.index', $konteks) }}" class="hover:text-accent transition font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Daftar Uji Coba & Evaluasi
                </a>
                <span>/</span>
                <span class="text-text font-semibold">{{ $ujiCoba?->exists ? $kode_referensi : 'Buat Skenario Uji Coba' }}</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                Formulir 12 & 13 — Pelaksanaan Uji Coba & Evaluasi Pembelajaran
            </h1>
            <p class="text-xs text-muted mt-1">
                Pilih strategi dari <strong>Formulir 11</strong> untuk menyalin otomatis rincian skenario, lalu catat hasil aktual pengujian (Form 12) dan rekomendasi perbaikannya (Form 13).
            </p>
        </div>

        <a href="{{ route('mkb.uji-coba.index', $konteks) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition shrink-0">
            ← Kembali ke Daftar Uji Coba
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- ================================================================= --}}
        {{-- BAGIAN A: FORMULIR 12 — IDENTITAS SKENARIO UJI COBA               --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                            Formulir 12 • Bagian A
                        </span>
                        <h2 class="text-sm font-bold text-text-strong">Identitas & Rencana Skenario Uji Coba</h2>
                    </div>
                </div>
            </div>

            <div class="p-6 space-y-4">
                {{-- Dropdown pilih dari Strategi Pemulihan (Formulir 11) --}}
                <div class="p-4 rounded-xl bg-blue-50/60 dark:bg-blue-950/25 border border-blue-200/80 dark:border-blue-800/50">
                    <label class="block text-xs font-bold text-text-strong mb-1">
                        Hubungkan dengan Strategi Pemulihan (Formulir 11) — Mengisi Otomatis Data di Bawah
                    </label>
                    <select wire:model.live="mkb_strategi_pemulihan_id"
                            @disabled(!$isEditable)
                            class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                        <option value="">— Pilih Strategi Pemulihan dari Formulir 11 (Opsional) —</option>
                        @foreach ($strategis as $strat)
                            <option value="{{ $strat->id }}">
                                [{{ $strat->kategori_pemulihan ?: 'BCP' }}] {{ $strat->jenis_kejadian }} (RTO: {{ $strat->analisisDampak?->rto ?: '-' }})
                            </option>
                        @endforeach
                    </select>

                    @if ($selectedStrategi && $selectedStrategi->langkah_pemulihan)
                        <div class="mt-3 p-3 rounded-lg bg-surface border border-border text-[11px]">
                            <span class="font-bold text-muted uppercase">Referensi Langkah Pemulihan dari Formulir 11:</span>
                            <p class="text-text whitespace-pre-line mt-1">{{ $selectedStrategi->langkah_pemulihan }}</p>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Kode Referensi Uji Coba <span class="text-rose-500">*</span></label>
                        <input type="text"
                               wire:model="kode_referensi"
                               @disabled(!$isEditable)
                               placeholder="Contoh: UCB-BCP-01"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs font-bold text-text-strong">
                        @error('kode_referensi') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-text-strong mb-1">Judul Skenario Uji Coba <span class="text-rose-500">*</span></label>
                        <input type="text"
                               wire:model="judul_skenario"
                               @disabled(!$isEditable)
                               placeholder="Contoh: Skenario Uji Coba Pemulihan Server Aplikasi"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                        @error('judul_skenario') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Tanggal Pelaksanaan Uji Coba</label>
                        <input type="date"
                               wire:model="tanggal_uji"
                               @disabled(!$isEditable)
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Jenis Kejadian yang Diuji</label>
                        <input type="text"
                               wire:model="jenis_kejadian"
                               @disabled(!$isEditable)
                               placeholder="Contoh: Kegagalan Server Aplikasi Utama"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Metode / Jenis Uji Coba</label>
                        <input type="text"
                               wire:model="jenis_uji"
                               @disabled(!$isEditable)
                               placeholder="Contoh: Tabletop Exercise & Simulasi Teknis"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Target RTO Acuan</label>
                        <input type="text"
                               wire:model="target_rto"
                               @disabled(!$isEditable)
                               placeholder="Contoh: 4 jam"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Insiden / Gangguan yang Disimulasikan <span class="text-rose-500">*</span></label>
                        <x-textarea-auto wire:model="daftar_insiden"
                                         rows="3"
                                         :disabled="!$isEditable"
                                         placeholder="Deskripsi singkat gangguan yang disimulasikan..."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                        @error('daftar_insiden') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Tujuan Pengujian</label>
                        <x-textarea-auto wire:model="tujuan_uji"
                                         rows="3"
                                         :disabled="!$isEditable"
                                         placeholder="Menguji kesiapan tim dan prosedur darurat..."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Kriteria Keberhasilan Uji Coba</label>
                        <x-textarea-auto wire:model="kriteria_keberhasilan"
                                         rows="3"
                                         :disabled="!$isEditable"
                                         placeholder="Uji coba dinyatakan berhasil apabila..."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- BAGIAN B: FORMULIR 12 — TAHAPAN PELAKSANAAN & HASIL AKTUAL        --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                            Formulir 12 • Bagian B
                        </span>
                        <h2 class="text-sm font-bold text-text-strong">Rincian Langkah Uji Coba (Target vs Realisasi Aktual)</h2>
                    </div>
                    <p class="text-xs text-muted mt-0.5">
                        Catat tahapan simulasi dari deteksi awal hingga pemulihan selesai, lengkap dengan waktu aktual yang dicapai saat uji coba.
                    </p>
                </div>

                @if ($isEditable)
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                wire:click="loadStandardLangkah"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                            Muat 5 Tahapan Uji Coba Standar
                        </button>
                        <button type="button"
                                wire:click="addLangkahRow"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                            + Tambah Langkah
                        </button>
                    </div>
                @endif
            </div>

            <div class="p-6 space-y-4">
                @if (empty($langkahRows))
                    <div class="text-center py-8 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                        <p class="text-xs font-semibold text-text-strong">Belum ada langkah tahapan uji coba</p>
                        <p class="text-xs text-muted mt-1">Klik <strong>"Muat 5 Tahapan Uji Coba Standar"</strong> di kanan atas untuk mengisi langkah standar otomatis.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($langkahRows as $idx => $step)
                            <div wire:key="langkah-{{ $idx }}" class="p-4 rounded-xl border border-border bg-surface-soft/30 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-text-strong">Langkah Uji Coba #{{ $idx + 1 }}</span>
                                    @if ($isEditable)
                                        <button type="button"
                                                wire:click="removeLangkahRow({{ $idx }})"
                                                class="text-xs text-rose-600 hover:text-rose-700 font-medium cursor-pointer">
                                            Hapus Langkah
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Nama Aktivitas / Tahap <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               wire:model="langkahRows.{{ $idx }}.aktivitas"
                                               @disabled(!$isEditable)
                                               placeholder="Contoh: Deteksi & Pelaporan Awal"
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        @error("langkahRows.$idx.aktivitas") <p class="text-[10px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Tujuan Langkah <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               wire:model="langkahRows.{{ $idx }}.tujuan_langkah"
                                               @disabled(!$isEditable)
                                               placeholder="Tujuan tahap ini..."
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        @error("langkahRows.$idx.tujuan_langkah") <p class="text-[10px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">PIC / Pelaksana</label>
                                        <input type="text"
                                               wire:model="langkahRows.{{ $idx }}.pic"
                                               @disabled(!$isEditable)
                                               placeholder="Contoh: Tim Pemulihan TIK"
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Target Waktu</label>
                                            <input type="text"
                                                   wire:model="langkahRows.{{ $idx }}.waktu_target"
                                                   @disabled(!$isEditable)
                                                   placeholder="0-15 menit"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Waktu Aktual</label>
                                            <input type="text"
                                                   wire:model="langkahRows.{{ $idx }}.waktu_aktual"
                                                   @disabled(!$isEditable)
                                                   placeholder="10 menit"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Rincian Aksi yang Dilakukan <span class="text-rose-500">*</span></label>
                                        <x-textarea-auto wire:model="langkahRows.{{ $idx }}.aksi_detail"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Uraian tindakan..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Output yang Diharapkan <span class="text-rose-500">*</span></label>
                                        <x-textarea-auto wire:model="langkahRows.{{ $idx }}.output_diharapkan"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Hasil yang ditargetkan..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Kondisi / Hasil Aktual Saat Uji Coba</label>
                                        <x-textarea-auto wire:model="langkahRows.{{ $idx }}.kondisi_aktual"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Catatan hasil nyata saat simulasi..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- BAGIAN C: FORMULIR 13 — EVALUASI & PEMBELAJARAN PASCA-UJI COBA    --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                            Formulir 13
                        </span>
                        <h2 class="text-sm font-bold text-text-strong">Evaluasi, Pembelajaran (Lessons Learned) & Tindak Lanjut Perbaikan</h2>
                    </div>
                    <p class="text-xs text-muted mt-0.5">
                        Kode referensi uji coba (<strong>{{ $kode_referensi ?: '-' }}</strong>) otomatis ditautkan ke Formulir 13 di bawah ini.
                    </p>
                </div>

                @if ($isEditable)
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                wire:click="loadSampleEvaluasi"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                            Muat Contoh Evaluasi Standar
                        </button>
                        <button type="button"
                                wire:click="addEvaluasiRow"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                            + Tambah Evaluasi
                        </button>
                    </div>
                @endif
            </div>

            <div class="p-6 space-y-4">
                @if (empty($evaluasiRows))
                    <div class="text-center py-8 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                        <p class="text-xs font-semibold text-text-strong">Belum ada catatan evaluasi & pembelajaran (Formulir 13)</p>
                        <p class="text-xs text-muted mt-1">Klik <strong>"Muat Contoh Evaluasi Standar"</strong> untuk mengisi kerangka evaluasi dan rencana tindak lanjut.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($evaluasiRows as $idx => $eval)
                            <div wire:key="eval-{{ $idx }}" class="p-4 rounded-xl border border-border bg-surface-soft/30 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-text-strong">
                                        Evaluasi #{{ $idx + 1 }} • Kode Referensi: <span class="text-accent">{{ $kode_referensi }}</span>
                                    </span>
                                    @if ($isEditable)
                                        <button type="button"
                                                wire:click="removeEvaluasiRow({{ $idx }})"
                                                class="text-xs text-rose-600 hover:text-rose-700 font-medium cursor-pointer">
                                            Hapus Evaluasi
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Ringkasan Hasil Uji Coba <span class="text-rose-500">*</span></label>
                                        <x-textarea-auto wire:model="evaluasiRows.{{ $idx }}.hasil_uji_ringkasan"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Apakah target RTO & MBCO tercapai?"
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                        @error("evaluasiRows.$idx.hasil_uji_ringkasan") <p class="text-[10px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Pembelajaran yang Diperoleh (Lessons Learned) <span class="text-rose-500">*</span></label>
                                        <x-textarea-auto wire:model="evaluasiRows.{{ $idx }}.pembelajaran"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Hal penting yang dipelajari tim dari simulasi ini..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                        @error("evaluasiRows.$idx.pembelajaran") <p class="text-[10px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Kendala / Hambatan yang Ditemukan</label>
                                        <x-textarea-auto wire:model="evaluasiRows.{{ $idx }}.kendala_hambatan"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Kendala teknis maupun koordinasi selama simulasi..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Rekomendasi Tindak Lanjut Perbaikan <span class="text-rose-500">*</span></label>
                                        <x-textarea-auto wire:model="evaluasiRows.{{ $idx }}.rekomendasi_perbaikan"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Langkah perbaikan ke depan..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong" />
                                        @error("evaluasiRows.$idx.rekomendasi_perbaikan") <p class="text-[10px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Jenis Perbaikan <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               wire:model="evaluasiRows.{{ $idx }}.jenis_perbaikan"
                                               @disabled(!$isEditable)
                                               placeholder="Contoh: SOP / Infrastruktur / Pelatihan"
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Penanggung Jawab <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               wire:model="evaluasiRows.{{ $idx }}.penanggung_jawab"
                                               @disabled(!$isEditable)
                                               placeholder="Contoh: Koordinator Layanan"
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Target Waktu Selesai <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               wire:model="evaluasiRows.{{ $idx }}.target_waktu"
                                               @disabled(!$isEditable)
                                               placeholder="Contoh: Triwulan III 2026"
                                               class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">Status Tindak Lanjut <span class="text-rose-500">*</span></label>
                                        <select wire:model="evaluasiRows.{{ $idx }}.status_tindak_lanjut"
                                                @disabled(!$isEditable)
                                                class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                            @foreach ($statusOpts as $sOpt)
                                                <option value="{{ $sOpt }}">{{ $sOpt }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($isEditable)
            <div class="flex items-center justify-end gap-3">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simpan Formulir 12 & 13 (Uji Coba & Evaluasi)
                </button>
            </div>
        @endif
    </form>
</div>
