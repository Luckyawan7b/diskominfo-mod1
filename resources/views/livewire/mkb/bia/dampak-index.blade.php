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
                <a href="{{ route('konteks-mkb.form', $konteks) }}" class="hover:text-accent transition font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Ringkasan Konteks MKB ({{ $konteks->tahun_penilaian }})
                </a>
                <span>/</span>
                <span class="text-text font-semibold">Aspek 2B: Analisis Dampak Bisnis (BIA 1.1)</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                Formulir 10 — Analisis Dampak Bisnis / BIA 1.1
            </h1>
            <p class="text-xs text-muted mt-1">
                Identifikasi potensi gangguan pada layanan Anda, tentukan batas waktu toleransi mati (<abbr title="Maximum Tolerable Period of Disruption">MTPD</abbr>) dan target waktu pulih (<abbr title="Recovery Time Objective">RTO</abbr>), serta rancang skenario penanganannya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($isEditable)
                <button type="button"
                        wire:click="$set('showTemplateModal', true)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Pilih dari 8 Contoh Gangguan OPD
                </button>
                <a href="{{ route('mkb.dampak.create', $konteks) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition">
                    + Buat Skenario Gangguan Baru
                </a>
            @endif
            <a href="{{ route('mkb.strategi.form', $konteks) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition">
                Lanjut ke Aspek 3 (Strategi / Form 11) →
            </a>
        </div>
    </div>

    {{-- Kamus Singkat Istilah BIA 1.1 untuk User Awam --}}
    <div class="mb-6 bg-blue-50/70 dark:bg-blue-950/25 border border-blue-200/80 dark:border-blue-800/50 rounded-xl p-4">
        <h2 class="text-xs font-bold text-text-strong mb-2">Kamus Singkat Istilah Target Pemulihan (Tidak Perlu Dihafal):</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-[11px]">
            <div class="p-2.5 rounded-lg bg-surface border border-border">
                <span class="font-extrabold text-rose-600 dark:text-rose-400">1. MTPD (Batas Maksimal Mati)</span>
                <p class="text-muted mt-0.5">Paling lama layanan boleh terhenti sebelum menimbulkan masalah besar/komplain parah (Contoh: <strong>8 jam</strong>).</p>
            </div>
            <div class="p-2.5 rounded-lg bg-surface border border-border">
                <span class="font-extrabold text-amber-600 dark:text-amber-400">2. RTO (Target Waktu Pulih)</span>
                <p class="text-muted mt-0.5">Target waktu maksimal bagi tim untuk menghidupkan kembali layanan — harus lebih cepat dari MTPD (Contoh: <strong>4 jam</strong>).</p>
            </div>
            <div class="p-2.5 rounded-lg bg-surface border border-border">
                <span class="font-extrabold text-blue-600 dark:text-blue-400">3. RPO (Batas Toleransi Data Hilang)</span>
                <p class="text-muted mt-0.5">Seberapa sering data wajib di-backup agar jika rusak tidak banyak input ulang (Contoh: <strong>1 jam terakhir</strong>).</p>
            </div>
            <div class="p-2.5 rounded-lg bg-surface border border-border">
                <span class="font-extrabold text-emerald-600 dark:text-emerald-400">4. MBCO (Kapasitas Darurat Minimum)</span>
                <p class="text-muted mt-0.5">Target minimal pelayanan yang tetap harus jalan saat masa darurat (Contoh: <strong>Minimal 50% permohonan terlayani manual</strong>).</p>
            </div>
        </div>
    </div>

    {{-- Daftar Skenario Gangguan (Formulir 10) --}}
    @if ($items->isEmpty())
        <div class="bg-surface border border-dashed border-border rounded-xl p-10 text-center">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-text-strong">Belum Ada Skenario Analisis Dampak Bisnis (Formulir 10)</h3>
            <p class="text-xs text-muted mt-1 max-w-lg mx-auto">
                Untuk memudahkan Bapak/Ibu, kami menyediakan <strong>8 Skenario Gangguan Standar Perangkat Daerah</strong> (mulai dari internet putus, server gagal, database rusak, hingga serangan siber) yang sudah dilengkapi contoh MTPD, RTO, RPO, dan skenario pemulihannya.
            </p>
            @if ($isEditable)
                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                    <button type="button"
                            wire:click="$set('showTemplateModal', true)"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white shadow-xs transition cursor-pointer">
                        Pilih dari 8 Contoh Gangguan OPD
                    </button>
                    <a href="{{ route('mkb.dampak.create', $konteks) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-xs font-semibold bg-surface border border-border text-text-strong hover:border-accent transition">
                        + Tulis Skenario Sendiri dari Nol
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 gap-4">
            @foreach ($items as $item)
                @php
                    $dampakBadge = match ($item->kategori_dampak) {
                        'Sangat Tinggi' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
                        'Tinggi'        => 'bg-orange-100 text-orange-700 border-orange-200 dark:bg-orange-950/60 dark:text-orange-300 dark:border-orange-800',
                        'Menengah'      => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                        default         => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-700',
                    };
                @endphp
                <div wire:key="dampak-card-{{ $item->id }}" class="bg-surface border border-border rounded-xl p-5 shadow-2xs hover:border-accent/40 transition">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-2 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-primary text-white">
                                    Prioritas #{{ $item->prioritas_pemulihan ?? $item->urutan }}
                                </span>
                                @if ($item->kategori_dampak)
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border {{ $dampakBadge }}">
                                        Dampak: {{ $item->kategori_dampak }}
                                    </span>
                                @endif
                                @if ($item->kategori_keberlangsungan)
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                        Pendekatan: {{ $item->kategori_keberlangsungan }}
                                    </span>
                                @endif
                                @if ($item->modul_terkait)
                                    <span class="text-xs text-muted">• Modul: <strong class="text-text">{{ $item->modul_terkait }}</strong></span>
                                @endif
                            </div>

                            <h3 class="text-sm font-bold text-text-strong leading-snug">
                                {{ $item->potensi_insiden }}
                            </h3>

                            {{-- Metrik MTPD, RTO, RPO, MBCO --}}
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 pt-2">
                                <div class="p-2.5 rounded-lg bg-surface-soft border border-border">
                                    <span class="block text-[10px] font-bold uppercase text-muted">MTPD (Batas Mati)</span>
                                    <span class="text-xs font-bold text-text-strong">{{ $item->mtpd ?: '-' }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-surface-soft border border-border">
                                    <span class="block text-[10px] font-bold uppercase text-muted">RTO (Target Pulih)</span>
                                    <span class="text-xs font-bold text-text-strong">{{ $item->rto ?: '-' }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-surface-soft border border-border">
                                    <span class="block text-[10px] font-bold uppercase text-muted">RPO (Toleransi Data)</span>
                                    <span class="text-xs font-bold text-text-strong">{{ $item->rpo ?: '-' }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-surface-soft border border-border">
                                    <span class="block text-[10px] font-bold uppercase text-muted">Status Strategi (Form 11)</span>
                                    @if ($item->strategiPemulihan && filled($item->strategiPemulihan->langkah_pemulihan))
                                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">✓ Sudah Diisi</span>
                                    @else
                                        <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">Belum Diisi</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex lg:flex-col items-center lg:items-end justify-end gap-2 shrink-0">
                            <a href="{{ route('mkb.dampak.form', [$konteks, $item]) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text-strong hover:border-accent hover:text-accent transition">
                                {{ $isEditable ? 'Ubah / Lihat Detail' : 'Lihat Detail' }}
                            </a>
                            @if ($isEditable)
                                <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteDampak',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Skenario Gangguan',
                                            message: 'Apakah Anda yakin ingin menghapus skenario gangguan ini?',
                                            confirmText: 'Ya, Hapus',
                                            type: 'danger'
                                        })"
                                        class="text-xs text-rose-600 hover:text-rose-700 font-medium px-2 py-1 cursor-pointer">
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal Pustaka 8 Contoh Gangguan Standar OPD --}}
    @if ($showTemplateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-surface border border-border rounded-2xl shadow-2xl max-w-4xl w-full max-h-[85vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between bg-surface-soft">
                    <div>
                        <h3 class="text-sm font-bold text-text-strong">Pustaka 8 Contoh Skenario Gangguan Standar OPD</h3>
                        <p class="text-xs text-muted mt-0.5">
                            Pilih satu skenario untuk langsung mengeditnya, atau muat seluruh 8 skenario standar sekaligus.
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showTemplateModal', false)" class="text-muted hover:text-text-strong cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto space-y-3 flex-1">
                    @foreach ($templates as $tKey => $tpl)
                        <div class="p-4 rounded-xl border border-border bg-surface-soft/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-accent/40 transition">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-primary/10 text-primary">
                                        Prioritas #{{ $tpl['prioritas_pemulihan'] }} • {{ $tpl['kategori_keberlangsungan'] }}
                                    </span>
                                    <span class="text-xs font-bold text-text-strong">{{ $tpl['judul_singkat'] }}</span>
                                </div>
                                <p class="text-xs text-muted mt-1">{{ $tpl['potensi_insiden'] }}</p>
                                <p class="text-[11px] text-muted mt-1">
                                    MTPD: <strong>{{ $tpl['mtpd'] }}</strong> • RTO: <strong>{{ $tpl['rto'] }}</strong> • RPO: <strong>{{ $tpl['rpo'] }}</strong>
                                </p>
                            </div>
                            <button type="button"
                                    wire:click="createFromTemplate('{{ $tKey }}')"
                                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shrink-0 transition cursor-pointer">
                                Gunakan Skenario Ini →
                            </button>
                        </div>
                    @endforeach
                </div>

                <div class="px-6 py-3.5 border-t border-border bg-surface-soft flex items-center justify-between">
                    <button type="button"
                            wire:click="loadAllTemplates"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white transition cursor-pointer">
                        Muat Semua 8 Skenario Sekaligus
                    </button>
                    <button type="button"
                            wire:click="$set('showTemplateModal', false)"
                            class="px-4 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-text-strong cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
