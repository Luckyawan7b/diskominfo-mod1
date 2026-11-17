<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 3b</span>
                <span>&middot;</span>
                <span>{{ $id_insiden }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $insiden?->exists ? 'Edit & Tangani Insiden Layanan' : 'Tambah Insiden Baru' }}
            </h1>
            <p class="text-sm text-muted mt-1">
                Layanan: <strong>{{ $konteks->layanan?->nama_layanan }}</strong> ({{ $konteks->tahun_penilaian }})
            </p>
        </div>

        <a href="{{ route('mrp.insiden.index', $konteks) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-border bg-surface-soft hover:bg-border text-sm text-text transition-colors shrink-0">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- BAGIAN 1: Kueri Asal Terkait (Pengaitan ke Form 3a) --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-2 mb-1">
                1. Kueri Asal yang Dinaungi Insiden Ini (Dari Formulir 3a)
            </h2>
            <p class="text-xs text-muted mb-4">
                Pilih satu atau beberapa Kueri (keluhan/pelaporan) yang memicu atau berkaitan dengan gangguan insiden ini. Kolom <em>Kanal Masuk</em> dan <em>ID Pelapor</em> pada kertas kerja Form 3b otomatis ditarik dari kueri yang dipilih.
            </p>

            @if($daftarKueri->isEmpty())
                <div class="rounded-lg border border-border bg-surface-soft p-4 text-xs text-muted">
                    Belum ada Kueri di Formulir 3a pada konteks tahun ini.
                </div>
            @else
                <div class="max-h-60 overflow-y-auto rounded-xl border border-border divide-y divide-border">
                    @foreach($daftarKueri as $q)
                        <label class="flex items-start gap-3 p-3 hover:bg-surface-soft transition-colors cursor-pointer">
                            <input type="checkbox" wire:model="selectedKueriIds" value="{{ $q->id }}" {{ !$isEditable ? 'disabled' : '' }}
                                   class="mt-1 w-4 h-4 rounded border-border text-primary focus:ring-accent">
                            <div class="flex-1 min-w-0 text-xs">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-bold text-text-strong">{{ $q->id_kueri }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-surface-soft border border-border text-muted">{{ $q->jenis }}</span>
                                    <span class="text-muted">{{ $q->kanal_masuk }} &middot; {{ $q->identitas_pelapor }}</span>
                                    @if($q->insiden && (! $insiden || $q->mrp_insiden_id !== $insiden->id))
                                        <span class="text-amber-500 font-semibold">(Saat ini terkait ke {{ $q->insiden->id_insiden }})</span>
                                    @endif
                                </div>
                                <p class="text-text font-medium mt-0.5">{{ $q->judul }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- BAGIAN 2: Detail & Penanganan Insiden --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                2. Rincian Gangguan, Diagnosa Awal, & Tindakan Penanganan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted uppercase mb-1.5">ID Insiden (Otomatis)</label>
                    <input type="text" value="{{ $id_insiden }}" disabled
                           class="w-full rounded-lg border border-border bg-surface-soft px-3.5 py-2 text-sm font-mono font-bold text-text-strong cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Waktu Terdeteksi <span class="text-danger">*</span></label>
                    <input type="datetime-local" wire:model.live="waktu_terdeteksi" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('waktu_terdeteksi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Prioritas Insiden (Tabel 3e) <span class="text-danger">*</span></label>
                    <select wire:model="prioritas" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($prioritasOptions as $pOpt)
                            <option value="{{ $pOpt }}">{{ $pOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Status Insiden (Tabel 3f) <span class="text-danger">*</span></label>
                    <select wire:model="status" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($statusOptions as $sOpt)
                            <option value="{{ $sOpt }}">{{ $sOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 lg:col-span-4">
                    <label class="block text-xs font-semibold text-text mb-1.5">Deskripsi Insiden <span class="text-danger">*</span></label>
                    <textarea wire:model="deskripsi_insiden" rows="2" placeholder="Jelaskan gangguan layanan yang terjadi..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                    @error('deskripsi_insiden') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Diagnosa Awal</label>
                    <textarea wire:model="diagnosa_awal" rows="2" placeholder="Contoh: Lonjakan beban server melebihi kapasitas pada jam masuk..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Tindakan Pemulihan / Mitigasi</label>
                    <textarea wire:model="tindakan" rows="2" placeholder="Contoh: Restart layanan, penambahan kapasitas server sementara..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Eskalasi</label>
                    <input type="text" wire:model="eskalasi" placeholder="Contoh: Eskalasi ke Tim Infrastruktur / Manajemen Masalah" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Target Waktu Selesai</label>
                    <input type="datetime-local" wire:model="target_waktu_selesai" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Waktu Selesai Aktual</label>
                    <input type="datetime-local" wire:model.live="waktu_selesai" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-text">Realisasi Waktu Penyelesaian</label>
                        @if($isEditable)
                            <button type="button" wire:click="hitungRealisasiOtomatis" class="text-[11px] text-accent hover:underline cursor-pointer">
                                Hitung Otomatis
                            </button>
                        @endif
                    </div>
                    <input type="text" wire:model="realisasi_penyelesaian" placeholder="Otomatis: X Jam Y Menit" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>
            </div>
        </div>

        {{-- BAGIAN 3: Insiden Berulang & Pengaitan ke Manajemen Masalah (Form 3c) --}}
        <div class="rounded-xl border border-purple-500/30 bg-surface p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-border mb-4">
                <div>
                    <h2 class="text-base font-bold text-text-strong">
                        3. Evaluasi Insiden Berulang & Eskalasi ke Manajemen Masalah (Form 3c)
                    </h2>
                    <p class="text-xs text-muted mt-0.5">
                        Kaitkan insiden ini ke Manajemen Masalah (`PRB-...`) untuk analisis akar penyebab (Root Cause Analysis) dan solusi permanen.
                    </p>
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer shrink-0">
                    <input type="checkbox" wire:model="apakah_berulang" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-4 h-4 rounded border-border text-primary focus:ring-accent">
                    <span class="text-sm font-semibold text-text-strong">Apakah Berulang? (Iya)</span>
                </label>
            </div>

            <div class="rounded-xl border border-border bg-surface-soft p-4 space-y-4">
                <div class="flex flex-wrap gap-6 text-sm">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model.live="mode_masalah" value="none" {{ !$isEditable ? 'disabled' : '' }}
                               class="text-primary focus:ring-accent">
                        <span class="text-text font-medium">Tidak Dikaitkan ke Masalah</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model.live="mode_masalah" value="existing" {{ !$isEditable ? 'disabled' : '' }}
                               class="text-primary focus:ring-accent">
                        <span class="text-text font-medium">Kaitkan ke Masalah (`PRB-...`) yang Sudah Ada</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model.live="mode_masalah" value="create_new" {{ !$isEditable ? 'disabled' : '' }}
                               class="text-primary focus:ring-accent">
                        <span class="text-text font-medium">Buat Masalah Baru (`PRB-...`) Sekaligus dari Insiden Ini</span>
                    </label>
                </div>

                @if($mode_masalah === 'existing')
                    <div>
                        <label class="block text-xs font-semibold text-text mb-1.5">Pilih Masalah Tujuan (Form 3c)</label>
                        <select wire:model="mrp_masalah_id" {{ !$isEditable ? 'disabled' : '' }}
                                class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                            <option value="">-- Pilih Dokumen Masalah --</option>
                            @foreach($daftarMasalah as $prb)
                                <option value="{{ $prb->id }}">
                                    {{ $prb->id_masalah }} ({{ $prb->status }}) — {{ \Illuminate\Support\Str::limit($prb->diagnosa_akar_masalah, 80) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif($mode_masalah === 'create_new')
                    <p class="text-xs text-muted">
                        Saat disimpan, sistem akan otomatis membuat dokumen <strong>Masalah Baru (Form 3c)</strong> dengan diagnosa awal dari insiden ini.
                    </p>
                @endif
            </div>
        </div>

        @if($isEditable)
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('mrp.insiden.index', $konteks) }}"
                   class="px-5 py-2.5 rounded-lg border border-border text-sm text-muted hover:bg-surface-soft transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all cursor-pointer">
                    Simpan Insiden
                </button>
            </div>
        @endif
    </form>
</div>
