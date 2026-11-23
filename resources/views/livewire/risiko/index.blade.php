<div>
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-muted mb-1">
                <a href="{{ route('konteks.form', $konteks) }}" class="hover:text-accent transition font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Ringkasan Konteks MR ({{ $konteks->tahun_penilaian }} / {{ $konteks->tahun_pelaksanaan ?? $konteks->tahun_penilaian }})
                </a>
                <span>/</span>
                <span class="text-text font-semibold">Tahap 2: Daftar &amp; Analisis Risiko (Formulir 1.0)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-text-strong tracking-tight">Daftar Risiko — {{ $konteks->tahun_penilaian }}</h1>
            <p class="text-xs sm:text-sm text-muted mt-1">Formulir 5–8: Identifikasi, analisis, evaluasi, dan perlakuan risiko SPBE</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('struktur.form', $konteks) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-border bg-surface text-xs font-semibold text-text hover:text-accent transition-colors">
                ← Tahap 1 (Penetapan Konteks)
            </a>
            <a href="{{ route('layanan-digital.index', $konteks) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-border bg-surface text-xs font-semibold text-text hover:text-accent hover:border-accent/40 transition-colors">
                Lanjut ke Layanan Digital (F2.0) →
            </a>
            @if($isEditable)
                <a href="{{ route('risiko.form', [$konteks, 'new']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary hover:bg-primary-dark text-xs font-semibold text-white shadow-lg transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Risiko
                </a>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="rounded-xl border border-border bg-surface overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-border">
                    <th class="text-left px-4 py-3 text-xs font-semibold text-muted uppercase">Kode</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-muted uppercase">Peristiwa Risiko</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-muted uppercase">Kategori</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-muted uppercase">K</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-muted uppercase">D</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-muted uppercase">Besaran</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-muted uppercase">Prioritas</th>
                    <th class="text-right px-4 py-3 text-xs font-semibold text-muted uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($risikos as $r)
                    @php
                        $rmc = app(\App\Services\RiskMatrixCalculator::class);
                        if ($r->besaran_risiko) {
                            $besaranLabel = $rmc->label($r->besaran_risiko);
                            $besaranColor = $rmc->colorClass($besaranLabel);
                        } else {
                            $besaranColor = 'bg-surface-soft text-muted';
                        }
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors">
                        <td class="px-4 py-3 text-text-strong font-mono font-semibold">{{ $r->kode_risiko }}</td>
                        <td class="px-4 py-3 text-text max-w-xs">
                            <div class="truncate">{{ $r->peristiwa_risiko }}</div>
                        </td>
                        <td class="px-4 py-3 text-muted text-xs">{{ $r->kategori_risiko ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-text">{{ $r->level_kemungkinan ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-text">{{ $r->level_dampak ?? '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-sm font-bold border {{ $besaranColor }}">
                                {{ $r->besaran_risiko ?? '-' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center text-text">{{ $r->prioritas_risiko ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1 justify-end whitespace-nowrap">
                                <a href="{{ route('risiko.form', [$konteks, $r]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded text-accent hover:bg-accent/10 text-sm font-medium transition-colors">
                                    {{ $isEditable ? 'Edit' : 'Lihat' }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                                @if($isEditable)
                                    <button type="button"
                                        @click="$dispatch('confirm-action', {
                                            wireId: $wire.id,
                                            action: 'deleteRisiko',
                                            params: [{{ $r->id }}],
                                            title: 'Hapus Risiko',
                                            message: 'Yakin ingin menghapus risiko {{ $r->kode_risiko }}?',
                                            subMessage: 'Item ini akan dipindahkan ke tempat sampah dan bisa dipulihkan oleh admin.',
                                            confirmText: 'Ya, Hapus',
                                            type: 'danger'
                                        })"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded text-danger hover:bg-danger/10 text-sm font-medium transition-colors cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-muted text-sm">Belum ada risiko terdaftar</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
