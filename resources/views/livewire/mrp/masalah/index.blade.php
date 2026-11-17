<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 3c</span>
                <span>&middot;</span>
                <span>{{ $konteks->layanan?->nama_layanan }} ({{ $konteks->tahun_penilaian }})</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">Manajemen Masalah (Root Cause Analysis)</h1>
            <p class="text-sm text-muted mt-1">
                Analisis akar penyebab dari insiden berulang, penyusunan solusi sementara dan permanen, serta identifikasi kebutuhan perubahan.
            </p>
        </div>

        @if($isEditable)
            <a href="{{ route('mrp.masalah.create', $konteks) }}" id="mrp-tambah-masalah"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Masalah Baru
            </a>
        @endif
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-wrap gap-3 mb-6">
        <input type="text" wire:model.live.debounce.300ms="search"
               placeholder="Cari ID Masalah, diagnosa akar masalah, atau solusi..."
               class="flex-1 min-w-[240px] rounded-lg border border-border bg-field text-sm text-text px-3.5 py-2 focus:outline-none focus:ring-2 focus:ring-accent">

        <select wire:model.live="filterPrioritas"
                class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Prioritas</option>
            @foreach($prioritasOptions as $p)
                <option value="{{ $p }}">Prioritas: {{ $p }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStatus"
                class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Status</option>
            @foreach($statusOptions as $s)
                <option value="{{ $s }}">Status: {{ $s }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterPerubahan"
                class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua (Perlu Perubahan & Tidak)</option>
            <option value="ya">Memerlukan Perubahan (Iya)</option>
            <option value="tidak">Tidak Memerlukan Perubahan</option>
        </select>
    </div>

    {{-- Tabel Masalah --}}
    <div class="rounded-xl border border-border bg-surface overflow-x-auto mb-6">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-border">
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">ID Masalah & Target</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">ID Insiden Terkait</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Diagnosa & Deskripsi Akar Masalah</th>
                    <th class="text-center px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Prioritas & Status</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Solusi Sementara & Permanen</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Kebutuhan Perubahan</th>
                    <th class="text-right px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($items as $item)
                    @php
                        $prioBadge = match($item->prioritas) {
                            'Tinggi' => 'bg-danger/15 text-danger border-danger/30',
                            'Sedang' => 'bg-warning/15 text-warning border-warning/30',
                            'Rendah' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                            default  => 'bg-surface-soft text-muted border-border',
                        };
                        $statusBadge = match($item->status) {
                            'Selesai/Ditutup' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                            'Dalam Analisis / Solusi Sementara' => 'bg-blue-500/15 text-blue-500 border-blue-500/30',
                            default => 'bg-amber-500/15 text-amber-500 border-amber-500/30',
                        };
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors align-top">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="font-mono font-bold text-text-strong text-xs px-2 py-0.5 rounded bg-surface-soft border border-border">
                                {{ $item->id_masalah }}
                            </span>
                            @if($item->target_waktu_selesai)
                                <p class="text-xs text-muted mt-1.5">Target: {{ $item->target_waktu_selesai->format('d/m/Y') }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            @if($item->insiden->isNotEmpty())
                                <div class="flex flex-col gap-1">
                                    @foreach($item->insiden as $inc)
                                        <a href="{{ route('mrp.insiden.form', [$konteks, $inc]) }}"
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-surface-soft border border-border font-mono text-xs font-semibold text-accent hover:underline">
                                            {{ $inc->id_insiden }} &rarr;
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-muted italic">Belum dikaitkan</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 max-w-xs">
                            <p class="text-text-strong font-medium text-xs leading-relaxed">{{ $item->diagnosa_akar_masalah }}</p>
                            <p class="text-xs text-muted mt-1 line-clamp-2">{{ $item->deskripsi_akar_masalah }}</p>
                        </td>
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            <div class="flex flex-col items-center gap-1.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold {{ $statusBadge }}">
                                    {{ $item->status }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[11px] font-medium {{ $prioBadge }}">
                                    Prioritas: {{ $item->prioritas }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-4 max-w-xs text-xs">
                            @if($item->solusi_sementara)
                                <p class="text-muted"><strong class="text-text">Sementara:</strong> {{ $item->solusi_sementara }}</p>
                            @endif
                            @if($item->solusi_permanen)
                                <p class="text-muted mt-1"><strong class="text-text">Permanen:</strong> {{ $item->solusi_permanen }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-4 max-w-xs text-xs">
                            @if($item->apakah_memerlukan_perubahan)
                                <span class="inline-block px-2 py-0.5 rounded bg-purple-500/15 text-purple-500 border border-purple-500/30 font-semibold">
                                    Iya (Perlu Perubahan)
                                </span>
                                @if($item->deskripsi_perubahan)
                                    <p class="text-muted mt-1 line-clamp-2">{{ $item->deskripsi_perubahan }}</p>
                                @endif
                            @else
                                <span class="text-muted">Tidak</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2.5 justify-end">
                                <a href="{{ route('mrp.masalah.form', [$konteks, $item]) }}"
                                   class="text-accent hover:text-primary text-xs font-semibold transition-colors">
                                    {{ $isEditable ? 'Edit / Analisis' : 'Detail' }}
                                </a>
                                @if($isEditable)
                                    <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteMasalah',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Masalah',
                                            message: 'Pindahkan masalah {{ $item->id_masalah }} ke Tempat Sampah?',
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
                        <td colspan="7" class="px-5 py-12 text-center text-muted text-sm">
                            Belum ada data Manajemen Masalah (Formulir 3c) yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Panel Referensi Prioritas & Status Masalah --}}
    <div x-data="{ openRef: false }" class="rounded-xl border border-border bg-surface overflow-hidden">
        <button type="button" @click="openRef = !openRef"
                class="w-full px-5 py-3.5 flex items-center justify-between text-left hover:bg-surface-soft transition-colors cursor-pointer">
            <span class="text-xs font-semibold text-text-strong uppercase tracking-wider">
                Panduan Referensi: Prioritas Masalah & Status Manajemen Masalah (Form 3c)
            </span>
            <svg :class="openRef ? 'rotate-180' : ''" class="w-4 h-4 text-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
        <div x-show="openRef" x-cloak class="p-5 border-t border-border grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <div>
                <h4 class="font-bold text-text-strong mb-2">Prioritas Masalah</h4>
                <div class="space-y-2">
                    @foreach($prioritasKeterangan as $prio => $ket)
                        <div class="p-3 rounded-lg bg-surface-soft border border-border">
                            <span class="font-semibold text-text-strong">{{ $prio }}:</span>
                            <span class="text-muted leading-relaxed ml-1">{{ $ket }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div>
                <h4 class="font-bold text-text-strong mb-2">Status Manajemen Masalah</h4>
                <div class="space-y-2">
                    @foreach($statusKeterangan as $st => $ket)
                        <div class="p-3 rounded-lg bg-surface-soft border border-border">
                            <span class="font-semibold text-text-strong">{{ $st }}:</span>
                            <span class="text-muted leading-relaxed ml-1">{{ $ket }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
