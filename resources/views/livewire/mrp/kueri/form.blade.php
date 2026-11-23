<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 3a</span>
                <span>&middot;</span>
                <span>{{ $id_kueri }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $kueri?->exists ? 'Edit & Tanggapi Kueri Pengguna' : 'Tambah Kueri Baru' }}
            </h1>
            <p class="text-sm text-muted mt-1">
                Layanan: <strong>{{ $konteks->layanan?->nama_layanan }}</strong> ({{ $konteks->tahun_penilaian }})
            </p>
        </div>

        <a href="{{ route('mrp.kueri.index', $konteks) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-border bg-surface-soft hover:bg-border text-sm text-text transition-colors shrink-0">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- BAGIAN 1: Kueri (Pertanyaan, Pelaporan, Masukan, Keluhan) --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                1. Data Kueri (Pertanyaan, Pelaporan, Masukan, dan Keluhan)
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted uppercase mb-1.5">ID Kueri (Otomatis)</label>
                    <input type="text" value="{{ $id_kueri }}" disabled
                           class="w-full rounded-lg border border-border bg-surface-soft px-3.5 py-2 text-sm font-mono font-bold text-text-strong cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Jenis Kueri (Tabel 3a) <span class="text-danger">*</span></label>
                    <select wire:model="jenis" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($jenisOptions as $jOpt)
                            <option value="{{ $jOpt }}">{{ $jOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Waktu Masuk <span class="text-danger">*</span></label>
                    <input type="datetime-local" wire:model.live="waktu_masuk" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('waktu_masuk') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-text mb-1.5">Judul Kueri <span class="text-danger">*</span></label>
                    <input type="text" wire:model="judul" placeholder="Contoh: Tidak bisa presensi masuk pagi ini..." {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('judul') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Cakupan Layanan Terkait <span class="text-danger">*</span></label>
                    <input type="text" wire:model="cakupan_layanan" placeholder="Contoh: Presensi Masuk dan Pulang, Pengajuan KTP-el..." {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('cakupan_layanan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">ID Pengguna (NIK / NIP) <span class="text-danger">*</span></label>
                    <input type="text" wire:model="id_pengguna" placeholder="3517xxxxxxxx0045 atau NIP-19850712" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                    @error('id_pengguna') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Email Pelapor</label>
                    <input type="email" wire:model="email" placeholder="nama@email.com" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">No. HP / WhatsApp</label>
                    <input type="text" wire:model="no_hp" placeholder="0812-xxxx-xxxx" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-text mb-1.5">Deskripsi Lengkap Kueri <span class="text-danger">*</span></label>
                    <textarea wire:model="deskripsi" rows="3" placeholder="Jelaskan rincian pertanyaan, keluhan, pelaporan, atau masukan..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                    @error('deskripsi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Kanal Masuk <span class="text-danger">*</span></label>
                    <select wire:model.live="kanal_masuk" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($kanalOptions as $kOpt)
                            <option value="{{ $kOpt }}">{{ $kOpt }}</option>
                        @endforeach
                    </select>
                    @error('kanal_masuk') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror

                    @if($kanal_masuk === 'Lain-lain')
                        <div class="mt-2.5">
                            <label class="block text-xs font-semibold text-text mb-1">
                                Deskripsi Nama Kanal yang Masuk <span class="text-danger">*</span>
                            </label>
                            <input type="text" wire:model="kanal_masuk_lainnya"
                                   placeholder="Tuliskan nama kanal yang masuk (contoh: Aplikasi Mobile, Loket MPP...)"
                                   {{ !$isEditable ? 'disabled' : '' }}
                                   class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                            @error('kanal_masuk_lainnya') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Keterangan Bukti Tambahan</label>
                    <input type="text" wire:model="bukti_tambahan" placeholder="Contoh: Tangkapan layar error 503 / Tidak ada" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">URL Bukti</label>
                    <input type="text" wire:model="url_bukti" placeholder="https://drive.contoh/err-presensi" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>
            </div>
        </div>

        {{-- BAGIAN 2: Tanggapan Kueri --}}
        <div class="rounded-xl border border-border bg-surface p-6">
            <h2 class="text-base font-bold text-text-strong border-b border-border pb-3 mb-4">
                2. Tanggapan & Penyelesaian Kueri (Diisi Operator / Admin)
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Tingkat Urgensi (Tabel 3b)</label>
                    <select wire:model="urgensi" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        <option value="">-- Pilih Urgensi --</option>
                        @foreach($urgensiOptions as $uOpt)
                            <option value="{{ $uOpt }}">{{ $uOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Status Kueri (Tabel 3c) <span class="text-danger">*</span></label>
                    <select wire:model="status" {{ !$isEditable ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                        @foreach($statusOptions as $sOpt)
                            <option value="{{ $sOpt }}">{{ $sOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-text">PIC Tanggapan</label>
                        @if($isEditable)
                            <button type="button" wire:click="isiPicSaya" class="text-[11px] text-accent hover:underline cursor-pointer">
                                Isi Nama Saya
                            </button>
                        @endif
                    </div>
                    <input type="text" wire:model="pic" placeholder="Contoh: Service Desk Disdukcapil / Tim IT BKD" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-text mb-1.5">Respon / Jawaban / Tindak Lanjut</label>
                    <textarea wire:model="respon" rows="3" placeholder="Jelaskan respon yang diberikan kepada pengguna atau tindak lanjut teknis..." {{ !$isEditable ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Waktu Update Respon</label>
                    <input type="datetime-local" wire:model="waktu_update" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text mb-1.5">Waktu Selesai</label>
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

        {{-- BAGIAN 3: Identifikasi Insiden (Integrasi ke Form 3b) --}}
        <div class="rounded-xl border border-amber-500/30 bg-surface p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-border mb-4">
                <div>
                    <h2 class="text-base font-bold text-text-strong">
                        3. Proses Identifikasi Insiden dari Kueri (Tabel 3d &rarr; Form 3b)
                    </h2>
                    <p class="text-xs text-muted mt-0.5">
                        Tandai "Iya" apabila keluhan/pelaporan ini merupakan gangguan layanan yang perlu ditangani pada Manajemen Insiden (Form 3b).
                    </p>
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer shrink-0">
                    <input type="checkbox" wire:model.live="apakah_insiden" {{ !$isEditable ? 'disabled' : '' }}
                           class="w-4 h-4 rounded border-border text-primary focus:ring-accent">
                    <span class="text-sm font-semibold text-text-strong">Apakah Insiden? (Iya)</span>
                </label>
            </div>

            @if($apakah_insiden)
                <div class="rounded-xl border border-border bg-surface-soft p-4 space-y-4">
                    <div class="flex flex-wrap gap-6 text-sm">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="radio" wire:model.live="mode_insiden" value="existing" {{ !$isEditable ? 'disabled' : '' }}
                                   class="text-primary focus:ring-accent">
                            <span class="text-text font-medium">Gabungkan ke Insiden yang Sudah Ada</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="radio" wire:model.live="mode_insiden" value="create_new" {{ !$isEditable ? 'disabled' : '' }}
                                   class="text-primary focus:ring-accent">
                            <span class="text-text font-medium">Buat Insiden Baru (`INC-...`) Sekaligus dari Kueri Ini</span>
                        </label>
                    </div>

                    @if($mode_insiden === 'existing')
                        <div>
                            <label class="block text-xs font-semibold text-text mb-1.5">Pilih Insiden Tujuan (Form 3b)</label>
                            <select wire:model="mrp_insiden_id" {{ !$isEditable ? 'disabled' : '' }}
                                    class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent">
                                <option value="">-- Pilih Insiden (atau otomatis buat baru jika kosong) --</option>
                                @foreach($daftarInsiden as $ins)
                                    <option value="{{ $ins->id }}">
                                        {{ $ins->id_insiden }} ({{ $ins->status }}) — {{ \Illuminate\Support\Str::limit($ins->deskripsi_insiden, 80) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <p class="text-xs text-muted">
                            Saat Anda menyimpan kueri ini, sistem akan otomatis membuat dokumen <strong>Insiden Baru (Form 3b)</strong> dengan deskripsi awal dari kueri ini dan menautkannya secara otomatis.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @if($isEditable)
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('mrp.kueri.index', $konteks) }}"
                   class="px-5 py-2.5 rounded-lg border border-border text-sm text-muted hover:bg-surface-soft transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all cursor-pointer">
                    Simpan Kueri
                </button>
            </div>
        @endif
    </form>
</div>
