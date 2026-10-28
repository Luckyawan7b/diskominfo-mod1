<div class="py-10 sm:py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header + Horizontal Tabs (GitHub Repo Style) --}}
        @include('livewire.layanan.partials.layanan-header-tabs', [
            'layanan'          => $layanan,
            'activeMainTab'    => 'pengaturan',
            'subtitle'         => 'Kelola konfigurasi layanan, tinjau data 5 modul, dan pengaturan penghapusan',
            'filledModulCount' => $ringkasan['jumlah_modul_terisi'],
            'totalModulCount'  => $ringkasan['total_modul'],
        ])

        {{-- GitHub Settings Layout: Sidebar + Content --}}
        <div x-data="{ activeTab: 'umum' }" class="flex flex-col lg:flex-row gap-6">

            {{-- Sidebar Navigation --}}
            <div class="w-full lg:w-64 shrink-0">
                <nav class="flex flex-col gap-1 sticky top-6">
                    <button
                        type="button"
                        @click="activeTab = 'umum'"
                        :class="{
                            'bg-primary/10 text-primary border-primary/50 font-semibold': activeTab === 'umum',
                            'text-muted hover:bg-surface-soft border-transparent hover:text-text font-medium': activeTab !== 'umum'
                        }"
                        class="flex items-center gap-2.5 text-left px-4 py-3 rounded-lg border text-sm transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span>Umum</span>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'data_modul'"
                        :class="{
                            'bg-primary/10 text-primary border-primary/50 font-semibold': activeTab === 'data_modul',
                            'text-muted hover:bg-surface-soft border-transparent hover:text-text font-medium': activeTab !== 'data_modul'
                        }"
                        class="flex items-center justify-between text-left px-4 py-3 rounded-lg border text-sm transition-colors cursor-pointer"
                    >
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                            </svg>
                            <span>Data 5 Modul</span>
                        </span>
                        <span class="px-2 py-0.5 text-xs rounded-full bg-surface-soft text-muted border border-border">
                            {{ $ringkasan['total_item'] }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'zona_bahaya'"
                        :class="{
                            'bg-danger/10 text-danger border-danger/40 font-semibold': activeTab === 'zona_bahaya',
                            'text-danger/80 hover:bg-danger/5 border-transparent hover:text-danger font-medium': activeTab !== 'zona_bahaya'
                        }"
                        class="flex items-center gap-2.5 text-left px-4 py-3 rounded-lg border text-sm transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Zona Berbahaya</span>
                    </button>
                </nav>
            </div>

            {{-- Content Area --}}
            <div class="flex-1 min-w-0">

                {{-- TAB 1: UMUM --}}
                <div x-show="activeTab === 'umum'" class="space-y-6">
                    {{-- Ringkasan Identitas & Link Edit Lengkap --}}
                    <div class="rounded-xl border border-border bg-surface p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-border pb-4 mb-5">
                            <div>
                                <h2 class="text-lg font-bold text-text-strong">Identitas & Deskripsi Layanan</h2>
                                <p class="text-xs text-muted mt-0.5">Informasi dasar katalog layanan SPBE (27 atribut lengkap).</p>
                            </div>
                            <a href="{{ route('layanan.edit', $layanan) }}"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-border bg-surface-soft hover:border-border-strong text-sm font-medium text-text transition-colors shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                Edit Deskripsi Layanan
                            </a>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                            <div>
                                <dt class="text-xs text-muted uppercase tracking-wider">Nama Layanan</dt>
                                <dd class="font-semibold text-text-strong mt-1">{{ $layanan->nama_layanan }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted uppercase tracking-wider">Bidang / Bagian</dt>
                                <dd class="text-text mt-1">{{ $layanan->bidang_bagian ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted uppercase tracking-wider">Unit Pelaksana</dt>
                                <dd class="text-text mt-1">{{ $layanan->unit_pelaksana ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted uppercase tracking-wider">Target Pengguna</dt>
                                <dd class="text-text mt-1 capitalize">{{ $layanan->target_pengguna ?: '-' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-muted uppercase tracking-wider">Deskripsi Singkat</dt>
                                <dd class="text-text mt-1 leading-relaxed">{{ $layanan->deskripsi_layanan ?: 'Belum ada deskripsi layanan.' }}</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Pengaturan Cepat Status & Prioritas --}}
                    <div class="rounded-xl border border-border bg-surface p-6">
                        <h2 class="text-lg font-bold text-text-strong border-b border-border pb-3 mb-5">Pengaturan Cepat Operasional</h2>

                        <form wire:submit="simpanPengaturanUmum" class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label for="status_layanan_select" class="block text-sm font-semibold text-text mb-1.5">Status Layanan</label>
                                    <select id="status_layanan_select" wire:model="status_layanan" class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent">
                                        <option value="berjalan">Berjalan</option>
                                        <option value="direncanakan">Direncanakan</option>
                                        <option value="dihentikan">Dihentikan</option>
                                    </select>
                                    @error('status_layanan') <span class="text-xs text-danger mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-text mb-1.5">Penanda Prioritas</label>
                                    <label class="flex items-center gap-2.5 mt-2.5 cursor-pointer">
                                        <input wire:model="is_prioritas" type="checkbox" class="w-5 h-5 rounded border-border bg-field text-accent focus:ring-accent focus:ring-offset-surface">
                                        <span class="text-sm text-text">Tandai sebagai Layanan Prioritas</span>
                                    </label>
                                </div>
                            </div>

                            <div class="pt-2 flex justify-end">
                                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white transition-colors cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Simpan Pengaturan Umum
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- TAB 2: DATA 5 MODUL --}}
                <div x-show="activeTab === 'data_modul'" style="display: none;" class="space-y-6">
                    <div class="rounded-xl border border-border bg-surface p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-border pb-4 mb-5">
                            <div>
                                <h2 class="text-lg font-bold text-text-strong">Ringkasan Data 5 Modul</h2>
                                <p class="text-xs text-muted mt-0.5">
                                    Rekapitulasi dokumen dan transaksi yang tersimpan pada layanan ini di seluruh modul SPBE.
                                </p>
                            </div>
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-surface-soft border border-border text-xs font-medium text-text">
                                <span>Total Data: <strong class="text-text-strong">{{ $ringkasan['total_item'] }}</strong> item</span>
                                <span class="text-border-strong">•</span>
                                <span>Modul Terisi: <strong class="text-primary">{{ $ringkasan['jumlah_modul_terisi'] }}/{{ $ringkasan['total_modul'] }}</strong></span>
                            </div>
                        </div>

                        <div class="space-y-4">
                            @foreach($ringkasan['modul'] as $key => $infoModul)
                                <div class="rounded-xl border {{ $infoModul['terisi'] ? 'border-primary/30 bg-primary/5' : 'border-border bg-surface-soft/50' }} p-4">
                                    <div class="flex items-center justify-between gap-3 mb-3">
                                        <div class="flex items-center gap-2.5">
                                            <span class="px-2 py-0.5 rounded text-xs font-mono font-bold {{ $infoModul['terisi'] ? 'bg-primary text-white' : 'bg-surface text-muted border border-border' }}">
                                                {{ $infoModul['kode'] }}
                                            </span>
                                            <h3 class="font-semibold text-text-strong text-sm">{{ $infoModul['nama'] }}</h3>
                                        </div>
                                        @if(! $infoModul['aktif'])
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-surface text-muted border border-border">
                                                Segera Hadir
                                            </span>
                                        @elseif($infoModul['terisi'])
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-bg text-success border border-success/20">
                                                {{ $infoModul['total'] }} Data Tersimpan
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface text-muted border border-border">
                                                Kosong (0 Data)
                                            </span>
                                        @endif
                                    </div>

                                    @if($infoModul['aktif'])
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-border/60">
                                            @foreach($infoModul['rincian'] as $subKey => $jumlah)
                                                <div class="rounded-lg bg-surface p-2.5 border border-border/60">
                                                    <div class="text-xs text-muted">{{ $infoModul['label_rincian'][$subKey] ?? $subKey }}</div>
                                                    <div class="text-base font-bold {{ $jumlah > 0 ? 'text-text-strong' : 'text-muted' }} mt-0.5">
                                                        {{ $jumlah }}
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-muted">Modul ini belum diaktifkan pada sistem saat ini.</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- TAB 3: ZONA BERBAHAYA --}}
                <div x-show="activeTab === 'zona_bahaya'" style="display: none;" class="space-y-6">
                    <div class="rounded-xl border border-danger/40 bg-surface overflow-hidden">
                        <div class="bg-danger/10 border-b border-danger/30 px-6 py-4">
                            <h2 class="text-base font-bold text-danger flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                Zona Berbahaya (Danger Zone)
                            </h2>
                            <p class="text-xs text-muted mt-1">
                                Tindakan di bawah ini memengaruhi status operasional dan visibilitas layanan beserta seluruh data 5 modul di dalamnya.
                            </p>
                        </div>

                        <div class="divide-y divide-border">
                            {{-- Aksi 1: Hentikan / Aktifkan Kembali Layanan --}}
                            <div class="p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="space-y-1">
                                    <h3 class="text-sm font-semibold text-text-strong">
                                        {{ $layanan->status_layanan === 'dihentikan' ? 'Aktifkan Kembali Layanan Ini' : 'Hentikan Operasional Layanan' }}
                                    </h3>
                                    <p class="text-xs text-muted leading-relaxed">
                                        @if($layanan->status_layanan === 'dihentikan')
                                            Layanan ini saat ini berstatus <strong>Dihentikan</strong>. Mengaktifkannya kembali akan mengubah status menjadi <strong>Berjalan</strong>.
                                        @else
                                            Ubah status layanan menjadi <strong>Dihentikan</strong> jika layanan sudah tidak beroperasi lagi, <strong>tanpa menghapus atau menyembunyikan</strong> histori data pada ke-5 modul.
                                        @endif
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <button
                                        type="button"
                                        wire:click="toggleHentikanLayanan"
                                        class="inline-flex items-center justify-center px-4 py-2 rounded-lg border text-sm font-semibold transition-colors cursor-pointer {{ $layanan->status_layanan === 'dihentikan' ? 'border-success/40 bg-success/10 text-success hover:bg-success/20' : 'border-warning/40 bg-warning/10 text-warning hover:bg-warning/20' }}"
                                    >
                                        {{ $layanan->status_layanan === 'dihentikan' ? 'Aktifkan Kembali' : 'Hentikan Layanan' }}
                                    </button>
                                </div>
                            </div>

                            {{-- Aksi 2: Hapus Layanan --}}
                            <div class="p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="space-y-1">
                                    <h3 class="text-sm font-semibold text-text-strong">Hapus Layanan Ini</h3>
                                    <p class="text-xs text-muted leading-relaxed">
                                        @if($ringkasan['kosong'])
                                            Layanan ini <strong>belum memiliki data</strong> pada ke-5 modul. Cocok dihapus jika terjadi kesalahan saat menambahkan layanan baru.
                                        @else
                                            Layanan ini sudah memiliki <strong>{{ $ringkasan['total_item'] }} item data</strong> pada <strong>{{ $ringkasan['jumlah_modul_terisi'] }} modul</strong>. Menghapus layanan akan menyembunyikan layanan beserta seluruh data modulnya ke Tempat Sampah.
                                        @endif
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <button
                                        type="button"
                                        wire:click="bukaModalHapus"
                                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-danger hover:bg-danger/90 text-white text-sm font-semibold transition-colors cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Hapus Layanan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>

    {{-- MODAL KONFIRMASI HAPUS LAYANAN --}}
    @if($showDeleteModal)
        @php
            $modalData = !empty($ringkasanModal) ? $ringkasanModal : $ringkasan;
            $berisiData = ! $modalData['kosong'];
            $namaCocok = $konfirmasiNama === $layanan->nama_layanan;
            $bisaEksekusiHapus = $namaCocok && (! $berisiData || $pahamDampak);
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl border border-border bg-surface shadow-2xl overflow-hidden" @click.away="$wire.tutupModalHapus()">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-border bg-surface-soft">
                    <h3 class="text-base font-bold text-text-strong flex items-center gap-2">
                        <svg class="w-5 h-5 text-danger shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        Konfirmasi Penghapusan Layanan
                    </h3>
                    <button type="button" wire:click="tutupModalHapus" class="text-muted hover:text-text transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    @if(! $berisiData)
                        {{-- Kondisi 1: Layanan Kosong (Salah Input) --}}
                        <div class="rounded-xl border border-info/30 bg-info-bg/40 p-3.5 text-xs text-text leading-relaxed">
                            Layanan <strong class="text-text-strong">{{ $layanan->nama_layanan }}</strong> saat ini <strong>belum memiliki data</strong> di kelima modul manajemen. Anda dapat menghapusnya dengan aman.
                        </div>
                    @else
                        {{-- Kondisi 2: Layanan Sudah Berisi Data Modul --}}
                        <div class="rounded-xl border border-danger/40 bg-danger/10 p-4 space-y-2.5">
                            <p class="text-xs font-semibold text-danger">
                                Perhatian: Layanan ini sudah memiliki {{ $modalData['total_item'] }} data pada {{ $modalData['jumlah_modul_terisi'] }} modul!
                            </p>
                            <ul class="text-xs text-text space-y-1.5">
                                @foreach($modalData['modul'] as $m)
                                    @if($m['terisi'])
                                        <li class="flex items-start justify-between gap-2 border-b border-border/40 pb-1 last:border-0 last:pb-0">
                                            <span class="font-medium text-text-strong">{{ $m['kode'] }} — {{ $m['nama'] }}</span>
                                            <span class="text-muted text-right">
                                                @php
                                                    $butir = [];
                                                    foreach ($m['rincian'] as $k => $jml) {
                                                        if ($jml > 0) {
                                                            $butir[] = $jml . ' ' . ($m['label_rincian'][$k] ?? $k);
                                                        }
                                                    }
                                                @endphp
                                                {{ implode(', ', $butir) }}
                                            </span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                            <p class="text-[11px] text-muted pt-1">
                                Data di atas tidak langsung hilang permanen, melainkan ikut disembunyikan ke <strong>Tempat Sampah</strong> dan hanya dapat dipulihkan oleh Admin.
                            </p>
                        </div>

                        {{-- Opsi Alternatif: Hentikan Layanan --}}
                        @if($layanan->status_layanan !== 'dihentikan')
                            <div class="rounded-xl border border-warning/40 bg-warning/10 p-3.5 flex items-center justify-between gap-3">
                                <div class="text-xs text-text">
                                    <strong class="text-text-strong block">Ingin menyimpan histori tanpa menghapus?</strong>
                                    Ubah status menjadi <em>Dihentikan</em> agar seluruh data modul tetap dapat diakses.
                                </div>
                                <button
                                    type="button"
                                    wire:click="hentikanDariModal"
                                    class="shrink-0 px-3 py-1.5 rounded-lg bg-warning text-white text-xs font-semibold hover:opacity-90 transition-opacity cursor-pointer"
                                >
                                    Hentikan Saja
                                </button>
                            </div>
                        @endif
                    @endif

                    {{-- Input Ketik Ulang Nama Layanan --}}
                    <div>
                        <label for="input_konfirmasi_nama_layanan" class="block text-xs font-medium text-text mb-1.5">
                            Ketik ulang <strong class="text-text-strong select-all">{{ $layanan->nama_layanan }}</strong> untuk mengonfirmasi:
                        </label>
                        <input
                            id="input_konfirmasi_nama_layanan"
                            type="text"
                            wire:model.live="konfirmasiNama"
                            placeholder="{{ $layanan->nama_layanan }}"
                            class="w-full rounded-lg border border-border bg-field px-3.5 py-2 text-sm text-text focus:outline-none focus:ring-2 focus:ring-danger"
                        >
                        @error('konfirmasiNama')
                            <span class="text-xs text-danger mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Checkbox Paham Dampak (Wajib jika layanan berisi data) --}}
                    @if($berisiData)
                        <div class="pt-1">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model.live="pahamDampak"
                                    class="mt-0.5 w-4 h-4 rounded border-border bg-field text-danger focus:ring-danger"
                                >
                                <span class="text-xs text-text leading-relaxed">
                                    Saya memahami bahwa seluruh data modul pada layanan ini akan ikut disembunyikan dan pemulihan membutuhkan bantuan Admin.
                                </span>
                            </label>
                            @error('pahamDampak')
                                <span class="text-xs text-danger mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 border-t border-border bg-surface-soft flex items-center justify-end gap-3">
                    <button
                        type="button"
                        wire:click="tutupModalHapus"
                        class="px-4 py-2 rounded-lg border border-border text-sm font-medium text-text hover:bg-surface transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="hapus"
                        @disabled(! $bisaEksekusiHapus)
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-danger text-white text-sm font-semibold transition-all {{ $bisaEksekusiHapus ? 'hover:bg-danger/90 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Hapus Layanan Ini
                    </button>
                </div>

            </div>
        </div>
    @endif
</div>
