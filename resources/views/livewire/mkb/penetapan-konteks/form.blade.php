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

    {{-- Top Navigation / Breadcrumb --}}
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
                <span class="text-text font-semibold">Aspek 1: Penetapan Konteks</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                Aspek 1: Penetapan Konteks Keberlangsungan Layanan (Formulir 1 s/d 8.5)
            </h1>
            <p class="text-xs text-muted mt-1">
                Tetapkan identitas layanan, tim pelaksana saat darurat, jalur komunikasi, serta kebutuhan alat/SDM minimum agar layanan tetap berjalan saat terjadi gangguan.
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('mkb.kritikalitas.form', $konteks) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:border-accent/40 hover:text-accent transition">
                Lanjut ke Aspek 2A (BIA 1.0)
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>

    @if (!$isEditable)
        <div class="mb-5 p-3.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/50 flex items-center gap-3">
            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <p class="text-xs text-amber-800 dark:text-amber-300 font-medium">
                Mode Baca Saja (Read-Only) — Dokumen ini sedang ditinjau oleh Admin atau telah disahkan.
            </p>
        </div>
    @endif

    {{-- Horizontal Step Wizard Tabs (Langkah 1 s/d 4 dari Gambar Proses Sheet 1) --}}
    <div class="bg-surface border border-border rounded-xl p-1.5 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-1.5 shadow-2xs">
        @php
            $stepDescriptions = [
                'ruang_lingkup' => ['num' => '1', 'title' => 'Ruang Lingkup', 'sub' => 'Formulir 1 • Profil Layanan'],
                'tim'           => ['num' => '2', 'title' => 'Struktur & Tim MKB', 'sub' => 'Formulir 2–5 • 4 Tim Darurat'],
                'komunikasi'    => ['num' => '3', 'title' => 'Komunikasi & Kontak', 'sub' => 'Formulir 6–7 • Info & Nomor Darurat'],
                'sumber_daya'   => ['num' => '4', 'title' => 'Sumber Daya & Akses', 'sub' => 'Formulir 8.1–8.5 • Kebutuhan Minimum'],
            ];
        @endphp
        @foreach ($stepDescriptions as $tabKey => $info)
            <button type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="flex items-center gap-3 p-3 rounded-lg text-left transition-all {{ $activeTab === $tabKey ? 'bg-primary text-white shadow-xs' : 'hover:bg-surface-soft text-text' }}">
                <span class="w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 {{ $activeTab === $tabKey ? 'bg-white/20 text-white' : 'bg-surface-soft border border-border text-muted' }}">
                    {{ $info['num'] }}
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold truncate {{ $activeTab === $tabKey ? 'text-white' : 'text-text-strong' }}">
                        {{ $info['title'] }}
                    </p>
                    <p class="text-[11px] truncate {{ $activeTab === $tabKey ? 'text-white/80' : 'text-muted' }}">
                        {{ $info['sub'] }}
                    </p>
                </div>
            </button>
        @endforeach
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: RUANG LINGKUP (FORMULIR 1)                                     --}}
    {{-- ===================================================================== --}}
    @if ($activeTab === 'ruang_lingkup')
        <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
            {{-- Header Card --}}
            <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400">
                            Formulir 1
                        </span>
                        <h2 class="text-sm font-bold text-text-strong">Penetapan Ruang Lingkup Keberlangsungan Layanan</h2>
                    </div>
                    <p class="text-xs text-muted mt-1">
                        Jelaskan profil layanan digital yang akan dilindungi, siapa penggunanya, dan bagaimana keterkaitannya dengan sistem instansi lain.
                    </p>
                </div>
                @if ($isEditable)
                    <button type="button"
                            wire:click="prefillDariLayanan"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-950/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 transition shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Sinkronkan dari Profil Layanan
                    </button>
                @endif
            </div>

            <form wire:submit="saveRuangLingkup" class="p-6 space-y-6">
                {{-- Bagian A: Identitas Layanan & Instansi --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted mb-3">A. Identitas Instansi & Layanan Prioritas</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">
                                Nama Perangkat Daerah / Instansi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   wire:model="nama_instansi"
                                   @disabled(!$isEditable)
                                   placeholder="Contoh: Dinas Penanaman Modal dan PTSP"
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                            @error('nama_instansi') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">
                                ID Layanan Prioritas <span class="text-[11px] font-normal text-muted">(Opsional / Arsitektur Pemdi)</span>
                            </label>
                            <input type="text"
                                   wire:model="id_layanan_prioritas"
                                   @disabled(!$isEditable)
                                   placeholder="Contoh: LAY-PTSP-001"
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                            @error('id_layanan_prioritas') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">
                                Nama Layanan Prioritas <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   wire:model="nama_layanan_prioritas"
                                   @disabled(!$isEditable)
                                   placeholder="Contoh: Layanan Perizinan Berusaha Online"
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                            @error('nama_layanan_prioritas') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Bagian B: Deskripsi & Ruang Lingkup --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2 border-t border-border">
                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">
                            Deskripsi Layanan Prioritas
                        </label>
                        <p class="text-[11px] text-muted mb-2">
                            Jelaskan secara singkat fungsi utama layanan ini bagi masyarakat atau pegawai pemerintah daerah.
                        </p>
                        <x-textarea-auto wire:model="deskripsi_layanan"
                                         rows="4"
                                         :disabled="!$isEditable"
                                         placeholder="Contoh: Layanan pengajuan, verifikasi dokumen persyaratan, hingga penerbitan izin secara elektronik dengan tanda tangan elektronik."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60" />
                        @error('deskripsi_layanan') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-strong mb-1">
                            Ruang Lingkup Layanan yang Dilindungi (Tahapan Proses)
                        </label>
                        <p class="text-[11px] text-muted mb-2">
                            Sebutkan tahapan proses dari awal hingga akhir yang dicakup dalam rencana keberlangsungan (BCP/DRP) ini.
                        </p>
                        <x-textarea-auto wire:model="ruang_lingkup_layanan"
                                         rows="4"
                                         :disabled="!$isEditable"
                                         placeholder="Contoh: Mencakup proses pendaftaran permohonan oleh pemohon, pemeriksaan kelengkapan berkas oleh verifikator, persetujuan kepala dinas, dan pengunduhan dokumen hasil layanan."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60" />
                        @error('ruang_lingkup_layanan') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Bagian C: Klasifikasi, Pengguna & Target Layanan --}}
                <div class="pt-2 border-t border-border">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted mb-3">B. Klasifikasi, Pengguna & Standar Waktu Pelayanan</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">Jenis Layanan</label>
                            <select wire:model="jenis_layanan"
                                    @disabled(!$isEditable)
                                    class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                <option value="">— Pilih Jenis Layanan —</option>
                                @foreach ($jenisLayananOpts as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-muted mt-1">Layanan Publik (warga/usaha) atau Administrasi Pemerintahan (internal ASN).</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">Kategori Layanan</label>
                            <select wire:model="kategori_layanan"
                                    @disabled(!$isEditable)
                                    class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                <option value="">— Pilih Kategori —</option>
                                @foreach ($kategoriOpts as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-muted mt-1">Klasifikasi dampak bidang layanan utama.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">Pengguna Utama Layanan</label>
                            <select wire:model="pengguna_utama"
                                    @disabled(!$isEditable)
                                    class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                <option value="">— Pilih Pengguna Utama —</option>
                                @foreach ($penggunaOpts as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-muted mt-1">Pihak yang paling merasakan dampak jika layanan berhenti.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">Estimasi Jumlah Pengguna</label>
                            <input type="text"
                                   wire:model="jumlah_pengguna"
                                   @disabled(!$isEditable)
                                   placeholder="Contoh: ± 250 pemohon per hari"
                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                            <p class="text-[10px] text-muted mt-1">Perkiraan volume transaksi/pengguna harian atau bulanan.</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="block text-xs font-semibold text-text-strong mb-1">
                            Target Tingkat Layanan Operasional (Target OLA / SLA Standar Pelayanan)
                        </label>
                        <p class="text-[11px] text-muted mb-2">
                            Berapa target ketersediaan sistem dan janji waktu penyelesaian layanan dalam kondisi normal?
                        </p>
                        <x-textarea-auto wire:model="target_ola"
                                         rows="2"
                                         :disabled="!$isEditable"
                                         placeholder="Contoh: Aplikasi tersedia pada jam pelayanan (08.00–16.00 WIB) dengan tingkat ketersediaan minimal 99%; verifikasi berkas selesai maksimal 2 hari kerja."
                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60" />
                    </div>
                </div>

                {{-- Bagian D: Keterkaitan dengan Ekosistem Pemerintah Digital --}}
                <div class="pt-2 border-t border-border">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted mb-3">C. Keterkaitan dengan Sistem / Instansi Lain (Interoperabilitas)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                        <div>
                            <label class="block text-xs font-semibold text-text-strong mb-1">
                                Apakah layanan ini terhubung dengan sistem instansi lain?
                            </label>
                            <div class="flex items-center gap-3 mt-2">
                                @foreach (['Ya', 'Tidak'] as $val)
                                    <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border cursor-pointer text-xs font-semibold transition {{ $keterkaitan_ekosistem_pemdi === $val ? 'border-accent bg-accent/10 text-accent' : 'border-border bg-surface-soft text-text' }}">
                                        <input type="radio"
                                               wire:model.live="keterkaitan_ekosistem_pemdi"
                                               value="{{ $val }}"
                                               @disabled(!$isEditable)
                                               class="sr-only">
                                        <span>{{ $val === 'Ya' ? 'Ya, Terhubung' : 'Tidak Terhubung (Mandiri)' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        @if ($keterkaitan_ekosistem_pemdi === 'Ya')
                            <div>
                                <label class="block text-xs font-semibold text-text-strong mb-1">
                                    Nama Ekosistem / Sistem Terkait
                                </label>
                                <input type="text"
                                       wire:model="ekosistem_pemdi"
                                       @disabled(!$isEditable)
                                       placeholder="Contoh: Dukcapil, OSS, TTE BSrE BSSN, Portal Pemda"
                                       class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-text-strong mb-1">
                                    Penjelasan Keterkaitan Sistem
                                </label>
                                <x-textarea-auto wire:model="deskripsi_ekosistem_pemdi"
                                                 rows="2"
                                                 :disabled="!$isEditable"
                                                 placeholder="Contoh: Validasi NIK terhubung ke Dukcapil dan penandatanganan dokumen menggunakan layanan TTE BSrE BSSN."
                                                 class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60" />
                            </div>
                        @endif
                    </div>
                </div>

                @if ($isEditable)
                    <div class="pt-4 border-t border-border flex items-center justify-between">
                        <p class="text-[11px] text-muted">Pastikan informasi di atas sudah sesuai sebelum melanjutkan ke Langkah 2.</p>
                        <div class="flex items-center gap-2">
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Simpan Formulir 1
                            </button>
                            <button type="button"
                                    wire:click="setTab('tim')"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                                Lanjut ke Langkah 2 (Tim) →
                            </button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: STRUKTUR & TIM MKB (FORMULIR 2, 3, 4, 5)                       --}}
    {{-- ===================================================================== --}}
    @if ($activeTab === 'tim')
        <div class="space-y-5">
            {{-- Panduan Sederhana Perbedaan 4 Tim (Diadaptasi dari Sheet 2 Baris 21–25) --}}
            <div class="bg-blue-50/70 dark:bg-blue-950/25 border border-blue-200/80 dark:border-blue-800/50 rounded-xl p-4">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center shrink-0 text-xs font-bold">
                        ?
                    </div>
                    <div class="flex-1">
                        <h3 class="text-xs font-bold text-text-strong">Panduan Singkat: Apa bedanya 4 Tim di bawah ini?</h3>
                        <p class="text-[11px] text-muted mt-0.5 mb-2.5">
                            Agar tidak bingung saat terjadi gangguan, peran personel dibagi menjadi 4 kelompok fungsi (Bapak/Ibu dapat menggunakan tombol <strong>"Muat Kerangka Standar Pemda"</strong> di tiap sub-tab lalu tinggal mengganti nama pejabat/petugasnya):
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-[11px]">
                            <div class="p-2.5 rounded-lg bg-surface border border-border">
                                <span class="font-bold text-blue-700 dark:text-blue-400">1. Tim MKB Pemda (Form 2)</span>
                                <p class="text-muted mt-0.5">Tim pengarah lintas OPD (Sekda, Bappeda, Kominfo, Kepala Dinas) yang menyetujui kebijakan & anggaran.</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-surface border border-border">
                                <span class="font-bold text-amber-700 dark:text-amber-400">2. Tim Tanggap Insiden (Form 3)</span>
                                <p class="text-muted mt-0.5">Pimpinan komando di dinas yang menilai darurat/tidaknya gangguan dan memerintahkan pengaktifan BCP/DRP.</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-surface border border-border">
                                <span class="font-bold text-purple-700 dark:text-purple-400">3. Tim Pemulihan TIK / DRP (Form 4)</span>
                                <p class="text-muted mt-0.5">Tim teknis (Programmer, Admin Server, Database, Diskominfo) yang memperbaiki aplikasi & server yang rusak.</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-surface border border-border">
                                <span class="font-bold text-emerald-700 dark:text-emerald-400">4. Tim Operasional / BCP (Form 5)</span>
                                <p class="text-muted mt-0.5">Petugas loket/pelayanan & verifikator yang melayani warga secara manual/alternatif selama aplikasi diperbaiki.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sub-tab Selector untuk Form 2, 3, 4, 5 --}}
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($jenisTimLabels as $jenisKey => $jenisLabel)
                    @php
                        $countTim = count($timBlocks[$jenisKey] ?? []);
                    @endphp
                    <button type="button"
                            wire:click="setTimSubTab('{{ $jenisKey }}')"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold border transition cursor-pointer {{ $activeTimSubTab === $jenisKey ? 'bg-primary text-white border-primary shadow-2xs' : 'bg-surface text-text border-border hover:border-accent/40' }}">
                        <span>{{ $jenisLabel }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTimSubTab === $jenisKey ? 'bg-white/20 text-white' : 'bg-surface-soft text-muted' }}">
                            {{ $countTim }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Isi Sub-tab Aktif --}}
            <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-text-strong">{{ $jenisTimLabels[$activeTimSubTab] ?? 'Daftar Tim' }}</h2>
                        <p class="text-xs text-muted mt-0.5">
                            @if ($activeTimSubTab === 'tim_mkb')
                                Susunan Tim Manajemen Keberlangsungan tingkat Pemerintah Daerah (Sekda, Perencanaan, Organisasi, SDM, TIK, Pengelola Layanan, Pemilik Layanan, Pengawasan).
                            @elseif ($activeTimSubTab === 'tanggap_insiden')
                                Personel yang berwenang menilai kondisi darurat dan mengambil keputusan komando saat insiden terjadi.
                            @elseif ($activeTimSubTab === 'pemulihan_layanan')
                                Personel teknis yang bertugas memulihkan aplikasi, basis data (database), server, dan jaringan (Pelaksana DRP).
                            @else
                                Personel pelayanan yang bertugas menjalankan layanan alternatif/manual kepada pengguna selama aplikasi belum pulih (Pelaksana BCP).
                            @endif
                        </p>
                    </div>

                    @if ($isEditable)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    wire:click="loadTemplateTim('{{ $activeTimSubTab }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Muat Kerangka Standar Pemda
                            </button>
                            <button type="button"
                                    wire:click="addTimRow('{{ $activeTimSubTab }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                                + Tambah Baris
                            </button>
                        </div>
                    @endif
                </div>

                <div class="p-6 space-y-4">
                    @php
                        $currentRows = $timBlocks[$activeTimSubTab] ?? [];
                    @endphp

                    @if (empty($currentRows))
                        <div class="text-center py-10 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                            <p class="text-xs font-semibold text-text-strong">Belum ada anggota tim pada bagian ini</p>
                            <p class="text-xs text-muted mt-1 max-w-md mx-auto">
                                Klik tombol <strong>"Muat Kerangka Standar Pemda"</strong> di kanan atas untuk mengisi contoh struktur peran standar secara otomatis, atau klik <strong>"+ Tambah Baris"</strong>.
                            </p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($currentRows as $index => $row)
                                <div wire:key="tim-{{ $activeTimSubTab }}-{{ $row['uid'] ?? ($row['id'] ?? $index) }}"
                                     class="p-4 rounded-xl border border-border bg-surface-soft/30 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-text-strong">
                                            <span class="w-5 h-5 rounded-full bg-primary/10 text-primary flex items-center justify-center text-[11px]">{{ $index + 1 }}</span>
                                            Peran / Anggota Tim #{{ $index + 1 }}
                                        </span>
                                        @if ($isEditable)
                                            <button type="button"
                                                    wire:click="removeTimRow('{{ $activeTimSubTab }}', {{ $index }})"
                                                    class="text-xs text-rose-600 hover:text-rose-700 font-medium inline-flex items-center gap-1 cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Hapus
                                            </button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">
                                                Nama Pejabat / Personel & Jabatan Dinas <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text"
                                                   wire:model="timBlocks.{{ $activeTimSubTab }}.{{ $index }}.nama"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Budi Santoso, S.Kom — Kabid Aptika"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                            @error("timBlocks.$activeTimSubTab.$index.nama")
                                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">
                                                Peran / Tanggung Jawab dalam Tim <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text"
                                                   wire:model="timBlocks.{{ $activeTimSubTab }}.{{ $index }}.jabatan_tanggung_jawab"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Koordinator Tanggap Insiden TIK"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                            @error("timBlocks.$activeTimSubTab.$index.jabatan_tanggung_jawab")
                                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">
                                                {{ $activeTimSubTab === 'tim_mkb' ? 'Fungsi Wewenang (Standar Pemda)' : 'Kewenangan Saat Insiden' }} <span class="text-rose-500">*</span>
                                            </label>
                                            @if ($activeTimSubTab === 'tim_mkb')
                                                <select wire:model="timBlocks.{{ $activeTimSubTab }}.{{ $index }}.wewenang"
                                                        @disabled(!$isEditable)
                                                        class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                                    <option value="">— Pilih Fungsi Wewenang —</option>
                                                    @foreach ($wewenangTimOpts as $wOpt)
                                                        <option value="{{ $wOpt }}">{{ $wOpt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="text"
                                                       wire:model="timBlocks.{{ $activeTimSubTab }}.{{ $index }}.wewenang"
                                                       @disabled(!$isEditable)
                                                       placeholder="Contoh: Mengaktifkan prosedur layanan manual/alternatif"
                                                       class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60">
                                            @endif
                                            @error("timBlocks.$activeTimSubTab.$index.wewenang")
                                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-text-strong mb-1">
                                            Uraian Tugas Saat Normal & Saat Darurat
                                        </label>
                                        <x-textarea-auto wire:model="timBlocks.{{ $activeTimSubTab }}.{{ $index }}.uraian_tugas"
                                                         rows="2"
                                                         :disabled="!$isEditable"
                                                         placeholder="Jelaskan tugas utama personel ini..."
                                                         class="w-full rounded-lg border border-border bg-field px-3 py-2 text-xs text-text-strong focus:border-accent focus:outline-hidden disabled:opacity-60" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($isEditable)
                        <div class="pt-4 border-t border-border flex items-center justify-between">
                            <button type="button"
                                    wire:click="setTab('ruang_lingkup')"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                                ← Kembali ke Langkah 1
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        wire:click="saveTim('{{ $activeTimSubTab }}')"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Simpan {{ $jenisTimLabels[$activeTimSubTab] ?? 'Tim' }}
                                </button>
                                <button type="button"
                                        wire:click="setTab('komunikasi')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                                    Lanjut ke Langkah 3 (Komunikasi) →
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3: KOMUNIKASI & KONTAK DARURAT (FORMULIR 6 & 7)                   --}}
    {{-- ===================================================================== --}}
    @if ($activeTab === 'komunikasi')
        <div class="space-y-6">
            {{-- BAGIAN A: FORMULIR 6 — RENCANA KOMUNIKASI KEBERLANGSUNGAN --}}
            <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400">
                                Formulir 6
                            </span>
                            <h2 class="text-sm font-bold text-text-strong">Rencana Komunikasi Saat Terjadi Gangguan</h2>
                        </div>
                        <p class="text-xs text-muted mt-1">
                            Atur siapa yang harus memberi kabar, kepada siapa, melalui media apa (WhatsApp/Telepon/Website), dan kapan informasi harus disampaikan.
                        </p>
                    </div>
                    @if ($isEditable)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    wire:click="loadTemplateKomunikasi"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Muat 5 Alur Komunikasi Standar
                            </button>
                            <button type="button"
                                    wire:click="addKomunikasiRow"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                                + Tambah Alur Komunikasi
                            </button>
                        </div>
                    @endif
                </div>

                <div class="p-6 space-y-4">
                    @if (empty($komunikasiBlocks))
                        <div class="text-center py-8 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                            <p class="text-xs font-semibold text-text-strong">Belum ada rencana komunikasi darurat</p>
                            <p class="text-xs text-muted mt-1">
                                Klik <strong>"Muat 5 Alur Komunikasi Standar"</strong> untuk mengisi skenario pelaporan internal, eskalasi teknis, dan pengumuman masyarakat.
                            </p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($komunikasiBlocks as $idx => $kom)
                                <div wire:key="kom-{{ $kom['uid'] ?? ($kom['id'] ?? $idx) }}" class="p-4 rounded-xl border border-border bg-surface-soft/30 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-text-strong">Alur Komunikasi #{{ $idx + 1 }}</span>
                                        @if ($isEditable)
                                            <button type="button"
                                                    wire:click="removeKomunikasiRow({{ $idx }})"
                                                    class="text-xs text-rose-600 hover:text-rose-700 font-medium cursor-pointer">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                        <div class="md:col-span-2">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Informasi yang Disampaikan <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.informasi_disampaikan"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Laporan awal gangguan aplikasi kepada pimpinan"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                            @error("komunikasiBlocks.$idx.informasi_disampaikan") <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Kategori <span class="text-rose-500">*</span></label>
                                            <select wire:model="komunikasiBlocks.{{ $idx }}.kategori_komunikasi"
                                                    @disabled(!$isEditable)
                                                    class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                                <option value="Internal">Internal (Antar Pegawai/Tim)</option>
                                                <option value="Eksternal">Eksternal (Diskominfo/Mitra/Vendor)</option>
                                                <option value="Publik">Publik (Masyarakat/Pengguna)</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Kapan / Frekuensi <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.waktu_frekuensi"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Segera (maks. 15 menit)"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Pengirim Informasi <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.pengirim"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Petugas Pelayanan"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Penerima Informasi <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.penerima"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Tim Tanggap Insiden"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Media Komunikasi <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.media_komunikasi"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Telepon / Grup WhatsApp"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Aktivitas & Tujuan <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.aktivitas"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Melaporkan gangguan"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong mb-1.5">
                                            <input type="text"
                                                   wire:model="komunikasiBlocks.{{ $idx }}.tujuan"
                                                   @disabled(!$isEditable)
                                                   placeholder="Tujuan: Agar segera ditangani"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($isEditable)
                        <div class="flex justify-end pt-2">
                            <button type="button"
                                    wire:click="saveKomunikasi"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                                Simpan Formulir 6 (Rencana Komunikasi)
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- BAGIAN B: FORMULIR 7 — DAFTAR KONTAK DARURAT (INTERNAL & EKSTERNAL) --}}
            <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                                Formulir 7
                            </span>
                            <h2 class="text-sm font-bold text-text-strong">Daftar Kontak Darurat (Internal & Eksternal)</h2>
                        </div>
                        <p class="text-xs text-muted mt-1">
                            Daftar nomor telepon/email penting yang harus dihubungi saat darurat (pejabat internal OPD maupun pihak eksternal seperti Helpdesk Diskominfo, PLN, ISP).
                        </p>
                    </div>
                    @if ($isEditable)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    wire:click="addKontakRow('internal')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                                + Kontak Internal OPD
                            </button>
                            <button type="button"
                                    wire:click="addKontakRow('eksternal')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                                + Kontak Eksternal (Diskominfo/ISP/Vendor)
                            </button>
                        </div>
                    @endif
                </div>

                <div class="p-6 space-y-4">
                    @if (empty($kontakBlocks))
                        <div class="text-center py-8 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                            <p class="text-xs font-semibold text-text-strong">Belum ada daftar kontak darurat</p>
                            <p class="text-xs text-muted mt-1">
                                Tambahkan minimal kontak Koordinator Layanan (Internal) serta Helpdesk Dinas Kominfo / Penyedia Jaringan (Eksternal).
                            </p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($kontakBlocks as $idx => $kon)
                                <div wire:key="kontak-{{ $kon['uid'] ?? ($kon['id'] ?? $idx) }}" class="p-4 rounded-xl border border-border bg-surface-soft/30">
                                    <div class="grid grid-cols-1 md:grid-cols-7 gap-3 items-start">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Jenis</label>
                                            <select wire:model="kontakBlocks.{{ $idx }}.jenis_kontak"
                                                    @disabled(!$isEditable)
                                                    class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                                <option value="internal">Internal</option>
                                                <option value="eksternal">Eksternal</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Nama Kontak <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="kontakBlocks.{{ $idx }}.nama"
                                                   @disabled(!$isEditable)
                                                   placeholder="Nama Pejabat / Helpdesk"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                            @error("kontakBlocks.$idx.nama") <p class="text-[10px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Jabatan / Fungsi <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="kontakBlocks.{{ $idx }}.jabatan"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Noc / Admin Server"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Instansi / Organisasi <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="kontakBlocks.{{ $idx }}.organisasi"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Dinas Kominfo"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">No. Telepon / WA</label>
                                            <input type="text"
                                                   wire:model="kontakBlocks.{{ $idx }}.telepon"
                                                   @disabled(!$isEditable)
                                                   placeholder="0812xxxx"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Email / Alamat</label>
                                            <input type="text"
                                                   wire:model="kontakBlocks.{{ $idx }}.email"
                                                   @disabled(!$isEditable)
                                                   placeholder="helpdesk@pemda.go.id"
                                                   class="w-full rounded-lg border border-border bg-field px-2.5 py-1.5 text-xs text-text-strong">
                                        </div>

                                        <div class="flex items-end justify-end pt-5">
                                            @if ($isEditable)
                                                <button type="button"
                                                        wire:click="removeKontakRow({{ $idx }})"
                                                        class="text-xs text-rose-600 hover:text-rose-700 font-medium cursor-pointer">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($isEditable)
                        <div class="pt-4 border-t border-border flex items-center justify-between">
                            <button type="button"
                                    wire:click="setTab('tim')"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                                ← Kembali ke Langkah 2
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        wire:click="saveKontak"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                                    Simpan Formulir 7 (Daftar Kontak)
                                </button>
                                <button type="button"
                                        wire:click="setTab('sumber_daya')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                                    Lanjut ke Langkah 4 (Sumber Daya) →
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 4: SUMBER DAYA & KEPERLUAN AKSES TIK (FORMULIR 8.1 s/d 8.5)       --}}
    {{-- ===================================================================== --}}
    @if ($activeTab === 'sumber_daya')
        <div class="space-y-5">
            {{-- Sub-tab Selector untuk Form 8.1, 8.2, 8.3, 8.4, 8.5 --}}
            @php
                $sdSubTabs = [
                    'sdm'                   => ['code' => 'Form 8.1', 'title' => 'Personel / SDM Minimum', 'count' => count($sumberDayaBlocks['sdm'] ?? [])],
                    'fasilitas_operasional' => ['code' => 'Form 8.2', 'title' => 'Fasilitas & Peralatan Kerja', 'count' => count($sumberDayaBlocks['fasilitas_operasional'] ?? [])],
                    'tik'                   => ['code' => 'Form 8.3', 'title' => 'Infrastruktur TIK', 'count' => count($sumberDayaBlocks['tik'] ?? [])],
                    'akses_tik'             => ['code' => 'Form 8.4', 'title' => 'Hak Akses Sistem TIK', 'count' => count($aksesTikBlocks ?? [])],
                    'eksternal_ti'          => ['code' => 'Form 8.5', 'title' => 'Layanan TI Pihak Ketiga', 'count' => count($sumberDayaBlocks['eksternal_ti'] ?? [])],
                ];
            @endphp

            <div class="flex flex-wrap items-center gap-2">
                @foreach ($sdSubTabs as $sdKey => $sdMeta)
                    <button type="button"
                            wire:click="setSdSubTab('{{ $sdKey }}')"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold border transition cursor-pointer {{ $activeSdSubTab === $sdKey ? 'bg-primary text-white border-primary shadow-2xs' : 'bg-surface text-text border-border hover:border-accent/40' }}">
                        <span>{{ $sdMeta['code'] }}: {{ $sdMeta['title'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeSdSubTab === $sdKey ? 'bg-white/20 text-white' : 'bg-surface-soft text-muted' }}">
                            {{ $sdMeta['count'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            @if ($activeSdSubTab === 'akses_tik')
                {{-- FORMULIR 8.4: KEPERLUAN AKSES KE SISTEM TIK --}}
                <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-text-strong">Formulir 8.4 — Keperluan Akses ke Sistem TIK Saat Pemulihan</h2>
                            <p class="text-xs text-muted mt-0.5">
                                Daftar hak akses penting (seperti akses Admin Server, Database, atau DNS) yang wajib siap digunakan tim teknis saat memulihkan gangguan.
                            </p>
                        </div>
                        @if ($isEditable)
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button"
                                        wire:click="loadTemplateAksesTik"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                                    Muat Contoh Akses TIK
                                </button>
                                <button type="button"
                                        wire:click="addAksesTikRow"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                                    + Tambah Baris
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="p-6 space-y-4">
                        @if (empty($aksesTikBlocks))
                            <div class="text-center py-8 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                                <p class="text-xs font-semibold text-text-strong">Belum ada daftar keperluan akses sistem TIK</p>
                                <p class="text-xs text-muted mt-1">Klik <strong>"Muat Contoh Akses TIK"</strong> untuk memuat standar akses Administrator Aplikasi, Database, dan Jaringan.</p>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($aksesTikBlocks as $idx => $akses)
                                    <div wire:key="akses-{{ $akses['uid'] ?? ($akses['id'] ?? $idx) }}" class="p-4 rounded-xl border border-border bg-surface-soft/30 grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                                        <div class="md:col-span-4">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Nama Sistem TIK <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="aksesTikBlocks.{{ $idx }}.sistem_tik"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Server Aplikasi / Database"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Tipe / Level Hak Akses <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="aksesTikBlocks.{{ $idx }}.tipe_akses"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Database Administrator (DBA)"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-4">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Keterangan Penggunaan Saat Darurat</label>
                                            <input type="text"
                                                   wire:model="aksesTikBlocks.{{ $idx }}.komentar"
                                                   @disabled(!$isEditable)
                                                   placeholder="Kegunaan akses saat pemulihan..."
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-1 flex justify-end pt-6">
                                            @if ($isEditable)
                                                <button type="button"
                                                        wire:click="removeAksesTikRow({{ $idx }})"
                                                        class="text-xs text-rose-600 hover:text-rose-700 font-medium cursor-pointer">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($isEditable)
                            <div class="pt-4 border-t border-border flex justify-end">
                                <button type="button"
                                        wire:click="saveAksesTik"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                                    Simpan Formulir 8.4
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                {{-- FORMULIR 8.1, 8.2, 8.3, 8.5: SUMBER DAYA --}}
                <div class="bg-surface border border-border rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-6 py-4 border-b border-border bg-surface-soft/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-text-strong">{{ $kategoriSdLabels[$activeSdSubTab] ?? 'Kebutuhan Sumber Daya' }}</h2>
                            <p class="text-xs text-muted mt-0.5">
                                Sebutkan sumber daya minimum yang wajib tersedia agar layanan darurat dapat berjalan, beserta cara mengatasinya jika sumber daya tersebut ikut terdampak.
                            </p>
                        </div>
                        @if ($isEditable)
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button"
                                        wire:click="loadTemplateSumberDaya('{{ $activeSdSubTab }}')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                                    Muat Contoh Kebutuhan Standar
                                </button>
                                <button type="button"
                                        wire:click="addSumberDayaRow('{{ $activeSdSubTab }}')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent hover:text-accent transition cursor-pointer">
                                    + Tambah Baris
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="p-6 space-y-4">
                        @php
                            $sdRows = $sumberDayaBlocks[$activeSdSubTab] ?? [];
                        @endphp

                        @if (empty($sdRows))
                            <div class="text-center py-8 px-4 rounded-xl border border-dashed border-border bg-surface-soft/40">
                                <p class="text-xs font-semibold text-text-strong">Belum ada daftar sumber daya pada kategori ini</p>
                                <p class="text-xs text-muted mt-1">Klik <strong>"Muat Contoh Kebutuhan Standar"</strong> di kanan atas untuk mengisi referensi standar OPD.</p>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($sdRows as $idx => $sd)
                                    <div wire:key="sd-{{ $activeSdSubTab }}-{{ $sd['uid'] ?? ($sd['id'] ?? $idx) }}" class="p-4 rounded-xl border border-border bg-surface-soft/30 grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                                        <div class="md:col-span-3">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Nama Sumber Daya <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="sumberDayaBlocks.{{ $activeSdSubTab }}.{{ $idx }}.nama_sumber_daya"
                                                   @disabled(!$isEditable)
                                                   placeholder="Nama personel / alat / sistem"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Jumlah Minimum <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="sumberDayaBlocks.{{ $activeSdSubTab }}.{{ $idx }}.kuantitas"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: 2 orang / 1 unit"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Sumber Penyedia <span class="text-rose-500">*</span></label>
                                            <input type="text"
                                                   wire:model="sumberDayaBlocks.{{ $activeSdSubTab }}.{{ $idx }}.sumber_penyedia"
                                                   @disabled(!$isEditable)
                                                   placeholder="Contoh: Internal OPD / Diskominfo"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="block text-[11px] font-semibold text-text-strong mb-1">Strategi Cadangan / Mitigasi</label>
                                            <input type="text"
                                                   wire:model="sumberDayaBlocks.{{ $activeSdSubTab }}.{{ $idx }}.strategi_mitigasi"
                                                   @disabled(!$isEditable)
                                                   placeholder="Apa cadangannya jika tidak tersedia?"
                                                   class="w-full rounded-lg border border-border bg-field px-3 py-1.5 text-xs text-text-strong">
                                        </div>
                                        <div class="md:col-span-1 flex justify-end pt-6">
                                            @if ($isEditable)
                                                <button type="button"
                                                        wire:click="removeSumberDayaRow('{{ $activeSdSubTab }}', {{ $idx }})"
                                                        class="text-xs text-rose-600 hover:text-rose-700 font-medium cursor-pointer">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($isEditable)
                            <div class="pt-4 border-t border-border flex items-center justify-between">
                                <button type="button"
                                        wire:click="setTab('komunikasi')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text hover:text-accent transition cursor-pointer">
                                    ← Kembali ke Langkah 3
                                </button>
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            wire:click="saveSumberDaya('{{ $activeSdSubTab }}')"
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition cursor-pointer">
                                        Simpan {{ $sdSubTabs[$activeSdSubTab]['code'] ?? 'Sumber Daya' }}
                                    </button>
                                    <button type="button"
                                            wire:click="saveAndGoToKritikalitas"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition cursor-pointer">
                                        Selesai Aspek 1 → Lanjut ke BIA 1.0
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
