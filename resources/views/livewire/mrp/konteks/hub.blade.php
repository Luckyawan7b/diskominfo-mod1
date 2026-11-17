<div>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between mb-6 gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-muted mb-1">
                <span>MRP-{{ $konteks->tahun_penilaian }}</span>
                <span>&middot;</span>
                <span>Tahun Penilaian {{ $konteks->tahun_penilaian }}</span>
            </div>
            <h1 class="text-2xl font-bold text-text-strong">
                {{ $konteks->layanan?->nama_layanan ?? 'Layanan' }}
            </h1>
            <p class="text-sm text-muted mt-1">
                {{ $konteks->layanan?->creator?->nama_dinas ?? 'Perangkat Daerah' }}
                &mdash; Hub Manajemen Relasi Pengguna (Permintaan, Kueri, Insiden & Masalah)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('export.mrp', $konteks) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-border bg-surface-soft hover:bg-border text-sm font-medium text-text transition-colors">
                <svg class="w-4 h-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel (.xlsx)
            </a>
            <a href="{{ route('mrp.permintaan.index', $konteks) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-dark text-sm font-semibold text-white shadow-lg transition-all shrink-0">
                <span>Buka Form 2: Permintaan Layanan</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
        </div>
    </div>

    {{-- 4 Kartu Statistik Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl border border-border bg-surface p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider">Permintaan Layanan</span>
                <span class="text-xs font-mono px-2 py-0.5 rounded bg-blue-500/10 text-blue-500 border border-blue-500/20">Form 2</span>
            </div>
            <p class="text-2xl font-bold text-text-strong mt-2">{{ $totalPermintaan }}</p>
            <p class="text-xs text-muted mt-1">{{ $permintaanSelesai }} selesai &middot; {{ $slaPenyelesaianTercapai }} SLA tercapai</p>
        </div>

        <div class="rounded-xl border border-border bg-surface p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider">Kueri & Keluhan</span>
                <span class="text-xs font-mono px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">Form 3a</span>
            </div>
            <p class="text-2xl font-bold text-text-strong mt-2">{{ $totalKueri }}</p>
            <p class="text-xs text-muted mt-1">
                {{ $kueriPerJenis['Pertanyaan'] ?? 0 }} Tanya &middot;
                {{ $kueriPerJenis['Keluhan'] ?? 0 }} Keluhan &middot;
                {{ $kueriPerJenis['Pelaporan'] ?? 0 }} Lapor &middot;
                {{ $kueriPerJenis['Masukan'] ?? 0 }} Masukan
            </p>
        </div>

        <div class="rounded-xl border border-border bg-surface p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider">Manajemen Insiden</span>
                <span class="text-xs font-mono px-2 py-0.5 rounded bg-amber-500/10 text-amber-500 border border-amber-500/20">Form 3b</span>
            </div>
            <p class="text-2xl font-bold text-text-strong mt-2">{{ $totalInsiden }}</p>
            <p class="text-xs text-muted mt-1">{{ $insidenSelesai }} selesai &middot; {{ $insidenBerulang }} berulang</p>
        </div>

        <div class="rounded-xl border border-border bg-surface p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider">Manajemen Masalah</span>
                <span class="text-xs font-mono px-2 py-0.5 rounded bg-purple-500/10 text-purple-500 border border-purple-500/20">Form 3c</span>
            </div>
            <p class="text-2xl font-bold text-text-strong mt-2">{{ $totalMasalah }}</p>
            <p class="text-xs text-muted mt-1">{{ $masalahSelesai }} selesai &middot; {{ $masalahPerluPerubahan }} perlu perubahan</p>
        </div>
    </div>

    {{-- Alur Berjenjang Kueri -> Insiden -> Masalah --}}
    <div class="mb-6 rounded-xl border border-border bg-surface p-4 sm:p-5">
        <h2 class="text-sm font-bold text-text-strong uppercase tracking-wider mb-2">Alur Eskalasi Berjenjang (Form 3a &rarr; Form 3b &rarr; Form 3c)</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-muted">
            <div class="rounded-lg border border-border bg-surface-soft p-3.5">
                <p class="font-semibold text-text-strong mb-1">1. Identifikasi dari Kueri (Form 3a)</p>
                <p>Keluhan atau pelaporan gangguan yang berdampak signifikan ditandai <strong>Apakah Insiden? = Iya</strong> untuk dibuatkan atau digabungkan ke kode Insiden (<code>INC-...</code>).</p>
            </div>
            <div class="rounded-lg border border-border bg-surface-soft p-3.5">
                <p class="font-semibold text-text-strong mb-1">2. Penanganan Insiden (Form 3b)</p>
                <p>Satu Insiden (<code>INC-...</code>) dapat menaungi beberapa Kueri Asal yang melaporkan gangguan yang sama. Bila insiden berulang/kritis, dieskalasi ke Manajemen Masalah.</p>
            </div>
            <div class="rounded-lg border border-border bg-surface-soft p-3.5">
                <p class="font-semibold text-text-strong mb-1">3. Analisis Akar Masalah (Form 3c)</p>
                <p>Satu Masalah (<code>PRB-...</code>) menaungi beberapa Insiden berulang untuk merumuskan solusi sementara, solusi permanen, dan kebutuhan perubahan infrastruktur/aplikasi.</p>
            </div>
        </div>
    </div>

    {{-- Daftar 4 Kartu Formulir Kerja --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($cards as $card)
            <div class="rounded-xl border {{ $card['border'] }} bg-surface p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-xs font-bold {{ $card['badge_color'] }}">
                            {{ $card['kode'] }}
                        </span>
                        <span class="text-xs font-semibold text-text-strong">
                            {{ $card['total'] }} {{ $card['satuan'] }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-text-strong">{{ $card['judul'] }}</h3>
                    <p class="text-xs text-muted mt-1.5 leading-relaxed">{{ $card['deskripsi'] }}</p>
                </div>

                <div class="mt-5 pt-4 border-t border-border flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-muted">{{ $card['sub_info'] }}</span>
                    <div class="inline-flex items-center gap-2">
                        @if($isEditable)
                            <a href="{{ $card['create_url'] }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-border bg-surface-soft hover:bg-border text-xs font-medium text-text transition-colors">
                                + Tambah
                            </a>
                        @endif
                        <a href="{{ $card['url'] }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-primary hover:bg-primary-dark text-xs font-semibold text-white transition-colors">
                            Buka Daftar &rarr;
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
