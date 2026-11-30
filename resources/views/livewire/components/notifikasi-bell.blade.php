@php
    $urgensi = $ringkasan['urgensi'] ?? ['level' => 'info', 'label' => 'Info', 'token' => 'info', 'pesan_waktu' => ''];
    $badgeClass = match ($urgensi['token']) {
        'danger' => 'bg-danger text-white',
        'warning' => 'bg-warning text-white',
        default => 'bg-accent text-white',
    };
    $urgensiPillClass = match ($urgensi['token']) {
        'danger' => 'bg-danger-bg text-danger border-danger/30',
        'warning' => 'bg-warning-bg text-warning border-warning/30',
        default => 'bg-info-bg text-info border-info/30',
    };
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        id="notifikasi-bell-button"
        @click="open = !open"
        :aria-expanded="open.toString()"
        aria-label="Notifikasi kelengkapan modul"
        title="Notifikasi kelengkapan modul"
        class="relative p-2 rounded-lg text-topbar-muted hover:bg-topbar-hover hover:text-topbar-text transition-colors cursor-pointer"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if($badgeCount > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold flex items-center justify-center shadow-sm {{ $badgeClass }}">
                {{ $badgeCount > 99 ? '99+' : $badgeCount }}
            </span>
        @endif
    </button>

    {{-- Dropdown Panel --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-cloak
        class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-border bg-surface shadow-2xl z-50 overflow-hidden"
    >
        {{-- Header --}}
        <div class="px-4 py-3 border-b border-border bg-surface-soft/70 flex items-center justify-between gap-2">
            <div>
                <p class="text-sm font-bold text-text-strong">Notifikasi Kelengkapan {{ $ringkasan['tahun'] ?? date('Y') }}</p>
                <p class="text-[11px] text-muted">{{ $urgensi['pesan_waktu'] }}</p>
            </div>
            <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold shrink-0 {{ $urgensiPillClass }}">
                {{ $urgensi['label'] }}
            </span>
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-border">
            @if(! $isAdmin)
                {{-- Bagian 1: Pengingat Manual Admin --}}
                @php
                    $pengingatList = $ringkasan['pengingat_admin'] ?? collect();
                    $unreadCount = (int) ($ringkasan['unread_pengingat_count'] ?? 0);
                @endphp
                @if($pengingatList->isNotEmpty())
                    <div class="p-3 space-y-2 bg-surface">
                        <div class="flex items-center justify-between gap-2 px-1">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">
                                Pengingat Admin
                                @if($unreadCount > 0)
                                    <span class="text-warning">({{ $unreadCount }} baru)</span>
                                @endif
                            </span>
                            @if($unreadCount > 0)
                                <button
                                    type="button"
                                    wire:click="tandaiSemuaDibaca"
                                    class="text-[11px] font-semibold text-accent hover:text-primary cursor-pointer"
                                >
                                    Tandai Semua Dibaca
                                </button>
                            @endif
                        </div>

                        @foreach($pengingatList as $notif)
                            @php
                                $data = $notif->data;
                                $isUnread = $notif->read_at === null;
                            @endphp
                            <div class="rounded-xl border p-3 text-xs transition-colors {{ $isUnread ? 'border-warning/30 bg-warning-bg/50' : 'border-border bg-surface-soft/50' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ $data['url'] ?? route('layanan.index') }}" class="font-semibold text-text-strong hover:text-primary leading-snug">
                                        {{ $data['nama_layanan'] ?? 'Layanan' }} ({{ $data['tahun'] ?? date('Y') }})
                                    </a>
                                    @if($isUnread)
                                        <button
                                            type="button"
                                            wire:click="tandaiDibaca('{{ $notif->id }}')"
                                            class="text-[10px] font-semibold text-accent hover:underline shrink-0 cursor-pointer"
                                        >
                                            Tandai Dibaca
                                        </button>
                                    @endif
                                </div>
                                <p class="text-[11px] text-muted mt-1">
                                    Dari {{ $data['pengirim_nama'] ?? 'Admin' }} &middot; {{ $data['modul_lengkap'] ?? 0 }}/{{ $data['total_modul'] ?? 5 }} modul lengkap
                                </p>
                                @if(! empty($data['catatan']))
                                    <p class="text-[11px] text-text mt-1.5 italic">"{{ $data['catatan'] }}"</p>
                                @endif
                                @if(! empty($data['modul_kurang']))
                                    <p class="text-[10px] text-muted mt-1">Kurang: {{ implode(', ', $data['modul_kurang']) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Bagian 2: Status Kelengkapan Otomatis Operator --}}
                <div class="p-3 space-y-2">
                    <div class="px-1 flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">
                            Layanan Berjalan Belum Lengkap
                        </span>
                        <span class="text-[11px] font-semibold text-text">
                            {{ $ringkasan['total_lengkap'] ?? 0 }}/{{ $ringkasan['total_layanan_wajib'] ?? 0 }} tuntas
                        </span>
                    </div>

                    @forelse($ringkasan['daftar_belum_lengkap'] ?? [] as $item)
                        <a href="{{ $item['url'] }}" class="block rounded-xl border border-border bg-surface hover:bg-surface-soft hover:border-border-strong p-3 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-text-strong truncate">{{ $item['nama_layanan'] }}</span>
                                <span class="text-[11px] font-semibold text-warning shrink-0 tabular-nums">{{ $item['modul_lengkap'] }}/{{ $item['total_modul'] }}</span>
                            </div>
                            <div class="flex flex-wrap gap-1 mt-1.5">
                                @foreach($item['modul_kurang'] as $mk)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold {{ $mk['status'] === 'sebagian' ? 'bg-warning-bg text-warning' : 'bg-surface-soft text-muted border border-border' }}">
                                        {{ $mk['kode'] }}
                                    </span>
                                @endforeach
                            </div>
                        </a>
                    @empty
                        <div class="rounded-xl border border-success/30 bg-success-bg p-3 text-xs text-success font-medium">
                            Semua layanan berstatus Berjalan telah lengkap 5/5 modul untuk tahun {{ $ringkasan['tahun'] ?? date('Y') }}.
                        </div>
                    @endforelse
                </div>
            @else
                {{-- Tampilan Admin --}}
                <div class="p-3 space-y-2.5">
                    <div class="rounded-xl border border-border bg-surface-soft p-3 text-xs flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-text-strong">Kepatuhan OPD Tahun {{ $ringkasan['tahun'] ?? date('Y') }}</p>
                            <p class="text-muted mt-0.5">
                                {{ $ringkasan['total_belum_lengkap'] ?? 0 }} layanan belum lengkap pada {{ $ringkasan['opd_belum_lengkap_count'] ?? 0 }} OPD
                            </p>
                        </div>
                        <span class="text-sm font-bold text-text-strong tabular-nums">
                            {{ $ringkasan['total_lengkap'] ?? 0 }}/{{ $ringkasan['total_layanan_wajib'] ?? 0 }}
                        </span>
                    </div>

                    @forelse($ringkasan['daftar_belum_lengkap'] ?? [] as $item)
                        <a href="{{ route('admin.review.index', ['tahun' => $ringkasan['tahun'] ?? date('Y'), 'status' => 'belum_lengkap']) }}"
                           class="block rounded-xl border border-border bg-surface hover:bg-surface-soft p-3 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-text-strong truncate">{{ $item['nama_layanan'] }}</span>
                                <span class="text-[11px] font-semibold text-warning shrink-0 tabular-nums">{{ $item['persen'] }}%</span>
                            </div>
                            <p class="text-[11px] text-muted mt-0.5">{{ $item['nama_dinas'] }} &middot; Kurang: {{ implode(', ', $item['modul_kurang']) }}</p>
                        </a>
                    @empty
                        <div class="rounded-xl border border-success/30 bg-success-bg p-3 text-xs text-success font-medium">
                            Seluruh layanan Berjalan dari semua OPD telah lengkap 5/5 modul.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>

        {{-- Footer --}}
        <div class="px-4 py-2.5 border-t border-border bg-surface-soft/50 text-center">
            @if($isAdmin)
                <a href="{{ route('admin.review.index', ['tahun' => $ringkasan['tahun'] ?? date('Y'), 'status' => 'belum_lengkap']) }}"
                   class="text-xs font-semibold text-accent hover:text-primary transition-colors">
                    Lihat Semua di Monitoring &rarr;
                </a>
            @else
                <a href="{{ route('layanan.index', ['tahun' => $ringkasan['tahun'] ?? date('Y')]) }}"
                   class="text-xs font-semibold text-accent hover:text-primary transition-colors">
                    Buka Daftar Layanan &rarr;
                </a>
            @endif
        </div>
    </div>
</div>
