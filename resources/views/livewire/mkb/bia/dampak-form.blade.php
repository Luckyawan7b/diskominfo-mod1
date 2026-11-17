<div class="pb-16">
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
                <a href="{{ route('mkb.dampak.index', $konteks) }}" class="hover:text-accent transition font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Daftar Skenario BIA 1.1 (Formulir 10)
                </a>
                <span>/</span>
                <span class="text-text font-semibold">{{ $dampak?->exists ? 'Edit Skenario Gangguan' : 'Tambah Skenario Gangguan' }}</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                {{ $dampak?->exists ? 'Ubah Skenario Analisis Dampak Bisnis (Formulir 10)' : 'Tambah Skenario Analisis Dampak Bisnis Baru (Formulir 10)' }}
            </h1>
            <p class="text-xs text-muted mt-1">
                Formulir ini telah dipecah menjadi <strong>4 Kartu Bertahap</strong> agar mudah diisi tanpa perlu menggulir tabel lebar.
            </p>
        </div>

        @if ($isEditable)
            <div class="flex items-center gap-2 shrink-0">
                <select wire:change="applyTemplate($event.target.value)"
                        class="rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/50 px-3 py-2 text-xs font-semibold text-amber-900 dark:text-amber-300">
                    <option value="">⚡ Isi Cepat dari Contoh Gangguan OPD...</option>
                    @foreach ($standardTemplates as $tKey => $tpl)
                        <option value="{{ $tKey }}">{{ $tpl['judul_singkat'] }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- ================================================================= --}}
        {{-- KARTU 1: IDENTITAS POTENSI GANGGUAN & TINGKAT DAMPAK              --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-primary text-white text-xs font-bold flex items-center justify-center">1</span>
                    <h2 class="text-sm font-bold text-text-strong">Kartu 1: Identitas Potensi Insiden / Gangguan & Prioritas</h2>
                </div>
                <p class="text-xs text-muted mt-0.5 ml-8">
                    Sebutkan gangguan apa yang berpotensi menghentikan layanan, bagian aplikasi mana yang terdampak, dan seberapa mendesak urutannya.
                </p>
            </div>

            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">
                        Potensi Insiden / Skenario Gangguan <span class="text-rose-500">*</span>
                    </label>
                    <p class="text-[11px] text-muted mb-2">
                        Pertanyaan pemandu: <em>"Kejadian/gangguan apa yang dapat membuat layanan tidak berjalan normal?"</em>
                    </p>
                    <x-textarea-auto wire:model="potensi_insiden"
                                     rows="2"
                                     :disabled="!$isEditable"
                                     placeholder="Contoh: Server aplikasi utama mengalami kegagalan sistem sehingga halaman layanan tidak dapat diakses oleh pengguna."
                                     class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    @error('potensi_insiden') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Modul / Bagian Layanan yang Terdampak</label>
                        <input type="text"
                               wire:model="modul_terkait"
                               @disabled(!$isEditable)
                               placeholder="Contoh: Seluruh Modul Aplikasi / Modul Verifikasi"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Tingkat Dampak Gangguan <span class="text-rose-500">*</span></label>
                        <select wire:model="kategori_dampak"
                                @disabled(!$isEditable)
                                class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                            @foreach ($dampakOpts as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">Urutan Prioritas Pemulihan (Angka 1 = Paling Utama)</label>
                        <input type="number"
                               min="1"
                               wire:model="prioritas_pemulihan"
                               @disabled(!$isEditable)
                               placeholder="1"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- KARTU 2: TARGET WAKTU PEMULIHAN (MTPD, RTO, RPO, MBCO)            --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-primary text-white text-xs font-bold flex items-center justify-center">2</span>
                    <h2 class="text-sm font-bold text-text-strong">Kartu 2: Target Waktu Pemulihan & Kapasitas Pelayanan Darurat</h2>
                </div>
                <p class="text-xs text-muted mt-0.5 ml-8">
                    Jawablah 4 pertanyaan sederhana di bawah ini untuk menentukan target <strong>MTPD, RTO, RPO, dan MBCO</strong>.
                </p>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- MTPD --}}
                    <div class="p-4 rounded-xl border border-border bg-surface-soft/30">
                        <label class="block text-xs font-bold text-rose-700 dark:text-rose-400 mb-1">
                            1. MTPD — Batas Maksimal Layanan Boleh Mati <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-[11px] text-muted mb-2.5">
                            <em>"Paling lama berapa jam/hari gangguan ini boleh berlangsung sebelum pelayanan lumpuh / masyarakat komplain keras?"</em>
                        </p>
                        <input type="text"
                               wire:model="mtpd"
                               @disabled(!$isEditable)
                               placeholder="Contoh: 4 jam / 8 jam / 1 hari kerja"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                        @error('mtpd') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- RTO --}}
                    <div class="p-4 rounded-xl border border-border bg-surface-soft/30">
                        <label class="block text-xs font-bold text-amber-700 dark:text-amber-400 mb-1">
                            2. RTO — Target Waktu Menghidupkan Kembali <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-[11px] text-muted mb-2.5">
                            <em>"Dalam berapa jam tim harus berhasil memulihkan layanan (harus lebih cepat dari MTPD)?"</em>
                        </p>
                        <input type="text"
                               wire:model="rto"
                               @disabled(!$isEditable)
                               placeholder="Contoh: 2 jam / 4 jam"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                        @error('rto') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- RPO --}}
                    <div class="p-4 rounded-xl border border-border bg-surface-soft/30">
                        <label class="block text-xs font-bold text-blue-700 dark:text-blue-400 mb-1">
                            3. RPO — Batas Toleransi Data Hilang <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-[11px] text-muted mb-2.5">
                            <em>"Jika database rusak, mundur maksimal berapa jam data terakhir yang masih boleh diinput ulang (target jadwal backup)?"</em>
                        </p>
                        <input type="text"
                               wire:model="rpo"
                               @disabled(!$isEditable)
                               placeholder="Contoh: 0 jam / 1 jam / 24 jam (backup harian)"
                               class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                        @error('rpo') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- MBCO --}}
                <div class="p-4 rounded-xl border border-border bg-surface-soft/30">
                    <label class="block text-xs font-bold text-emerald-700 dark:text-emerald-400 mb-1">
                        4. MBCO — Target Kapasitas Pelayanan Minimum Saat Darurat <span class="text-rose-500">*</span>
                    </label>
                    <p class="text-[11px] text-muted mb-2">
                        <em>"Selama aplikasi sedang diperbaiki, minimal berapa persen (%) atau layanan prioritas apa saja yang tetap harus berjalan?"</em>
                    </p>
                    <x-textarea-auto wire:model="mbco"
                                     rows="2"
                                     :disabled="!$isEditable"
                                     placeholder="Contoh: Pelayanan penerimaan permohonan dan verifikasi berkas tetap berjalan minimal 50% menggunakan formulir manual sementara."
                                     class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    @error('mbco') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- KARTU 3: 8 ASPEK KETERGANTUNGAN SUMBER DAYA                       --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-primary text-white text-xs font-bold flex items-center justify-center">3</span>
                    <h2 class="text-sm font-bold text-text-strong">Kartu 3: 8 Aspek Ketergantungan untuk Menangani Gangguan Ini</h2>
                </div>
                <p class="text-xs text-muted mt-0.5 ml-8">
                    Sebutkan kebutuhan sumber daya pada masing-masing aspek yang diperlukan agar skenario gangguan ini dapat ditangani.
                </p>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">1. Ketergantungan Manusia (SDM / Petugas)</label>
                    <input type="text" wire:model="dep_manusia" @disabled(!$isEditable)
                           placeholder="Contoh: Admin aplikasi, DBA Diskominfo, dan petugas loket"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">2. Ketergantungan Informasi & Data</label>
                    <input type="text" wire:model="dep_informasi_data" @disabled(!$isEditable)
                           placeholder="Contoh: Salinan backup database terbaru & formulir manual"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">3. Ketergantungan Bangunan & Lingkungan Kerja</label>
                    <input type="text" wire:model="dep_bangunan_lingkungan" @disabled(!$isEditable)
                           placeholder="Contoh: Ruang pelayanan alternatif / Ruang Server Pusat Data"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">4. Ketergantungan Fasilitas & Peralatan</label>
                    <input type="text" wire:model="dep_fasilitas_peralatan" @disabled(!$isEditable)
                           placeholder="Contoh: Laptop cadangan, printer, UPS/genset"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">5. Ketergantungan Sistem TIK</label>
                    <input type="text" wire:model="dep_sistem_tik" @disabled(!$isEditable)
                           placeholder="Contoh: Server cadangan (VM), jaringan internet cadangan, VPN"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">6. Ketergantungan Transportasi / Mobilisasi</label>
                    <input type="text" wire:model="dep_transportasi" @disabled(!$isEditable)
                           placeholder="Contoh: Akses remote VPN atau mobilisasi teknisi ke Data Center"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">7. Ketergantungan Pembiayaan & Anggaran</label>
                    <input type="text" wire:model="dep_pembiayaan_anggaran" @disabled(!$isEditable)
                           placeholder="Contoh: Anggaran pemeliharaan rutin / paket data operasional"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-1">8. Ketergantungan Mitra / Pemasok / Instansi Lain</label>
                    <input type="text" wire:model="dep_mitra_pemasok" @disabled(!$isEditable)
                           placeholder="Contoh: Dinas Kominfo, Penyedia Internet (ISP), BSrE BSSN"
                           class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong">
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- KARTU 4: KATEGORI KEBERLANGSUNGAN & 3 SKENARIO PEMULIHAN BERTAHAP --}}
        {{-- ================================================================= --}}
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-primary text-white text-xs font-bold flex items-center justify-center">4</span>
                    <h2 class="text-sm font-bold text-text-strong">Kartu 4: Pendekatan Pemulihan & 3 Skenario Bertahap</h2>
                </div>
                <p class="text-xs text-muted mt-0.5 ml-8">
                    Skenario 1, 2, dan 3 yang Bapak/Ibu tulis di sini akan <strong>otomatis menjadi kerangka langkah pemulihan pada Formulir 11 (Aspek 3)</strong>.
                </p>
            </div>

            <div class="p-6 space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-text-strong mb-2">
                        Pilih Kategori Pendekatan Keberlangsungan <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @php
                            $katExplanations = [
                                'BCP' => 'Fokus menjaga pelayanan masyarakat tetap berjalan secara manual/alternatif (cocok untuk internet putus, listrik padam, PC rusak).',
                                'DRP' => 'Fokus memulihkan infrastruktur teknis IT, server, aplikasi, atau database (cocok untuk server down, database rusak, pusat data mati).',
                                'Hybrid' => 'Gabungan BCP dan DRP secara bersamaan (cocok untuk serangan siber/ransomware atau gangguan integrasi eksternal).',
                            ];
                        @endphp
                        @foreach ($keberlangsunganOpts as $kOpt)
                            <label class="p-3.5 rounded-xl border cursor-pointer transition flex flex-col justify-between {{ $kategori_keberlangsungan === $kOpt ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-border bg-surface-soft/40 hover:border-accent/40' }}">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-text-strong">{{ $kOpt }}</span>
                                    <input type="radio" wire:model.live="kategori_keberlangsungan" value="{{ $kOpt }}" @disabled(!$isEditable) class="text-primary">
                                </div>
                                <p class="text-[11px] text-muted mt-1.5 leading-relaxed">
                                    {{ $katExplanations[$kOpt] ?? '' }}
                                </p>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-border">
                    <div>
                        <label class="block text-xs font-bold text-text-strong mb-1">
                            Skenario 1 — Respons Awal & Penanganan Cepat
                        </label>
                        <p class="text-[11px] text-muted mb-2">Langkah pertama begitu gangguan terdeteksi (0 – 1 jam pertama).</p>
                        <x-textarea-auto wire:model="skenario_1"
                                         rows="4"
                                         :disabled="!$isEditable"
                                         placeholder="Contoh: Mengalihkan koneksi ke jaringan cadangan atau melakukan restart layanan pada server utama."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-text-strong mb-1">
                            Skenario 2 — Pengalihan Darurat / Pemulihan Cadangan
                        </label>
                        <p class="text-[11px] text-muted mb-2">Jika Skenario 1 belum berhasil (mengaktifkan layanan manual / server cadangan).</p>
                        <x-textarea-auto wire:model="skenario_2"
                                         rows="4"
                                         :disabled="!$isEditable"
                                         placeholder="Contoh: Mengaktifkan server/database cadangan (DRC) dan membuka loket penerimaan berkas sementara."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-text-strong mb-1">
                            Skenario 3 — Pemulihan Normal & Rekonsiliasi Data
                        </label>
                        <p class="text-[11px] text-muted mb-2">Langkah saat sistem utama sudah sehat kembali dan input ulang data manual.</p>
                        <x-textarea-auto wire:model="skenario_3"
                                         rows="4"
                                         :disabled="!$isEditable"
                                         placeholder="Contoh: Memvalidasi fungsi aplikasi utama dan menginput kembali permohonan manual ke dalam sistem."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong" />
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer Buttons --}}
        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('mkb.dampak.index', $konteks) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition">
                ← Kembali ke Daftar BIA 1.1
            </a>

            @if ($isEditable)
                <div class="flex items-center gap-3">
                    @if ($dampak?->exists)
                        <button type="button"
                                @click="$dispatch('confirm-action', {
                                    wireId: $wire.id,
                                    action: 'deleteDampak',
                                    params: [],
                                    title: 'Hapus Skenario Gangguan',
                                    message: 'Apakah Anda yakin ingin menghapus skenario gangguan ini?',
                                    confirmText: 'Ya, Hapus',
                                    type: 'danger'
                                })"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg text-xs font-semibold border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 hover:bg-rose-100 transition cursor-pointer">
                            Hapus Skenario Ini
                        </button>
                    @endif
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Simpan Skenario Gangguan (Formulir 10)
                    </button>
                </div>
            @endif
        </div>
    </form>
</div>
