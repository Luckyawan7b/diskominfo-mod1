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
                <span class="text-text font-semibold">Aspek 4: Uji Coba & Evaluasi (Formulir 12 & 13)</span>
            </div>
            <h1 class="text-xl font-bold text-text-strong tracking-tight">
                Formulir 12 & 13 — Uji Coba Keberlangsungan & Evaluasi Pembelajaran
            </h1>
            <p class="text-xs text-muted mt-1">
                Dokumentasikan pelaksanaan simulasi/uji coba (BCP maupun DRP) beserta catatan pembelajaran dan rekomendasi tindak lanjutnya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('mkb.strategi.form', $konteks) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface border border-border text-text hover:text-accent transition">
                ← Aspek 3 (Strategi / Form 11)
            </a>
            @if ($isEditable)
                <a href="{{ route('mkb.uji-coba.create', $konteks) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-primary hover:bg-primary-dark text-white shadow-xs transition">
                    + Buat Skenario Uji Coba Baru
                </a>
            @endif
        </div>
    </div>

    {{-- Panel Cepat: Buat Otomatis dari Strategi Pemulihan (Formulir 11) --}}
    @if ($isEditable && $strategis->isNotEmpty())
        <div class="mb-6 bg-emerald-50/70 dark:bg-emerald-950/25 border border-emerald-200/80 dark:border-emerald-800/50 rounded-xl p-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                <div>
                    <h2 class="text-xs font-bold text-text-strong">⚡ Buat Cepat Skenario Uji Coba dari Strategi Formulir 11</h2>
                    <p class="text-[11px] text-muted mt-0.5">
                        Klik salah satu strategi di bawah ini untuk langsung membuat draf <strong>Formulir 12 (lengkap dengan 5 langkah tahapan uji coba standar)</strong> secara otomatis:
                    </p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @foreach ($strategis as $strat)
                    <div class="p-3 rounded-lg bg-surface border border-border flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="px-1.5 py-0.5 rounded-sm text-[10px] font-bold bg-primary/10 text-primary">
                                {{ $strat->kategori_pemulihan ?: 'BCP' }}
                            </span>
                            <p class="text-xs font-bold text-text-strong truncate mt-1">{{ $strat->jenis_kejadian }}</p>
                            <p class="text-[11px] text-muted truncate">RTO: {{ $strat->analisisDampak?->rto ?: '-' }}</p>
                        </div>
                        <button type="button"
                                wire:click="generateFromStrategi({{ $strat->id }})"
                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shrink-0 transition cursor-pointer">
                            + Buat Uji Coba
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Daftar Skenario Uji Coba --}}
    @if ($items->isEmpty())
        <div class="bg-surface border border-dashed border-border rounded-xl p-10 text-center">
            <h3 class="text-sm font-bold text-text-strong">Belum Ada Skenario Uji Coba (Formulir 12 & 13)</h3>
            <p class="text-xs text-muted mt-1 max-w-md mx-auto">
                Gunakan tombol cepat di atas untuk menurunkan skenario uji coba dari Strategi Pemulihan (Formulir 11), atau klik <strong>"+ Buat Skenario Uji Coba Baru"</strong>.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4">
            @foreach ($items as $item)
                <div wire:key="ujicoba-card-{{ $item->id }}" class="bg-surface border border-border rounded-xl p-5 shadow-2xs hover:border-accent/40 transition">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-2 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-primary text-white">
                                    {{ $item->kode_referensi }}
                                </span>
                                @if ($item->jenis_uji)
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                        {{ $item->jenis_uji }}
                                    </span>
                                @endif
                                @if ($item->tanggal_uji)
                                    <span class="text-xs text-muted">• Tanggal Uji: <strong class="text-text">{{ $item->tanggal_uji->format('d/m/Y') }}</strong></span>
                                @endif
                                <span class="text-xs text-muted">• Target RTO: <strong class="text-text">{{ $item->target_rto ?: '-' }}</strong></span>
                            </div>

                            <h3 class="text-sm font-bold text-text-strong">
                                {{ $item->judul_skenario }}
                            </h3>
                            <p class="text-xs text-muted line-clamp-2">
                                <strong>Insiden Diuji:</strong> {{ $item->daftar_insiden }}
                            </p>

                            <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                                <span class="px-2.5 py-1 rounded-lg bg-surface-soft border border-border text-text">
                                    Formulir 12: <strong>{{ $item->langkah_count }} Langkah Tahapan</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-surface-soft border border-border text-text">
                                    Formulir 13:
                                    @if ($item->evaluasi_count > 0)
                                        <strong class="text-emerald-600 dark:text-emerald-400">✓ {{ $item->evaluasi_count }} Evaluasi & Tindak Lanjut</strong>
                                    @else
                                        <strong class="text-amber-600 dark:text-amber-400">Belum Ada Evaluasi</strong>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex lg:flex-col items-center lg:items-end justify-end gap-2 shrink-0">
                            <a href="{{ route('mkb.uji-coba.form', [$konteks, $item]) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-soft border border-border text-text-strong hover:border-accent hover:text-accent transition">
                                {{ $isEditable ? 'Buka Formulir 12 & 13' : 'Lihat Detail' }}
                            </a>
                            @if ($isEditable)
                                <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteUjiCoba',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Skenario Uji Coba',
                                            message: 'Apakah Anda yakin ingin menghapus skenario uji coba ini?',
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
</div>
