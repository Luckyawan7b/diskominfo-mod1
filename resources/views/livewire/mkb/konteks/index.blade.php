<div>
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

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-text-strong flex items-center gap-2">
                Manajemen Keberlangsungan Layanan (BCP / DRP)
                @if($activeLayanan)
                    <span class="text-muted font-medium text-lg border-l border-border pl-2 ml-1">{{ $activeLayanan->nama_layanan }}</span>
                @endif
            </h1>
            <p class="text-sm text-muted mt-1">
                Rencana kesiapsiagaan agar layanan tetap berjalan saat terjadi gangguan (BCP) dan sistem cepat pulih saat terjadi bencana teknis (DRP).
            </p>
        </div>

        @if(auth()->user()->isOperator())
            <button wire:click="$set('showCreateModal', true)" id="mkb-buat-konteks"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat Dokumen MKB Baru
            </button>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
        <div class="mb-6 rounded-lg bg-info/10 border border-info/20 px-4 py-3 text-sm text-info">
            Anda melihat daftar dokumen MKB (BCP/DRP) ini dalam mode <strong>read-only</strong>.
        </div>
    @endif

    {{-- Banner Edukasi Singkat untuk Pengguna Awam --}}
    <div class="mb-6 rounded-xl border border-border bg-surface p-4 sm:p-5 flex flex-col sm:flex-row items-start gap-4">
        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="text-xs sm:text-sm text-text leading-relaxed">
            <p class="font-semibold text-text-strong mb-1">Panduan Singkat Pengisian Modul Keberlangsungan (MKB):</p>
            <p class="text-muted">
                Penyusunan dokumen dilakukan dalam <strong>4 Aspek (8 Langkah Mudah)</strong>:
                <span class="text-text font-medium">(1) Penetapan Konteks, Tim, Komunikasi & Sumber Daya</span> &rarr;
                <span class="text-text font-medium">(2) Analisis Dampak Gangguan (BIA)</span> &rarr;
                <span class="text-text font-medium">(3) Strategi Langkah Pemulihan</span> &rarr;
                <span class="text-text font-medium">(4) Simulasi Uji Coba & Evaluasi</span>.
                Data dasar layanan akan terisi otomatis saat Anda membuat dokumen baru.
            </p>
        </div>
    </div>

    {{-- Tabel Konteks --}}
    <div class="rounded-xl border border-border bg-surface overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-border">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Tahun</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Layanan Prioritas</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Perangkat Daerah</th>
                    <th class="text-center px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Kesimpulan BIA</th>
                    <th class="text-center px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Gangguan & Strategi</th>
                    <th class="text-center px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Uji Coba</th>
                    <th class="text-right px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($konteks as $item)
                    @php
                        $kesimpulan = $item->kritikalitas?->kesimpulan;
                        $badgeClass = match($kesimpulan) {
                            'DRP' => 'bg-danger/15 text-danger border-danger/30',
                            'BCP' => 'bg-warning/15 text-warning border-warning/30',
                            'NON BCP/DRP' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                            default => 'bg-surface-soft text-muted border-border',
                        };
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors">
                        <td class="px-5 py-4 text-text-strong font-bold">{{ $item->tahun_penilaian }}</td>
                        <td class="px-5 py-4">
                            <p class="text-text-strong font-medium">{{ $item->nama_layanan_prioritas ?: ($item->layanan->nama_layanan ?? '-') }}</p>
                            @if($item->id_layanan_prioritas)
                                <p class="text-xs font-mono text-muted mt-0.5">{{ $item->id_layanan_prioritas }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-text">{{ $item->nama_instansi ?: ($item->layanan?->creator?->nama_dinas ?? '-') }}</td>
                        <td class="px-5 py-4 text-center">
                            @if($kesimpulan)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-xs font-semibold {{ $badgeClass }}">
                                    {{ $kesimpulan }} ({{ number_format((float) $item->kritikalitas->persentase_nilai, 1) }}%)
                                </span>
                            @else
                                <span class="text-xs text-muted italic">Belum dinilai</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-surface-soft border border-border text-text text-xs font-medium">
                                {{ $item->analisis_dampak_count }} insiden / {{ $item->strategi_pemulihan_count }} strategi
                            </span>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-surface-soft text-text text-sm font-medium">
                                {{ $item->uji_coba_count }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-2.5 justify-end">
                                <a href="{{ route('export.mkb', $item) }}"
                                   title="Export Excel Manajemen Keberlangsungan ({{ $item->tahun_penilaian }})"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-border bg-surface-soft hover:bg-border text-text text-xs font-medium transition-colors">
                                    <svg class="w-3.5 h-3.5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Excel
                                </a>
                                <a href="{{ route('konteks-mkb.form', $item) }}"
                                   class="inline-flex items-center gap-1 text-accent hover:text-primary text-sm font-semibold transition-colors">
                                    {{ $item->isEditableByOperator() && auth()->user()->isOperator() ? 'Buka & Isi' : 'Lihat' }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                                @if(auth()->user()->isOperator())
                                    <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteKonteks',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Dokumen MKB',
                                            message: 'Pindahkan dokumen MKB tahun {{ $item->tahun_penilaian }} ke Tempat Sampah?',
                                            confirmText: 'Ya, Hapus',
                                            type: 'danger'
                                        })"
                                        class="text-xs text-danger hover:underline cursor-pointer">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-muted mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <p class="text-text font-medium text-sm">Belum ada dokumen Manajemen Keberlangsungan (BCP/DRP)</p>
                                <p class="text-muted text-xs mt-1">Klik tombol "Buat Dokumen MKB Baru" di kanan atas untuk memulai.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Buat Konteks Baru --}}
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data x-init="$el.querySelector('input')?.focus()">
            <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" wire:click="$set('showCreateModal', false)"></div>
            <div class="relative bg-surface border border-border rounded-2xl shadow-2xl w-full max-w-md p-6">
                <h3 class="text-lg font-semibold text-text-strong mb-2">Buat Dokumen MKB (BCP/DRP) Baru</h3>
                <p class="text-xs text-muted mb-4">
                    Identitas layanan, nama instansi, dan deskripsi layanan akan diisi otomatis dari data layanan <strong>{{ $activeLayanan?->nama_layanan }}</strong>.
                </p>
                <form wire:submit="createKonteks">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text mb-1.5">Tahun Penilaian <span class="text-danger">*</span></label>
                            <input wire:model="newTahun" type="number" min="2020" max="2099" id="mkb-new-tahun"
                                class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent">
                            @error('newTahun')
                                <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex gap-3 mt-6">
                        <button type="button" wire:click="$set('showCreateModal', false)"
                            class="flex-1 rounded-lg border border-border px-4 py-2.5 text-sm text-muted hover:bg-surface-soft transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="flex-1 rounded-lg bg-primary hover:bg-primary-dark px-4 py-2.5 text-sm font-semibold text-white shadow-lg transition-all cursor-pointer">
                            Buat & Mulai Isi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
