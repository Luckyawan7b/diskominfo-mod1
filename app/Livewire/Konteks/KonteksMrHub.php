<?php

namespace App\Livewire\Konteks;

use App\Models\MrIndikatorKinerja;
use App\Models\MrKonteks;
use App\Services\RiskMatrixCalculator;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KonteksMrHub extends Component
{
    public MrKonteks $konteks;

    public function mount(MrKonteks $konteks): void
    {
        $this->konteks = $konteks->loadMissing(['layanan.creator', 'strukturPelaksana']);
    }

    public function render()
    {
        $user = auth()->user();
        $k = $this->konteks;
        $rmc = app(RiskMatrixCalculator::class);

        $availableKonteks = MrKonteks::where('layanan_id', $k->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $seleraRisiko = (int) ($k->selera_risiko ?? 16);
        $seleraLabel = $rmc->label($seleraRisiko);
        $seleraColor = $rmc->colorClass($seleraLabel);

        // 1. Identitas & Selera Risiko (Formulir 1 & 4)
        $step1Done = filled($k->nama_instansi)
            && filled($k->nama_upr)
            && filled($k->tugas_upr)
            && filled($k->fungsi_upr);

        // 2. Sasaran UPR & Indikator Kinerja (Formulir 2)
        $jmlSasaran = $k->sasaranUpr()
            ->whereNotNull('sasaran_upr')
            ->where('sasaran_upr', '!=', '')
            ->count();

        $jmlIndikator = MrIndikatorKinerja::whereHas('sasaranUpr', fn ($q) => $q->where('mr_konteks_id', $k->id))
            ->whereNotNull('indikator_kinerja')
            ->where('indikator_kinerja', '!=', '')
            ->count();

        $step2Done = $jmlSasaran > 0 && $jmlIndikator > 0;

        // 3. Struktur Pelaksana (Formulir 3)
        $struktur = $k->strukturPelaksana;
        $step3Done = $struktur !== null
            && filled($struktur->pemilik_risiko)
            && filled($struktur->koordinator_risiko)
            && filled($struktur->pengelola_risiko);

        // 4. Daftar & Analisis Risiko (Formulir 1.0 / Formulir 5–8)
        $risikos = $k->risiko()
            ->with(['perlakuan', 'residual', 'kolomTambahan', 'layananDigital'])
            ->withCount('pemantauan')
            ->get();

        $totalRisiko = $risikos->count();
        $risikoDinilai = $risikos->filter(fn ($r) => $r->besaran_risiko !== null)->count();
        $risikoWajibMitigasi = $risikos->filter(
            fn ($r) => $r->besaran_risiko !== null && $rmc->melampauiSelera((int) $r->besaran_risiko, $seleraRisiko)
        )->count();
        $risikoDiterima = max(0, $risikoDinilai - $risikoWajibMitigasi);

        $distribusiLevel = [
            'Rendah'        => 0,
            'Sedang'        => 0,
            'Tinggi'        => 0,
            'Sangat Tinggi' => 0,
        ];

        foreach ($risikos as $r) {
            if ($r->besaran_risiko !== null) {
                $lbl = $rmc->label((int) $r->besaran_risiko);
                if (isset($distribusiLevel[$lbl])) {
                    $distribusiLevel[$lbl]++;
                }
            }
        }

        $step4Done = $totalRisiko > 0 && $risikoDinilai === $totalRisiko;

        // 5. Layanan Digital Prioritas (Formulir 2.0)
        $risikoPrioritas = $risikos->filter(fn ($r) => $r->kolomTambahan?->layanan_prioritas === 'Prioritas');
        $jmlLayananPrioritas = $risikoPrioritas->count();
        $jmlPerluMkb = $risikoPrioritas->filter(fn ($r) => (bool) $r->layananDigital?->perlu_mkb)->count();
        $jmlLayananPrioritasDiisi = $risikoPrioritas->filter(
            fn ($r) => $r->layananDigital !== null
                && (filled($r->layananDigital->pic) || filled($r->layananDigital->target_waktu_penyusunan))
        )->count();
        $step5Done = $totalRisiko > 0 && ($jmlLayananPrioritas === 0 || $jmlLayananPrioritasDiisi > 0);

        // 6. Peta Risiko 5x5 (Formulir 3.0)
        $step6Done = $risikoDinilai > 0;

        // 7. Pemantauan Risiko (Formulir 3.1 / Formulir 9)
        $totalPemantauan = (int) $risikos->sum('pemantauan_count');
        $risikoDipantau = $risikos->filter(fn ($r) => $r->pemantauan_count > 0)->count();
        $step7Done = $totalPemantauan > 0;

        $steps = [
            [
                'no'          => '1A',
                'tahap'       => 1,
                'judul'       => 'Identitas UPR & Selera Risiko',
                'formulir'    => 'Formulir 0.0 (Form 1 & 4)',
                'deskripsi'   => 'Penetapan identitas instansi, Unit Pemilik Risiko (UPR), tugas & fungsi pokok, serta batas skor selera risiko.',
                'status_text' => $step1Done
                    ? "Lengkap · Selera Risiko {$seleraRisiko} ({$seleraLabel})"
                    : "Perlu dilengkapi · Selera Risiko {$seleraRisiko} ({$seleraLabel})",
                'done'        => $step1Done,
                'url'         => route('mr.penetapan-konteks.form', $k),
            ],
            [
                'no'          => '1B',
                'tahap'       => 1,
                'judul'       => 'Sasaran UPR & Indikator Kinerja',
                'formulir'    => 'Formulir 0.0 (Form 2)',
                'deskripsi'   => 'Daftar sasaran dinas/UPR yang mendukung sasaran pembangunan nasional beserta indikator dan target kinerjanya.',
                'status_text' => "{$jmlSasaran} sasaran & {$jmlIndikator} indikator kinerja tercatat",
                'done'        => $step2Done,
                'url'         => route('sasaran.form', $k),
            ],
            [
                'no'          => '1C',
                'tahap'       => 1,
                'judul'       => 'Struktur Pelaksana Manajemen Risiko',
                'formulir'    => 'Formulir 0.0 (Form 3)',
                'deskripsi'   => 'Penunjukan Pemilik Risiko (Kepala Dinas), Koordinator Risiko (Sekretaris), dan Tim Pengelola Risiko.',
                'status_text' => $step3Done
                    ? 'Pemilik, Koordinator & Pengelola terisi lengkap'
                    : 'Perlu dilengkapi (Pemilik / Koordinator / Pengelola)',
                'done'        => $step3Done,
                'url'         => route('struktur.form', $k),
            ],
            [
                'no'          => '2',
                'tahap'       => 2,
                'judul'       => 'Daftar, Analisis & Perlakuan Risiko',
                'formulir'    => 'Formulir 1.0 (Form 5–8)',
                'deskripsi'   => 'Identifikasi peristiwa risiko SPBE, penilaian level kemungkinan & dampak, rencana aksi mitigasi, serta proyeksi residual.',
                'status_text' => $totalRisiko > 0
                    ? "{$totalRisiko} risiko terdaftar ({$risikoWajibMitigasi} wajib mitigasi)"
                    : 'Belum ada risiko terdaftar',
                'done'        => $step4Done,
                'url'         => route('risiko.index', $k),
            ],
            [
                'no'          => '3',
                'tahap'       => 2,
                'judul'       => 'Daftar Layanan Digital Prioritas',
                'formulir'    => 'Formulir 2.0',
                'deskripsi'   => 'Penetapan kebutuhan penyusunan MKB (BCP/DRP), PIC, dan target waktu untuk risiko layanan digital prioritas.',
                'status_text' => $jmlLayananPrioritas > 0
                    ? "{$jmlLayananPrioritas} layanan prioritas ({$jmlPerluMkb} perlu MKB)"
                    : ($totalRisiko > 0 ? 'Tidak ada risiko bertanda Layanan Prioritas' : 'Menunggu pengisian Daftar Risiko'),
                'done'        => $step5Done,
                'url'         => route('layanan-digital.index', $k),
            ],
            [
                'no'          => '4',
                'tahap'       => 3,
                'judul'       => 'Peta Risiko (Heatmap Matriks 5×5)',
                'formulir'    => 'Formulir 3.0',
                'deskripsi'   => 'Visualisasi sebaran risiko berdasarkan kombinasi level kemungkinan (1–5) dan dampak (1–5) terhadap batas selera risiko.',
                'status_text' => $risikoDinilai > 0
                    ? "{$risikoDinilai} risiko terpetakan pada matriks 5×5"
                    : 'Menunggu penilaian risiko pada Formulir 1.0',
                'done'        => $step6Done,
                'url'         => route('risiko.peta', $k),
            ],
            [
                'no'          => '5',
                'tahap'       => 3,
                'judul'       => 'Pemantauan Realisasi & Bukti Dukung',
                'formulir'    => 'Formulir 3.1 (Form 9)',
                'deskripsi'   => 'Pencatatan realisasi pelaksanaan mitigasi per semester beserta unggahan dokumen/file bukti dukung.',
                'status_text' => $totalPemantauan > 0
                    ? "{$totalPemantauan} catatan pemantauan pada {$risikoDipantau} risiko"
                    : 'Belum ada catatan pemantauan realisasi',
                'done'        => $step7Done,
                'url'         => route('pemantauan.form', $k),
            ],
        ];

        $completedCount = collect($steps)->where('done', true)->count();
        $totalSteps = count($steps);
        $nextStep = collect($steps)->firstWhere('done', false) ?? $steps[0];

        return view('livewire.konteks.hub', [
            'isEditable'          => $k->isEditableByOperator() && ! $user->isAdmin(),
            'availableKonteks'    => $availableKonteks,
            'seleraRisiko'        => $seleraRisiko,
            'seleraLabel'         => $seleraLabel,
            'seleraColor'         => $seleraColor,
            'totalRisiko'         => $totalRisiko,
            'risikoWajibMitigasi' => $risikoWajibMitigasi,
            'risikoDiterima'      => $risikoDiterima,
            'distribusiLevel'     => $distribusiLevel,
            'totalPemantauan'     => $totalPemantauan,
            'risikoDipantau'      => $risikoDipantau,
            'jmlSasaran'          => $jmlSasaran,
            'jmlIndikator'        => $jmlIndikator,
            'steps'               => $steps,
            'completedCount'      => $completedCount,
            'totalSteps'          => $totalSteps,
            'nextStep'            => $nextStep,
            'breadcrumb'          => [
                'Manajemen Risiko' => $user->isAdmin()
                    ? route('admin.review.konteks', $k->layanan_id)
                    : route('konteks.index'),
                'Konteks ' . $k->tahun_penilaian . ' / ' . $k->tahun_pelaksanaan => null,
            ],
        ])->layout('components.layouts.app', [
            'konteks'          => $k,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
