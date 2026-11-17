<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 3b</span>
                <span>&middot;</span>
                <span>{{ $konteks->layanan?->nama_layanan }} ({{ $konteks->tahun_penilaian }})</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">Manajemen Insiden</h1>
            <p class="text-sm text-muted mt-1">
                Penanganan gangguan layanan yang terdeteksi dari kueri pengguna, diagnosa awal, mitigasi, dan eskalasi ke Manajemen Masalah.
            </p>
        </div>

        @if($isEditable)
            <a href="{{ route('mrp.insiden.create', $konteks) }}" id="mrp-tambah-insiden"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Insiden Baru
            </a>
        @endif
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-wrap gap-3 mb-6">
        <input type="text" wire:model.live.debounce.300ms="search"
               placeholder="Cari ID Insiden, deskripsi gangguan, diagnosa awal, atau tindakan..."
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

        <select wire:model.live="filterBerulang"
                class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua (Berulang & Tidak)</option>
            <option value="ya">Hanya Insiden Berulang (Iya)</option>
            <option value="tidak">Tidak Berulang</option>
        </select>
    </div>

    {{-- Tabel Insiden --}}
    <div class="rounded-xl border border-border bg-surface overflow-x-auto mb-6">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-border">
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">ID Insiden & Waktu</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Kueri Asal (Kanal & Pelapor)</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Deskripsi & Diagnosa</th>
                    <th class="text-center px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Prioritas & Status</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Tindakan & Realisasi</th>
                    <th class="text-center px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Berulang / Masalah</th>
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
                            'Selesai' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                            'Dalam Penanganan' => 'bg-blue-500/15 text-blue-500 border-blue-500/30',
                            default => 'bg-amber-500/15 text-amber-500 border-amber-500/30',
                        };
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors align-top">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="font-mono font-bold text-text-strong text-xs px-2 py-0.5 rounded bg-surface-soft border border-border">
                                {{ $item->id_insiden }}
                            </span>
                            <p class="text-xs text-muted mt-1.5">{{ $item->waktu_terdeteksi?->format('d/m/Y H:i') ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-4">
                            @if($item->kueriAsal->isNotEmpty())
                                <div class="space-y-1.5">
                                    @foreach($item->kueriAsal as $q)
                                        <div class="text-xs p-1.5 rounded bg-surface-soft border border-border">
                                            <a href="{{ route('mrp.kueri.form', [$konteks, $q]) }}" class="font-mono font-semibold text-accent hover:underline">
                                                {{ $q->id_kueri }}
                                            </a>
                                            <span class="text-muted">({{ $q->kanal_masuk }})</span>
                                            <p class="text-[11px] text-muted truncate max-w-[180px]" title="{{ $q->identitas_pelapor }}">
                                                {{ $q->identitas_pelapor }}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-muted italic">Belum ada kueri terkait</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 max-w-xs">
                            <p class="text-text-strong font-medium text-xs leading-relaxed">{{ $item->deskripsi_insiden }}</p>
                            @if($item->diagnosa_awal)
                                <p class="text-xs text-muted mt-1">
                                    <strong>Diagnosa:</strong> {{ $item->diagnosa_awal }}
                                </p>
                            @endif
                            @if($item->eskalasi)
                                <p class="text-[11px] text-amber-500 font-medium mt-1">{{ $item->eskalasi }}</p>
                            @endif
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
                        <td class="px-4 py-4 max-w-xs">
                            @if($item->tindakan)
                                <p class="text-xs text-text line-clamp-2">{{ $item->tindakan }}</p>
                            @else
                                <span class="text-xs text-muted italic">Belum ada tindakan</span>
                            @endif
                            @if($item->realisasi_penyelesaian)
                                <p class="text-[11px] text-emerald-500 font-medium mt-1">
                                    Realisasi: {{ $item->realisasi_penyelesaian }}
                                </p>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            <div class="flex flex-col items-center gap-1">
                                <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $item->apakah_berulang ? 'bg-amber-500/15 text-amber-500 border border-amber-500/30' : 'text-muted' }}">
                                    {{ $item->apakah_berulang ? 'Berulang: Iya' : 'Tidak Berulang' }}
                                </span>
                                @if($item->masalah)
                                    <a href="{{ route('mrp.masalah.form', [$konteks, $item->masalah]) }}"
                                       class="font-mono text-xs text-accent hover:underline">
                                        {{ $item->masalah->id_masalah }} &rarr;
                                    </a>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2.5 justify-end">
                                <a href="{{ route('mrp.insiden.form', [$konteks, $item]) }}"
                                   class="text-accent hover:text-primary text-xs font-semibold transition-colors">
                                    {{ $isEditable ? 'Edit / Tangani' : 'Detail' }}
                                </a>
                                @if($isEditable)
                                    <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteInsiden',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Insiden',
                                            message: 'Pindahkan insiden {{ $item->id_insiden }} ke Tempat Sampah?',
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
                            Belum ada data Manajemen Insiden (Formulir 3b) yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Panel Referensi Tabel 3e & 3f --}}
    <div x-data="{ openRef: false }" class="rounded-xl border border-border bg-surface overflow-hidden">
        <button type="button" @click="openRef = !openRef"
                class="w-full px-5 py-3.5 flex items-center justify-between text-left hover:bg-surface-soft transition-colors cursor-pointer">
            <span class="text-xs font-semibold text-text-strong uppercase tracking-wider">
                Panduan Referensi: Tabel 3e (Prioritas Insiden) & Tabel 3f (Status Insiden)
            </span>
            <svg :class="openRef ? 'rotate-180' : ''" class="w-4 h-4 text-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
        <div x-show="openRef" x-cloak class="p-5 border-t border-border grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <div>
                <h4 class="font-bold text-text-strong mb-2">Tabel 3e. Prioritas Insiden</h4>
                <div class="space-y-2">
                    @foreach($tabel3e as $prio => $ket)
                        <div class="p-3 rounded-lg bg-surface-soft border border-border">
                            <span class="font-semibold text-text-strong">{{ $prio }}:</span>
                            <span class="text-muted leading-relaxed ml-1">{{ $ket }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div>
                <h4 class="font-bold text-text-strong mb-2">Tabel 3f. Status Insiden</h4>
                <div class="space-y-2">
                    @foreach($tabel3f as $st => $ket)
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
