<div>
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-text-strong">Tempat Sampah</h1>
            <p class="text-sm text-muted mt-1">Data yang dihapus sementara tersimpan di sini dan dapat dipulihkan kapan saja</p>
        </div>

        <div class="inline-flex items-center gap-2 self-start sm:self-auto px-3.5 py-2 rounded-xl border border-border bg-surface text-xs font-medium text-text shadow-xs">
            <svg class="w-4 h-4 text-muted shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
            @if($totalTrashCount > 0)
                <span><strong class="text-text-strong">{{ $totalTrashCount }}</strong> data di <strong class="text-text-strong">{{ $nonEmptyCategoryCount }}</strong> kategori</span>
            @else
                <span class="text-muted">Tempat sampah kosong</span>
            @endif
        </div>
    </div>

    {{-- Toolbar Ringkas: Search + Dropdown Kategori Terkelompok + Reset --}}
    <div class="flex flex-col sm:flex-row gap-3 mb-5">
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama data, kategori, atau penghapus..."
                aria-label="Cari data di tempat sampah"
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

        <select
            wire:model.live="activeTab"
            aria-label="Filter kategori data terhapus"
            class="sm:w-72 rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent"
        >
            <option value="all">Semua Kategori ({{ $totalTrashCount }})</option>
            @foreach($groups as $groupKey => $group)
                <optgroup label="{{ $group['label'] }}">
                    <option value="group:{{ $groupKey }}">Semua {{ $group['code'] }} ({{ $countsByGroup[$groupKey] ?? 0 }})</option>
                    @foreach($catalog as $typeKey => $meta)
                        @if($meta['group'] === $groupKey)
                            <option value="{{ $typeKey }}">{{ $meta['label'] }} ({{ $countsByType[$typeKey] ?? 0 }})</option>
                        @endif
                    @endforeach
                </optgroup>
            @endforeach
        </select>

        @if($activeTab !== 'all' || $search !== '')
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

    {{-- Tabel Data Terhapus --}}
    <div class="rounded-xl border border-border bg-surface overflow-hidden">
        @if($trashedData->isEmpty())
            <div class="py-16 px-4 text-center">
                <div class="w-14 h-14 mx-auto mb-4 rounded-full bg-surface-soft flex items-center justify-center border border-border">
                    @if($totalTrashCount === 0)
                        <svg class="w-7 h-7 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    @else
                        <svg class="w-7 h-7 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    @endif
                </div>
                @if($totalTrashCount === 0)
                    <p class="text-sm font-medium text-text-strong">Tempat sampah bersih.</p>
                    <p class="text-xs text-muted mt-1">Tidak ada data yang terhapus saat ini.</p>
                @else
                    <p class="text-sm font-medium text-text-strong">Tidak ada data terhapus yang cocok dengan filter saat ini.</p>
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-border bg-surface-soft hover:bg-border text-xs font-semibold text-text transition-colors cursor-pointer"
                    >
                        Tampilkan Semua ({{ $totalTrashCount }})
                    </button>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-surface-soft/70 border-b border-border">
                            <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Data / Identitas</th>
                            <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Kategori</th>
                            <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider hidden md:table-cell">Dihapus Oleh</th>
                            <th class="text-left px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider hidden sm:table-cell">Waktu Dihapus</th>
                            <th class="text-right px-5 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($trashedData as $row)
                            <tr wire:key="trash-{{ $row['type'] }}-{{ $row['id'] }}" class="hover:bg-surface-soft transition-colors">
                                <td class="px-5 py-4">
                                    <div class="text-text-strong font-medium break-words">{{ $row['display_name'] }}</div>
                                    <div class="sm:hidden text-xs text-muted mt-1 space-x-1.5">
                                        <span>{{ $row['deleted_by_name'] ?? '—' }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $row['deleted_at']?->format('d M Y, H:i') ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if($row['module_group'] !== 'umum')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs bg-module-bg text-primary border border-primary/20">
                                            <span class="font-semibold">{{ $row['module_code'] }}</span>
                                            <span class="opacity-60">&middot;</span>
                                            <span>{{ $row['type_label'] }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-surface-soft text-text border border-border">
                                            {{ $row['type_label'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs hidden md:table-cell">
                                    <div class="text-text font-medium">{{ $row['deleted_by_name'] ?? '—' }}</div>
                                    @if($row['deleted_by_dinas'])
                                        <div class="text-muted mt-0.5">{{ $row['deleted_by_dinas'] }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs hidden sm:table-cell whitespace-nowrap">
                                    <div class="text-text">{{ $row['deleted_at']?->format('d M Y, H:i') ?? '—' }}</div>
                                    @if($row['deleted_at'])
                                        <div class="text-muted mt-0.5">{{ $row['deleted_at']->locale('id')->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        {{-- Tombol Utama: Pulihkan --}}
                                        <button
                                            type="button"
                                            @click="$dispatch('confirm-action', {
                                                wireId: $wire.id,
                                                action: 'restore',
                                                params: [@js($row['type']), {{ $row['id'] }}],
                                                title: 'Pulihkan Data',
                                                message: 'Yakin ingin memulihkan data ini?',
                                                subMessage: @js($row['display_name']),
                                                confirmText: 'Ya, Pulihkan',
                                                type: 'info'
                                            })"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-success-bg text-success hover:bg-success/15 border border-success/30 text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                            </svg>
                                            Pulihkan
                                        </button>
                                        {{-- Tombol Ikon Ringkas: Hapus Permanen --}}
                                        <button
                                            type="button"
                                            @click="$wire.openForceDeleteModal(@js($row['type']), {{ $row['id'] }}, @js($row['display_name']))"
                                            title="Hapus Permanen"
                                            aria-label="Hapus Permanen {{ $row['display_name'] }}"
                                            class="p-1.5 rounded-lg text-muted hover:text-danger hover:bg-danger-bg border border-transparent hover:border-danger/25 transition-colors cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer Kustom Berbasis Token --}}
            @if($trashedData->hasPages())
                <div class="px-5 py-3.5 border-t border-border bg-surface-soft/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                    <div class="text-muted">
                        Menampilkan <span class="font-semibold text-text-strong">{{ $trashedData->firstItem() }}–{{ $trashedData->lastItem() }}</span> dari <span class="font-semibold text-text-strong">{{ $trashedData->total() }}</span> data
                    </div>
                    <div class="inline-flex items-center gap-2 self-end sm:self-auto">
                        <button
                            type="button"
                            wire:click="previousPage"
                            @disabled($trashedData->onFirstPage())
                            class="px-3 py-1.5 rounded-lg border border-border bg-surface text-text font-medium hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors"
                        >
                            Sebelumnya
                        </button>
                        <span class="text-muted px-1">
                            Hal. <strong class="text-text-strong">{{ $trashedData->currentPage() }}</strong> / {{ $trashedData->lastPage() }}
                        </span>
                        <button
                            type="button"
                            wire:click="nextPage"
                            @disabled(! $trashedData->hasMorePages())
                            class="px-3 py-1.5 rounded-lg border border-border bg-surface text-text font-medium hover:bg-surface-soft disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- Modal Konfirmasi Hapus Permanen --}}
    @if($confirmingForceDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" wire:click="closeForceDeleteModal"></div>
            <div class="relative bg-surface border border-border rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center border border-danger/25 shrink-0">
                        <svg class="w-5 h-5 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-strong">Hapus Permanen</h3>
                        <p class="text-sm text-muted mt-1">Tindakan ini <strong class="text-danger">tidak dapat dibatalkan</strong>. Data akan hilang selamanya.</p>
                    </div>
                </div>

                <div class="rounded-lg bg-surface-soft border border-border p-3">
                    <p class="text-xs text-muted mb-1">Item yang akan dihapus permanen:</p>
                    <p class="text-sm font-medium text-text break-words">{{ $confirmingForceDeleteName }}</p>
                </div>

                @if($confirmingForceDeleteType === 'layanan' && !empty($forceDeleteRingkasan))
                    @if(!$forceDeleteRingkasan['kosong'])
                        <div class="rounded-lg bg-danger-bg border border-danger/30 p-3 space-y-2">
                            <p class="text-xs font-semibold text-danger">
                                Peringatan: {{ $forceDeleteRingkasan['total_item'] }} data pada {{ $forceDeleteRingkasan['jumlah_modul_terisi'] }} modul beserta lampiran fisiknya akan ikut terhapus permanen!
                            </p>
                            <ul class="text-xs text-text space-y-1">
                                @foreach($forceDeleteRingkasan['modul'] as $m)
                                    @if($m['terisi'])
                                        @php
                                            $butir = [];
                                            foreach ($m['rincian'] as $k => $jml) {
                                                if ($jml > 0) {
                                                    $butir[] = $jml . ' ' . ($m['label_rincian'][$k] ?? $k);
                                                }
                                            }
                                        @endphp
                                        <li class="flex justify-between gap-2">
                                            <span class="font-medium text-text-strong">{{ $m['kode'] }}</span>
                                            <span class="text-muted text-right">{{ implode(', ', $butir) }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="rounded-lg bg-surface-soft border border-border p-2.5 text-xs text-muted">
                            Layanan ini tidak memiliki data pada ke-5 modul.
                        </div>
                    @endif
                @endif

                <div>
                    <label class="block text-xs font-medium text-text mb-1">
                        Ketik ulang nama di bawah ini untuk mengkonfirmasi:
                    </label>
                    <p class="text-xs text-muted font-mono bg-surface-soft border border-border rounded px-2 py-1 mb-2 break-words">{{ $confirmingForceDeleteName }}</p>
                    <input
                        wire:model="forceDeleteInput"
                        type="text"
                        class="w-full rounded-lg border border-border bg-field px-3 py-2 text-text text-sm focus:ring-2 focus:ring-danger focus:outline-none"
                        placeholder="Ketik nama di atas untuk konfirmasi..."
                    >
                    @error('forceDeleteInput')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" wire:click="closeForceDeleteModal"
                        class="px-4 py-2 rounded-lg border border-border text-sm text-muted hover:bg-surface-soft cursor-pointer transition-colors">
                        Batal
                    </button>
                    <button type="button" wire:click="executeForceDelete"
                        class="px-4 py-2 rounded-lg bg-danger hover:opacity-90 text-sm font-semibold text-white cursor-pointer transition-opacity">
                        Hapus Permanen
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
