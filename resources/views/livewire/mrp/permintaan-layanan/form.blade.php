<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 2</span>
                <span>&middot;</span>
                <span>{{ $id_request }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $permintaan?->exists ? 'Edit & Tanggapi Permintaan Layanan' : 'Tambah Permintaan Layanan Baru' }}
            </h1>
            <p class="text-sm text-muted mt-1">
                Layanan: <strong>{{ $konteks->layanan?->nama_layanan }}</strong> ({{ $konteks->tahun_penilaian }})
            </p>
        </div>

        <a href="{{ route('mrp.permintaan.index', $konteks) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-border bg-surface-soft hover:bg-border text-sm text-text transition-colors shrink-0">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- BAGIAN 1: Permintaan Layanan (Pengajuan) --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                1. Data Permintaan Layanan (Pengajuan Pengguna)
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted uppercase mb-1.5">ID Request (Otomatis)</label>
                    <input type="text" value="{{ $id_request }}" disabled
                           class="w-full rounded-lg border border-border bg-surface-soft px-3.5 py-2 text-sm font-mono font-bold text-text-strong cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-muted uppercase mb-1.5">Nama Layanan</label>
                    <input type="text" value="{{ $konteks->layanan?->nama_layanan }}" disabled
                           class="w-full rounded-lg border border-border bg-surface-soft px-3.5 py-2 text-sm text-muted cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Waktu Masuk <span class="text-danger">*</span></label>
                    <input type="datetime-local" wire:model="waktu_masuk" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('waktu_masuk') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Cakupan Layanan Terkait <span class="text-danger">*</span></label>
                    <input type="text" wire:model="cakupan_layanan" placeholder="Contoh: Pengajuan Kartu Keluarga (KK), Pengajuan Cuti..." {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('cakupan_layanan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Kanal Masuk <span class="text-danger">*</span></label>
                    <input type="text" wire:model="kanal_masuk" list="mrp-kanal-list" placeholder="Website / Aplikasi Mobile / Loket MPP..." {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    <datalist id="mrp-kanal-list">
                        @foreach($kanalOptions as $kOpt)
                            <option value="{{ $kOpt }}">
                        @endforeach
                    </datalist>
                    @error('kanal_masuk') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">ID Pengguna (NIK / NIP) <span class="text-danger">*</span></label>
                    <input type="text" wire:model="id_pengguna" placeholder="Contoh: 3517xxxxxxxx0001 atau NIP-19850712" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('id_pengguna') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Email Pelapor</label>
                    <input type="email" wire:model="email" placeholder="nama@email.com" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">No. HP / WhatsApp</label>
                    <input type="text" wire:model="no_hp" placeholder="0812-xxxx-xxxx" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('no_hp') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-text mb-1.5">URL Persyaratan / Bukti Dukung</label>
                    <input type="text" wire:model="url_persyaratan" placeholder="https://drive.contoh/berkas-001" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('url_persyaratan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- BAGIAN 2: Tanggapan Permintaan --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                2. Tanggapan Permintaan Layanan (Diisi Operator / Admin)
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Status Permintaan (Tabel 2b) <span class="text-danger">*</span></label>
                    <select wire:model="status" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($statusOptions as $sOpt)
                            <option value="{{ $sOpt }}">{{ $sOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Tingkat Urgensi (Tabel 2a)</label>
                    <select wire:model="urgensi" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        <option value="">-- Pilih Urgensi --</option>
                        @foreach($urgensiOptions as $uOpt)
                            <option value="{{ $uOpt }}">{{ $uOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-text">PIC Penanganan</label>
                        @if($isEditable)
                            <button type="button" wire:click="isiPicSaya" class="text-[11px] text-accent hover:underline cursor-pointer">
                                Isi Nama Saya
                            </button>
                        @endif
                    </div>
                    <input type="text" wire:model="pic" placeholder="Contoh: Andi (Operator Disdukcapil)" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-text">Waktu Update Tanggapan</label>
                        @if($isEditable)
                            <button type="button" wire:click="isiWaktuUpdateSekarang" class="text-[11px] text-accent hover:underline cursor-pointer">
                                Sekarang
                            </button>
                        @endif
                    </div>
                    <input type="datetime-local" wire:model="waktu_update" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Tindakan yang Dilakukan</label>
                    <textarea wire:model="tindakan" rows="3" placeholder="Contoh: Verifikasi berkas dan penerbitan KK baru..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Catatan</label>
                    <textarea wire:model="catatan" rows="3" placeholder="Contoh: Berkas lengkap, KK terbit dan dikirim digital..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>
            </div>
        </div>

        {{-- BAGIAN 3: Evaluasi SLA --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                3. Evaluasi Ketercapaian SLA (Waktu Respon & Waktu Penyelesaian)
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Sub-kartu Waktu Respon --}}
                <div class="rounded-xl border border-border bg-surface-soft p-4 space-y-3">
                    <h3 class="text-xs font-bold text-text-strong uppercase tracking-wider">Evaluasi Waktu Respon</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-text mb-1">Target SLA Respon</label>
                            <input type="text" wire:model="sla_respon" placeholder="Contoh: ≤ 1 jam" {{ !$isEditable ? 'disabled' : '' }}
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-text mb-1">Realisasi Respon</label>
                            <input type="text" wire:model="realisasi_respon" placeholder="Contoh: 45 menit" {{ !$isEditable ? 'disabled' : '' }}
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-text mb-1">Pencapaian</label>
                            <select wire:model="pencapaian_respon" {{ !$isEditable ? 'disabled' : '' }}
                                    class="w-full rounded-lg border border-border bg-field px-3 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                                <option value="">-- Pilih --</option>
                                @foreach($pencapaianOptions as $pOpt)
                                    <option value="{{ $pOpt }}">{{ $pOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Sub-kartu Waktu Penyelesaian --}}
                <div class="rounded-xl border border-border bg-surface-soft p-4 space-y-3">
                    <h3 class="text-xs font-bold text-text-strong uppercase tracking-wider">Evaluasi Waktu Penyelesaian</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-text mb-1">Target SLA Penyelesaian</label>
                            <input type="text" wire:model="sla_penyelesaian" placeholder="Contoh: ≤ 3 hari kerja" {{ !$isEditable ? 'disabled' : '' }}
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-text mb-1">Realisasi Penyelesaian</label>
                            <input type="text" wire:model="realisasi_penyelesaian" placeholder="Contoh: 2 hari kerja" {{ !$isEditable ? 'disabled' : '' }}
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-text mb-1">Pencapaian</label>
                            <select wire:model="pencapaian_penyelesaian" {{ !$isEditable ? 'disabled' : '' }}
                                    class="w-full rounded-lg border border-border bg-field px-3 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                                <option value="">-- Pilih --</option>
                                @foreach($pencapaianOptions as $pOpt)
                                    <option value="{{ $pOpt }}">{{ $pOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($isEditable)
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('mrp.permintaan.index', $konteks) }}"
                   class="px-5 py-2.5 rounded-lg border border-border text-sm text-muted hover:bg-surface-soft transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all cursor-pointer">
                    Simpan Permintaan Layanan
                </button>
            </div>
        @endif
    </form>
</div>
