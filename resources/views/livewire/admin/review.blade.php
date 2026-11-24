<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-text-strong">Monitoring Layanan</h1>
            <p class="text-sm text-muted mt-1">Pantau status pengisian 5 modul manajemen layanan (MR, MPN, MPR, MKB, MRP) dari seluruh OPD</p>
        </div>
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-col sm:flex-row gap-3 mb-5">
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

        <select wire:model.live="filterDinas" aria-label="Filter perangkat daerah" class="sm:w-72 rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Perangkat Daerah</option>
            @foreach($dinasList as $dinas)
                <option value="{{ $dinas }}">{{ $dinas }}</option>
            @endforeach
        </select>

        @if($search !== '' || $filterDinas !== '')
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
                        <th class="text-center px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Jml Dokumen (Tahun)</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Terakhir Diperbarui</th>
                        <th class="text-right px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($layananList as $item)
                        <tr class="hover:bg-surface-soft transition-colors">
                            <td class="px-5 py-4">
                                <p class="text-text-strong font-medium truncate max-w-sm" title="{{ $item->nama_layanan }}">
                                    {{ $item->nama_layanan }}
                                </p>
                            </td>
                            <td class="px-5 py-4 text-text text-sm">
                                {{ $item->creator?->nama_dinas ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full bg-surface-soft text-text text-xs font-semibold border border-border">
                                    {{ $item->mr_konteks_history_count ?? 0 }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-muted text-xs whitespace-nowrap">
                                {{ $item->mr_konteks_history_max_updated_at ? \Carbon\Carbon::parse($item->mr_konteks_history_max_updated_at)->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.review.konteks', $item) }}"
                                       id="review-mr-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MR
                                    </a>
                                    <a href="{{ route('admin.review.mpn.konteks', $item) }}"
                                       id="review-mpn-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MPN
                                    </a>
                                    <a href="{{ route('admin.review.mpr.konteks', $item) }}"
                                       id="review-mpr-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MPR
                                    </a>
                                    <a href="{{ route('admin.review.mkb.konteks', $item) }}"
                                       id="review-mkb-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MKB
                                    </a>
                                    <a href="{{ route('admin.review.mrp.konteks', $item) }}"
                                       id="review-mrp-{{ $item->id }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-soft text-text hover:bg-border border border-border text-xs font-medium transition-colors">
                                        MRP
                                    </a>
                                    <a href="{{ route('export.layanan.bundle', $item) }}"
                                       id="export-bundle-admin-{{ $item->id }}"
                                       title="Unduh Bundel Dokumen Seluruh Modul (.zip)"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-success-bg text-success border border-success/30 hover:bg-success/15 text-xs font-medium transition-colors">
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
</div>
