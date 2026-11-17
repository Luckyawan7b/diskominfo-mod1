<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 3c</span>
                <span>&middot;</span>
                <span>{{ $id_masalah }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $masalah?->exists ? 'Edit & Analisis Masalah (Root Cause)' : 'Tambah Masalah Baru' }}
            </h1>
            <p class="text-sm text-muted mt-1">
                Layanan: <strong>{{ $konteks->layanan?->nama_layanan }}</strong> ({{ $konteks->tahun_penilaian }})
            </p>
        </div>

        <a href="{{ route('mrp.masalah.index', $konteks) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-border bg-surface-soft hover:bg-border text-sm text-text transition-colors shrink-0">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- BAGIAN 1: Insiden Terkait (Pengaitan ke Form 3b) --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-2 mb-1">
                1. Insiden Terkait yang Dinaungi Masalah Ini (Dari Formulir 3b)
            </h2>
            <p class="text-xs text-muted mb-4">
                Pilih satu atau beberapa Insiden berulang (`INC-...`) yang disebabkan oleh akar masalah yang sama.
            </p>

            @if($daftarInsiden->isEmpty())
                <div class="rounded-lg border border-border bg-surface-soft p-4 text-xs text-muted">
                    Belum ada Insiden di Formulir 3b pada konteks tahun ini.
                </div>
            @else
                <div class="max-h-60 overflow-y-auto rounded-xl border border-border divide-y divide-border">
                    @foreach($daftarInsiden as $inc)
                        <label class="flex items-start gap-3 p-3 hover:bg-surface-soft transition-colors cursor-pointer">
                            <input type="checkbox" wire:model="selectedInsidenIds" value="{{ $inc->id }}" {{ !$isEditable ? 'disabled' : '' }}
                                   class="mt-1 w-4 h-4 rounded border-border text-primary focus:ring-accent">
                            <div class="flex-1 min-w-0 text-xs">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-bold text-text-strong">{{ $inc->id_insiden }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-surface-soft border border-border text-muted">{{ $inc->prioritas }} &middot; {{ $inc->status }}</span>
                                    <span class="text-muted">{{ $inc->waktu_terdeteksi?->format('d/m/Y H:i') }}</span>
                                    @if($inc->masalah && (! $masalah || $inc->mrp_masalah_id !== $masalah->id))
                                        <span class="text-amber-500 font-semibold">(Saat ini terkait ke {{ $inc->masalah->id_masalah }})</span>
                                    @endif
                                </div>
                                <p class="text-text font-medium mt-0.5">{{ $inc->deskripsi_insiden }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- BAGIAN 2: Diagnosa Akar Masalah & Solusi --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                2. Diagnosa Akar Masalah & Rencana Solusi
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted uppercase mb-1.5">ID Masalah (Otomatis)</label>
                    <input type="text" value="{{ $id_masalah }}" disabled
                           class="w-full rounded-lg border border-border bg-surface-soft px-3.5 py-2 text-sm font-mono font-bold text-text-strong cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Prioritas Masalah <span class="text-danger">*</span></label>
                    <select wire:model="prioritas" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($prioritasOptions as $pOpt)
                            <option value="{{ $pOpt }}">{{ $pOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Status Masalah <span class="text-danger">*</span></label>
                    <select wire:model="status" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($statusOptions as $sOpt)
                            <option value="{{ $sOpt }}">{{ $sOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Target Waktu Selesai</label>
                    <input type="date" wire:model="target_waktu_selesai" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Diagnosa Akar Masalah <span class="text-danger">*</span></label>
                    <textarea wire:model="diagnosa_akar_masalah" rows="3" placeholder="Contoh: Kapasitas server presensi tidak mampu menampung lonjakan akses serentak..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                    @error('diagnosa_akar_masalah') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Deskripsi Akar Masalah <span class="text-danger">*</span></label>
                    <textarea wire:model="deskripsi_akar_masalah" rows="3" placeholder="Contoh: Arsitektur aplikasi belum menerapkan auto-scaling dan load balancing..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                    @error('deskripsi_akar_masalah') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Solusi Sementara (Workaround)</label>
                    <textarea wire:model="solusi_sementara" rows="3" placeholder="Contoh: Penambahan kapasitas server manual dan perpanjangan jendela presensi..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Solusi Permanen</label>
                    <textarea wire:model="solusi_permanen" rows="3" placeholder="Contoh: Implementasi auto-scaling, load balancer, optimasi basis data..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>
            </div>
        </div>

        {{-- BAGIAN 3: Kebutuhan Perubahan --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-border mb-4">
                <div>
                    <h2 class="text-base font-bold text-text-strong">
                        3. Identifikasi Kebutuhan Perubahan (Manajemen Perubahan)
                    </h2>
                    <p class="text-xs text-muted mt-0.5">
                        Tandai apabila penyelesaian akar masalah ini memerlukan perubahan konfigurasi infrastruktur, arsitektur, atau aplikasi.
                    </p>
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer shrink-0">
                    <input type="checkbox" wire:model.live="apakah_memerlukan_perubahan" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-4 h-4 rounded border-border text-primary focus:ring-accent">
                    <span class="text-sm font-semibold text-text-strong">Apakah Memerlukan Perubahan? (Iya)</span>
                </label>
            </div>

            @if($apakah_memerlukan_perubahan)
                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Deskripsi Singkat Perubahan</label>
                    <textarea wire:model="deskripsi_perubahan" rows="2" placeholder="Contoh: Perubahan konfigurasi infrastruktur server presensi (auto-scaling dan load balancing)." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>
            @endif
        </div>

        @if($isEditable)
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('mrp.masalah.index', $konteks) }}"
                   class="px-5 py-2.5 rounded-lg border border-border text-sm text-muted hover:bg-surface-soft transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all cursor-pointer">
                    Simpan Masalah
                </button>
            </div>
        @endif
    </form>
</div>
