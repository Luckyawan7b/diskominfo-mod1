<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>Formulir 2</span>
                <span>&middot;</span>
                <span>{{ $konteks->layanan?->nama_layanan }} ({{ $konteks->tahun_penilaian }})</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">Permintaan Layanan & Evaluasi SLA</h1>
            <p class="text-sm text-muted mt-1">
                Daftar pengajuan permintaan layanan dari pengguna beserta tindak lanjut PIC dan evaluasi waktu respon/penyelesaian.
            </p>
        </div>

        @if($isEditable)
            <a href="{{ route('mrp.permintaan.create', $konteks) }}" id="mrp-tambah-permintaan"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Permintaan Layanan
            </a>
        @endif
    </div>

    {{-- Filter & Search --}}
    <div class="flex flex-wrap gap-3 mb-6">
        <input type="text" wire:model.live.debounce.300ms="search"
               placeholder="Cari ID Request, NIK/NIP, cakupan layanan, email, atau PIC..."
               class="flex-1 min-w-[240px] rounded-lg border border-border bg-field text-sm text-text px-3.5 py-2 focus:outline-none focus:ring-2 focus:ring-accent">

        <select wire:model.live="filterUrgensi"
                class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Urgensi</option>
            @foreach($urgensiOptions as $u)
                <option value="{{ $u }}">Urgensi: {{ $u }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStatus"
                class="rounded-lg border border-border bg-field text-sm text-text px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent">
            <option value="">Semua Status</option>
            @foreach($statusOptions as $s)
                <option value="{{ $s }}">Status: {{ $s }}</option>
            @endforeach
        </select>
    </div>

    {{-- Tabel Permintaan Layanan --}}
    <div class="rounded-xl border border-border bg-surface overflow-x-auto mb-6">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-border">
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">ID Request & Waktu</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Pelapor & Kanal</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Cakupan Layanan</th>
                    <th class="text-center px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Urgensi & Status</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">PIC & Tindakan</th>
                    <th class="text-left px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Evaluasi SLA</th>
                    <th class="text-right px-4 py-3.5 text-xs font-semibold text-muted uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($items as $item)
                    @php
                        $urgensiBadge = match($item->urgensi) {
                            'Tinggi' => 'bg-danger/15 text-danger border-danger/30',
                            'Sedang' => 'bg-warning/15 text-warning border-warning/30',
                            'Rendah' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                            default  => 'bg-surface-soft text-muted border-border',
                        };
                        $statusBadge = match($item->status) {
                            'Selesai', 'Ditutup' => 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                            'Diproses', 'Diterima' => 'bg-blue-500/15 text-blue-500 border-blue-500/30',
                            'Dikembalikan' => 'bg-warning/15 text-warning border-warning/30',
                            'Ditolak' => 'bg-danger/15 text-danger border-danger/30',
                            default => 'bg-surface-soft text-muted border-border',
                        };
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors align-top">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="font-mono font-bold text-text-strong text-xs px-2 py-0.5 rounded bg-surface-soft border border-border">
                                {{ $item->id_request }}
                            </span>
                            <p class="text-xs text-muted mt-1.5">{{ $item->waktu_masuk?->format('d/m/Y H:i') ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="text-text-strong font-medium text-xs font-mono">{{ $item->id_pengguna }}</p>
                            @if($item->email || $item->no_hp)
                                <p class="text-xs text-muted mt-0.5">{{ $item->email ?: $item->no_hp }}</p>
                            @endif
                            <span class="inline-block mt-1 px-2 py-0.5 rounded text-[11px] bg-surface-soft border border-border text-muted">
                                {{ $item->kanal_masuk }}
                            </span>
                        </td>
                        <td class="px-4 py-4 max-w-xs">
                            <p class="text-text-strong font-medium">{{ $item->cakupan_layanan }}</p>
                            @if($item->url_persyaratan)
                                <a href="{{ $item->url_persyaratan }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 text-xs text-accent hover:underline mt-1">
                                    Lihat Bukti/Syarat &nearr;
                                </a>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            <div class="flex flex-col items-center gap-1.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-semibold {{ $statusBadge }}">
                                    {{ $item->status }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[11px] font-medium {{ $urgensiBadge }}">
                                    Urgensi: {{ $item->urgensi ?: 'Belum dinilai' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-4 max-w-xs">
                            <p class="text-xs font-semibold text-text-strong">{{ $item->pic ?: 'Belum ada PIC' }}</p>
                            @if($item->tindakan)
                                <p class="text-xs text-muted mt-1 line-clamp-2">{{ $item->tindakan }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-xs whitespace-nowrap">
                            <div class="space-y-1">
                                <div>
                                    <span class="text-muted">Respon:</span>
                                    <span class="font-medium text-text">{{ $item->realisasi_respon ?: '-' }}</span>
                                    @if($item->pencapaian_respon)
                                        <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $item->pencapaian_respon === 'Tercapai' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-danger/15 text-danger' }}">
                                            {{ $item->pencapaian_respon }}
                                        </span>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-muted">Selesai:</span>
                                    <span class="font-medium text-text">{{ $item->realisasi_penyelesaian ?: '-' }}</span>
                                    @if($item->pencapaian_penyelesaian)
                                        <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $item->pencapaian_penyelesaian === 'Tercapai' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-danger/15 text-danger' }}">
                                            {{ $item->pencapaian_penyelesaian }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2.5 justify-end">
                                <a href="{{ route('mrp.permintaan.form', [$konteks, $item]) }}"
                                   class="text-accent hover:text-primary text-xs font-semibold transition-colors">
                                    {{ $isEditable ? 'Edit / Tanggapi' : 'Detail' }}
                                </a>
                                @if($isEditable)
                                    <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deletePermintaan',
                                            params: [{{ $item->id }}],
                                            title: 'Hapus Permintaan Layanan',
                                            message: 'Pindahkan permintaan {{ $item->id_request }} ke Tempat Sampah?',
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
                            Belum ada data Permintaan Layanan (Formulir 2) yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Panel Referensi Tabel 2a & Tabel 2b --}}
    <div x-data="{ openRef: false }" class="rounded-xl border border-border bg-surface overflow-hidden">
        <button type="button" @click="openRef = !openRef"
                class="w-full px-5 py-3.5 flex items-center justify-between text-left hover:bg-surface-soft transition-colors cursor-pointer">
            <span class="text-xs font-semibold text-text-strong uppercase tracking-wider">
                Panduan Referensi: Tabel 2a (Tingkat Urgensi) & Tabel 2b (Status Permintaan Layanan)
            </span>
            <svg :class="openRef ? 'rotate-180' : ''" class="w-4 h-4 text-muted transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
        <div x-show="openRef" x-cloak class="p-5 border-t border-border grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <div>
                <h4 class="font-bold text-text-strong mb-2">Tabel 2a. Kategori Tingkat Urgensi Permintaan Layanan</h4>
                <div class="space-y-2">
                    @foreach($tabel2a as $tingkat => $ket)
                        <div class="p-3 rounded-lg bg-surface-soft border border-border">
                            <span class="font-semibold text-text-strong">{{ $tingkat }}:</span>
                            <span class="text-muted leading-relaxed ml-1">{{ $ket }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div>
                <h4 class="font-bold text-text-strong mb-2">Tabel 2b. Kategori Status Permintaan Layanan</h4>
                <div class="space-y-2">
                    @foreach($tabel2b as $status => $ket)
                        <div class="p-2.5 rounded-lg bg-surface-soft border border-border">
                            <span class="font-semibold text-text-strong">{{ $status }}:</span>
                            <span class="text-muted leading-relaxed ml-1">{{ $ket }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
