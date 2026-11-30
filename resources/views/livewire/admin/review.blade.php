<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-text-strong">Monitoring Layanan</h1>
            <p class="text-sm text-muted mt-1">Pantau status pengisian 5 modul manajemen layanan (MR, MPN, MPR, MKB, MRP) dari seluruh OPD</p>
        </div>
        <div class="flex items-center gap-2 rounded-xl border border-border bg-surface px-3 py-2 shrink-0 self-start sm:self-auto">
            <label for="admin-tahun-select" class="text-xs font-medium text-muted whitespace-nowrap">Tahun Penilaian:</label>
            <select
                id="admin-tahun-select"
                wire:model.live="filterTahun"
                aria-label="Filter tahun penilaian"
                class="bg-transparent text-sm font-semibold text-text-strong focus:outline-none cursor-pointer pr-1"
            >
                @foreach($daftarTahun as $th)
                    <option value="{{ $th }}" class="bg-surface text-text">{{ $th }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- KPI Ringkasan Kepatuhan Tahun Terpilih (Layanan Berjalan) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        <div class="rounded-xl border border-border bg-surface p-4">
            <p class="text-xs font-medium text-muted">Layanan Wajib (Berjalan)</p>
            <p class="text-2xl font-bold text-text-strong mt-1 tabular-nums">{{ $kpi['total_layanan_wajib'] }}</p>
            <p class="text-[11px] text-muted mt-0.5">Tahun penilaian {{ $tahunAktif }}</p>
        </div>
        <div class="rounded-xl border border-success/30 bg-success-bg/60 p-4">
            <p class="text-xs font-medium text-success">Lengkap 5/5 Modul</p>
            <p class="text-2xl font-bold text-success mt-1 tabular-nums">{{ $kpi['total_lengkap'] }}</p>
            <p class="text-[11px] text-muted mt-0.5">Memenuhi seluruh tahapan</p>
        </div>
        <div class="rounded-xl border border-warning/30 bg-warning-bg/60 p-4">
            <p class="text-xs font-medium text-warning">Sedang Diisi</p>
            <p class="text-2xl font-bold text-warning mt-1 tabular-nums">{{ $kpi['total_sebagian'] }}</p>
            <p class="text-[11px] text-muted mt-0.5">Sebagian modul/tahap terisi</p>
        </div>
        <div class="rounded-xl border border-danger/30 bg-danger-bg/60 p-4">
            <p class="text-xs font-medium text-danger">Belum Mulai</p>
            <p class="text-2xl font-bold text-danger mt-1 tabular-nums">{{ $kpi['total_belum_mulai'] }}</p>
            <p class="text-[11px] text-muted mt-0.5">Belum ada konteks {{ $tahunAktif }}</p>
        </div>
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-col lg:flex-row gap-3 mb-5">
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari layanan atau OPD..."
                aria-label="Cari layanan atau OPD"
                class="w-full rounded-lg border border-border bg-field text-sm text-text pl-9 pr-9 py-2 focus:outline-none focus:ring-2 focus:ring-accent"
            >
            @if($search !== '')
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    aria-label="Bersihkan pencarian"
                    title="Bersihkan pencarian"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded text-muted hover:text-text hover:bg-surface-soft transition-colors cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        <select wire:model.live="filterDinas" aria-label="Filter perangkat daerah" class="lg:w-64 rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Perangkat Daerah</option>
            @foreach($dinasList as $dinas)
                <option value="{{ $dinas }}">{{ $dinas }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterKelengkapan" aria-label="Filter status kelengkapan" class="lg:w-56 rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Kelengkapan</option>
            <option value="belum_lengkap">Wajib &amp; Belum Lengkap</option>
            <option value="lengkap">Sudah Lengkap (5/5)</option>
            <option value="belum_mulai">Belum Mulai (0%)</option>
        </select>

        @if($search !== '' || $filterDinas !== '' || $filterKelengkapan !== '')
            <button
                type="button"
                wire:click="resetFilters"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg border border-border bg-surface text-xs font-medium text-muted hover:text-text hover:bg-surface-soft transition-colors cursor-pointer shrink-0"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Reset Filter
            </button>
        @endif
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-border bg-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-surface-soft/70 border-b border-border">
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Nama Layanan</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Perangkat Daerah</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider min-w-[230px]">Progres 5 Modul ({{ $tahunAktif }})</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Terakhir Diperbarui</th>
                        <th class="text-right px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($layananList as $item)
                        @php
                            $progresItem = $progresMap[$item->id];
                            $statusBadge = match ($item->status_layanan) {
                                'berjalan'     => ['label' => 'Berjalan',     'class' => 'bg-success-bg text-success border-success/20'],
                                'direncanakan' => ['label' => 'Direncanakan', 'class' => 'bg-info-bg text-info border-info/20'],
                                'dihentikan'   => ['label' => 'Dihentikan',   'class' => 'bg-danger-bg text-danger border-danger/20'],
                                default        => ['label' => '-',            'class' => 'bg-surface-soft text-muted border-border'],
                            };
                        @endphp
                        <tr class="hover:bg-surface-soft transition-colors">
                            <td class="px-5 py-4">
                                <p class="text-text-strong font-medium truncate max-w-xs" title="{{ $item->nama_layanan }}">
                                    {{ $item->nama_layanan }}
                                </p>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium border {{ $statusBadge['class'] }}">
                                        {{ $statusBadge['label'] }}
                                    </span>
                                    @if($item->is_prioritas)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-warning-bg text-warning border border-warning/30">
                                            Prioritas
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-text text-sm">
                                {{ $item->creator?->nama_dinas ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                <x-layanan-progres-bar :progres="$progresItem" :compact="true" :show-legend="false" />
                            </td>
                            <td class="px-5 py-4 text-muted text-xs whitespace-nowrap">
                                {{ $lastUpdatedMap[$item->id] ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.review.konteks', $item) }}"
                                       id="review-mr-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MR
                                    </a>
                                    <a href="{{ route('admin.review.mpn.konteks', $item) }}"
                                       id="review-mpn-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MPN
                                    </a>
                                    <a href="{{ route('admin.review.mpr.konteks', $item) }}"
                                       id="review-mpr-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MPR
                                    </a>
                                    <a href="{{ route('admin.review.mkb.konteks', $item) }}"
                                       id="review-mkb-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MKB
                                    </a>
                                    <a href="{{ route('admin.review.mrp.konteks', $item) }}"
                                       id="review-mrp-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MRP
                                    </a>
                                    @if($item->status_layanan === 'berjalan' && ! $progresItem['lengkap_semua'] && $item->creator)
                                        <button
                                            type="button"
                                            id="ingatkan-layanan-{{ $item->id }}"
                                            wire:click="bukaModalPengingat({{ $item->id }})"
                                            title="Kirim pengingat kelengkapan ke operator OPD"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-warning-bg text-warning border border-warning/30 hover:bg-warning/15 text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                            </svg>
                                            Ingatkan
                                        </button>
                                    @endif
                                    <a href="{{ route('export.layanan.bundle', $item) }}"
                                       id="export-bundle-admin-{{ $item->id }}"
                                       title="Unduh Bundel Dokumen Seluruh Modul (.zip)"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-success-bg text-success border border-success/30 hover:bg-success/15 text-xs font-medium transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        Bundel (.zip)
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-muted text-sm">
                                Tidak ada data yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Kirim Pengingat Manual Admin --}}
    @if($showReminderModal && $reminderPreview)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="modal-pengingat-title">
            <div class="w-full max-w-lg rounded-2xl border border-border bg-surface shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                    <div>
                        <h2 id="modal-pengingat-title" class="text-base font-bold text-text-strong">Kirim Pengingat Kelengkapan</h2>
                        <p class="text-xs text-muted mt-0.5">Tahun Penilaian {{ $tahunAktif }}</p>
                    </div>
                    <button type="button" wire:click="tutupModalPengingat" class="p-1.5 rounded-lg text-muted hover:text-text hover:bg-surface-soft transition-colors cursor-pointer" aria-label="Tutup modal">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="rounded-xl border border-border bg-surface-soft p-4 space-y-2 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-text-strong">{{ $reminderPreview['layanan']->nama_layanan }}</p>
                                <p class="text-xs text-muted">
                                    Penerima: <strong class="text-text">{{ $reminderPreview['layanan']->creator?->name }}</strong>
                                    @if($reminderPreview['layanan']->creator?->nama_dinas)
                                        ({{ $reminderPreview['layanan']->creator->nama_dinas }})
                                    @endif
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-warning-bg text-warning border border-warning/30 shrink-0">
                                {{ $reminderPreview['progres']['modul_lengkap'] }}/5 Lengkap ({{ $reminderPreview['progres']['persen_keseluruhan'] }}%)
                            </span>
                        </div>

                        <div class="pt-2 border-t border-border">
                            <p class="text-xs font-medium text-muted mb-1.5">Modul yang belum lengkap:</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($reminderPreview['modul_kurang'] as $mk)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface border border-border text-xs text-text">
                                        <strong class="font-mono">{{ $mk['kode'] }}</strong>
                                        <span class="text-muted">&middot; {{ $mk['status'] === 'sebagian' ? "{$mk['tahap_selesai']}/{$mk['total_tahap']}" : 'Belum Diisi' }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="reminder-catatan" class="block text-xs font-semibold text-text-strong mb-1.5">
                            Catatan Tambahan (Opsional)
                        </label>
                        <textarea
                            id="reminder-catatan"
                            wire:model="reminderCatatan"
                            rows="3"
                            maxlength="500"
                            placeholder="Contoh: Mohon segera lengkapi modul MKB dan MRP sebelum akhir bulan ini."
                            class="w-full rounded-xl border border-border bg-field px-3.5 py-2.5 text-sm text-text focus:outline-none focus:ring-2 focus:ring-accent"
                        ></textarea>
                        @error('reminderCatatan')
                            <p class="text-xs text-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-border bg-surface-soft/50 flex items-center justify-end gap-2">
                    <button type="button" wire:click="tutupModalPengingat" class="px-4 py-2 rounded-lg border border-border bg-surface text-xs font-semibold text-muted hover:text-text transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="kirimPengingat" class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-dark text-xs font-semibold text-white transition-colors cursor-pointer">
                        Kirim Pengingat
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
