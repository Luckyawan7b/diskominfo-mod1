<?php

namespace App\Livewire\Mkb\Konteks;

use App\Models\MkbKonteks;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KonteksMkbHub extends Component
{
    public MkbKonteks $konteks;

    public function mount(MkbKonteks $konteks): void
    {
        $this->konteks = $konteks;
    }

    public function render()
    {
        $user = auth()->user();
        $k = $this->konteks;

        $availableKonteks = MkbKonteks::where('layanan_id', $k->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        // Hitung kelengkapan 8 Langkah sesuai Sheet 1 (Gambar Proses)
        $step1Done = filled($k->nama_layanan_prioritas) && filled($k->ruang_lingkup_layanan) && filled($k->target_ola);
        $timCounts = [
            'tim_mkb' => $k->timMkb()->count(),
            'tanggap_insiden' => $k->timTanggapInsiden()->count(),
            'pemulihan_layanan' => $k->timPemulihanLayanan()->count(),
            'operasional' => $k->timOperasional()->count(),
        ];
        $totalTim = array_sum($timCounts);
        $step2Done = $totalTim > 0;

        $jmlKomunikasi = $k->rencanaKomunikasi()->count();
        $jmlKontak = $k->kontak()->count();
        $step3Done = $jmlKomunikasi > 0 && $jmlKontak > 0;

        $jmlSumberDaya = $k->sumberDaya()->count();
        $jmlAksesTik = $k->aksesTik()->count();
        $step4Done = $jmlSumberDaya > 0 || $jmlAksesTik > 0;

        $kritikalitas = $k->kritikalitas()->withCount('details')->first();
        $jmlKriteriaDijawab = $kritikalitas?->details_count ?? 0;
        $step5aDone = $kritikalitas !== null && $jmlKriteriaDijawab >= 30;

        $jmlDampak = $k->analisisDampak()->count();
        $step5bDone = $jmlDampak > 0;

        $jmlStrategi = $k->strategiPemulihan()->count();
        $step6Done = $jmlDampak > 0 && $jmlStrategi >= $jmlDampak;

        $jmlUjiCoba = $k->ujiCoba()->count();
        $step7Done = $jmlUjiCoba > 0;

        $jmlEvaluasi = $k->evaluasi()->count();
        $step8Done = $jmlEvaluasi > 0;

        $steps = [
            [
                'no' => '1',
                'aspek' => 1,
                'judul' => 'Penetapan Ruang Lingkup MKB',
                'formulir' => 'Formulir 1',
                'deskripsi' => 'Identitas layanan prioritas, ruang lingkup, pengguna utama, target OLA, dan keterkaitan ekosistem.',
                'status_text' => $step1Done ? 'Lengkap' : 'Perlu dilengkapi',
                'done' => $step1Done,
                'url' => route('mkb.penetapan-konteks.form', ['konteks' => $k, 'tab' => 'ruang_lingkup']),
            ],
            [
                'no' => '2',
                'aspek' => 1,
                'judul' => 'Struktur Organisasi & Tim MKB',
                'formulir' => 'Formulir 2, 3, 4, 5',
                'deskripsi' => 'Pembagian tugas Tim Pengarah MKB, Tim Tanggap Insiden, Tim Pemulihan IT, dan Tim Operasional.',
                'status_text' => $totalTim . ' anggota tercatat',
                'done' => $step2Done,
                'url' => route('mkb.penetapan-konteks.form', ['konteks' => $k, 'tab' => 'tim']),
            ],
            [
                'no' => '3',
                'aspek' => 1,
                'judul' => 'Komunikasi Krisis & Kontak Darurat',
                'formulir' => 'Formulir 6 & 7',
                'deskripsi' => 'Alur penyampaian informasi saat gangguan serta daftar nomor telepon darurat internal & eksternal.',
                'status_text' => $jmlKomunikasi . ' alur komunikasi & ' . $jmlKontak . ' kontak',
                'done' => $step3Done,
                'url' => route('mkb.penetapan-konteks.form', ['konteks' => $k, 'tab' => 'komunikasi']),
            ],
            [
                'no' => '4',
                'aspek' => 1,
                'judul' => 'Kebutuhan Sumber Daya & Akses TIK',
                'formulir' => 'Formulir 8.1 s/d 8.5',
                'deskripsi' => 'Kebutuhan SDM minimum, ruang/peralatan darurat, server/perangkat TIK, hak akses, dan vendor.',
                'status_text' => $jmlSumberDaya . ' sumber daya & ' . $jmlAksesTik . ' akses TIK',
                'done' => $step4Done,
                'url' => route('mkb.penetapan-konteks.form', ['konteks' => $k, 'tab' => 'sumber_daya']),
            ],
            [
                'no' => '5A',
                'aspek' => 2,
                'judul' => 'Kritikalitas Layanan (BIA 1.0)',
                'formulir' => 'Formulir 9',
                'deskripsi' => 'Kuesioner 30 kriteria untuk menghitung skor kritikalitas dan kesimpulan kebutuhan BCP/DRP.',
                'status_text' => $kritikalitas ? ($jmlKriteriaDijawab . '/30 kriteria (' . $kritikalitas->kesimpulan . ')') : 'Belum dinilai (0/30)',
                'done' => $step5aDone,
                'url' => route('mkb.kritikalitas.form', $k),
            ],
            [
                'no' => '5B',
                'aspek' => 2,
                'judul' => 'Analisis Dampak Bisnis (BIA 1.1)',
                'formulir' => 'Formulir 10',
                'deskripsi' => 'Daftar potensi gangguan, batas waktu berhenti (MTPD), target waktu pulih (RTO), & 3 skenario.',
                'status_text' => $jmlDampak . ' skenario gangguan',
                'done' => $step5bDone,
                'url' => route('mkb.dampak.index', $k),
            ],
            [
                'no' => '6',
                'aspek' => 3,
                'judul' => 'Strategi & Langkah Pemulihan (BCS)',
                'formulir' => 'Formulir 11',
                'deskripsi' => 'Rincian langkah kerja pemulihan berurutan untuk setiap potensi gangguan dari Formulir 10.',
                'status_text' => $jmlStrategi . ' dari ' . $jmlDampak . ' gangguan memiliki strategi',
                'done' => $step6Done,
                'url' => route('mkb.strategi.form', $k),
            ],
            [
                'no' => '7 & 8',
                'aspek' => 4,
                'judul' => 'Simulasi Uji Coba & Evaluasi Pembelajaran',
                'formulir' => 'Formulir 12 & 13',
                'deskripsi' => 'Pelaksanaan latihan/simulasi pemulihan, pencatatan waktu aktual, kendala, dan rencana perbaikan.',
                'status_text' => $jmlUjiCoba . ' uji coba & ' . $jmlEvaluasi . ' evaluasi',
                'done' => $step7Done && $step8Done,
                'url' => route('mkb.uji-coba.index', $k),
            ],
        ];

        $completedCount = collect($steps)->where('done', true)->count();
        $totalSteps = count($steps);
        $nextStep = collect($steps)->firstWhere('done', false) ?? $steps[0];

        return view('livewire.mkb.konteks.hub', [
            'isEditable'       => $k->isEditableByOperator() && ! $user->isAdmin(),
            'availableKonteks' => $availableKonteks,
            'kritikalitas'     => $kritikalitas,
            'steps'            => $steps,
            'completedCount'   => $completedCount,
            'totalSteps'       => $totalSteps,
            'nextStep'         => $nextStep,
            'breadcrumb'       => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $k->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks ' . $k->tahun_penilaian => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks'       => $k,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
