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
                Daftar Konteks Risiko
                @if($activeLayanan)
                    <span class="text-muted font-medium text-lg border-l border-border pl-2 ml-1">{{ $activeLayanan->nama_layanan }}</span>
                @endif
            </h1>
            <p class="text-sm text-muted mt-1">Kelola dokumen manajemen risiko SPBE per tahun penilaian dan pelaksanaan</p>
        </div>

        @if(auth()->user()->isOperator())
            <button wire:click="$set('showCreateModal', true)" id="mr-buat-konteks"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat Konteks Baru
            </button>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
        <div class="mb-6 rounded-lg bg-info/10 border border-info/20 px-4 py-3 text-sm text-info">
            Anda melihat daftar dokumen Manajemen Risiko ini dalam mode <strong>read-only</strong>.
        </div>
    @endif

    {{-- Banner Edukasi Singkat --}}
    <div class="mb-6 rounded-xl border border-border bg-surface p-4 sm:p-5 flex flex-col sm:flex-row items-start gap-4">
        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </div>
        <div class="text-xs sm:text-sm text-text leading-relaxed">
            <p class="font-semibold text-text-strong mb-1">Panduan Singkat Pengisian Modul Manajemen Risiko (MR):</p>
            <p class="text-muted">
                Penyusunan dokumen dilakukan dalam <strong>3 Tahap (Formulir 0.0 s/d 3.1)</strong>:
                <span class="text-text font-medium">(1) Penetapan Konteks, Selera Risiko, Sasaran UPR &amp; Struktur Pelaksana</span> &rarr;
                <span class="text-text font-medium">(2) Identifikasi, Analisis, Mitigasi Risiko &amp; Layanan Digital Prioritas</span> &rarr;
                <span class="text-text font-medium">(3) Visualisasi Peta Risiko 5&times;5 &amp; Pemantauan Realisasi Mitigasi</span>.
            </p>
        </div>
    </div>

    {{-- Filters --}}
    @if(auth()->user()->isAdmin() && $dinasList->isNotEmpty())
        <div class="flex flex-wrap gap-3 mb-6">
            <select wire:model.live="filterDinas" class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
                <option value="">Semua Perangkat Daerah</option>
                @foreach($dinasList as $dinas)
                    <option value="{{ $dinas }}">{{ $dinas }}</option>
                @endforeach
            </select>
        </div>
    @endif

    {{-- Table --}}
    @php
        $rmc = app(\App\Services\RiskMatrixCalculator::class);
    @endphp
    <div class="rounded-xl border border-border bg-surface overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-border">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Tahun</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Layanan &amp; UPR</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Perangkat Daerah</th>
                    <th class="text-center px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Selera Risiko</th>
                    <th class="text-center px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Sasaran &amp; Risiko</th>
                    <th class="text-right px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($konteks as $item)
                    @php
                        $seleraVal = (int) ($item->selera_risiko ?? 16);
                        $seleraLbl = $rmc->label($seleraVal);
                        $seleraCls = $rmc->colorClass($seleraLbl);
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors">
                        <td class="px-5 py-4">
                            <p class="text-text-strong font-bold">Penilaian {{ $item->tahun_penilaian }}</p>
                            <p class="text-xs text-muted mt-0.5">Pelaksanaan {{ $item->tahun_pelaksanaan ?? $item->tahun_penilaian }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="text-text-strong font-medium">{{ $item->layanan->nama_layanan ?? '-' }}</p>
                            @if($item->nama_upr)
                                <p class="text-xs text-muted mt-0.5">UPR: {{ $item->nama_upr }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-text">{{ $item->nama_instansi ?: ($item->layanan?->creator?->nama_dinas ?? '-') }}</td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-xs font-semibold {{ $seleraCls }}">
                                Skor {{ $seleraVal }} ({{ $seleraLbl }})
                            </span>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-surface-soft border border-border text-text text-xs font-medium">
                                {{ $item->sasaran_upr_count ?? 0 }} sasaran / {{ $item->risiko_count ?? 0 }} risiko
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center justify-end gap-2.5">
                                <a href="{{ route('export.mr', $item) }}"
                                   title="Export Excel Manajemen Risiko ({{ $item->tahun_penilaian }})"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-border bg-surface-soft hover:bg-border text-text text-xs font-medium transition-colors">
                                    <svg class="w-3.5 h-3.5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Excel
                                </a>
                                <a href="{{ route('konteks.form', $item) }}" class="inline-flex items-center gap-1 text-accent hover:text-primary text-sm font-semibold transition-colors">
                                    {{ $item->isEditableByOperator() && auth()->user()->isOperator() ? 'Buka & Isi' : 'Lihat' }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                                @if(auth()->user()->isOperator())
                                    <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteKonteks',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Konteks Manajemen Risiko',
                                            message: 'Pindahkan dokumen Konteks Manajemen Risiko tahun {{ $item->tahun_penilaian }} ke Tempat Sampah?',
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
                        <td colspan="6" class="px-5 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-muted mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <p class="text-text font-medium text-sm">Belum ada konteks manajemen risiko</p>
                                <p class="text-muted text-xs mt-1">Klik tombol "Buat Konteks Baru" di kanan atas untuk memulai.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Create Modal --}}
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data x-init="$el.querySelector('input')?.focus()">
            <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" wire:click="$set('showCreateModal', false)"></div>
            <div class="relative bg-surface border border-border rounded-2xl shadow-2xl w-full max-w-md p-6">
                <h3 class="text-lg font-semibold text-text-strong mb-4">Buat Konteks Baru</h3>
                <form wire:submit="createKonteks">
                    @if(auth()->user()->isAdmin())
                        <label class="block text-sm font-medium text-text mb-1.5">Nama Instansi</label>
                        <input wire:model="newNamaInstansi" type="text"
                            class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent">
                        @error('newNamaInstansi')
                            <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                        @enderror

                        <label class="block text-sm font-medium text-text mb-1.5 mt-4">Nama UPR (Opsional)</label>
                        <input wire:model="newNamaUpr" type="text"
                            class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent">
                        @error('newNamaUpr')
                            <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                        @enderror
                        
                        <div class="mb-4"></div>
                    @endif

                    <label class="block text-sm font-medium text-text mb-1.5">Tahun Penilaian</label>
                    <input wire:model="newTahun" type="number" min="2020" max="2099"
                        class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent">
                    @error('newTahun')
                        <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                    @enderror

                    <label class="block text-sm font-medium text-text mb-1.5 mt-4">Tahun Pelaksanaan</label>
                    <input wire:model="newTahunPelaksanaan" type="number" min="2020" max="2099"
                        class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent">
                    <p class="mt-1.5 text-xs text-muted">Diisi dengan tahun program/layanan yang akan dilaksanakan, bisa berbeda dari Tahun Penilaian di atas.</p>
                    @error('newTahunPelaksanaan')
                        <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                    @enderror

                    @if($previousKonteksOptions && $previousKonteksOptions->isNotEmpty())
                        <label class="block text-sm font-medium text-text mb-1.5 mt-4">Salin Data (Opsional)</label>
                        <select wire:model="duplicateFromId" class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent">
                            <option value="">-- Jangan Salin Apa Pun --</option>
                            @foreach($previousKonteksOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->nama_upr }} — Penilaian {{ $opt->tahun_penilaian }} / Pelaksanaan {{ $opt->tahun_pelaksanaan }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1.5 text-xs text-muted">Salin identitas, Sasaran UPR &amp; Struktur Pelaksana dari konteks lain. Daftar risiko TIDAK ikut disalin.</p>
                    @endif

                    <div class="flex gap-3 mt-6">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="flex-1 rounded-lg border border-border px-4 py-2.5 text-sm text-muted hover:bg-surface-soft transition-colors cursor-pointer">Batal</button>
                        <button type="submit" class="flex-1 rounded-lg bg-primary hover:bg-primary-dark px-4 py-2.5 text-sm font-semibold text-white shadow-lg transition-all cursor-pointer">Buat</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
