<?php

namespace App\Livewire\Mkb\Bia;

use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\RefKriteriaBia;
use App\Services\MkbKritikalitasCalculator;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KritikalitasForm extends Component
{
    public MkbKonteks $konteks;

    public string $nama_layanan_tik = '';

    public string $instansi = '';

    public string $layanan_pendukung = '';

    /**
     * Keyed by ref_kriteria_bia_id:
     * [
     *   'pilihan' => string,
     *   'skor_pilihan' => int|null,
     *   'bobot' => int,
     *   'kategori' => string,
     *   'nilai_tertimbang' => float,
     *   'keterangan' => string,
     * ]
     */
    public array $answers = [];

    public array $rekap = [
        'skor_dampak_operasional' => 0.0,
        'skor_ketergantungan_pengguna' => 0.0,
        'skor_solusi_alternatif' => 0.0,
        'skor_ketergantungan_sistem' => 0.0,
        'total_nilai' => 0.0,
        'persentase_nilai' => 0.0,
        'kesimpulan' => MkbKritikalitas::KESIMPULAN_NON_BCP_DRP,
    ];

    public string $activeCategory = 'all';

    public function mount(MkbKonteks $konteks): void
    {
        $this->konteks = $konteks;

        if (RefKriteriaBia::count() === 0) {
            app(RefKriteriaBiaSeeder::class)->run();
        }

        $this->loadData();
    }

    private function ensureEditable(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            abort(403, 'Dokumen dalam mode read-only.');
        }
    }

    public function loadData(): void
    {
        $kritikalitas = $this->konteks->kritikalitas()->with('details')->first();
        $layanan = $this->konteks->layanan;

        $this->nama_layanan_tik = $kritikalitas?->nama_layanan_tik
            ?: ($this->konteks->nama_layanan_prioritas ?: ($layanan?->nama_layanan ?? ''));
        $this->instansi = $kritikalitas?->instansi
            ?: ($this->konteks->nama_instansi ?: ($layanan?->creator?->nama_dinas ?: ($layanan?->unit_pelaksana ?? '')));
        $this->layanan_pendukung = $kritikalitas?->layanan_pendukung
            ?: ($this->konteks->ekosistem_pemdi ?? '');

        $existingDetails = $kritikalitas
            ? $kritikalitas->details->keyBy('ref_kriteria_bia_id')
            : collect();

        $kriterias = RefKriteriaBia::orderBy('urutan_global')->get();
        $calculator = app(MkbKritikalitasCalculator::class);

        $this->answers = [];
        foreach ($kriterias as $k) {
            /** @var MkbKritikalitasDetail|null $det */
            $det = $existingDetails->get($k->id);
            $skor = $det !== null ? (int) $det->skor_pilihan : null;
            $nilai = $skor !== null ? $calculator->hitungNilaiTertimbang((int) $k->bobot, $skor) : 0.0;

            $this->answers[$k->id] = [
                'pilihan' => $det?->pilihan ?? '',
                'skor_pilihan' => $skor,
                'bobot' => (int) $k->bobot,
                'kategori' => $k->kategori,
                'nilai_tertimbang' => $nilai,
                'keterangan' => $det?->keterangan ?? '',
            ];
        }

        $this->recalculate();
    }

    public function selectOption(int $kriteriaId, string $pilihan, int $skor): void
    {
        $this->ensureEditable();

        if (! isset($this->answers[$kriteriaId])) {
            return;
        }

        $bobot = (int) $this->answers[$kriteriaId]['bobot'];
        $calculator = app(MkbKritikalitasCalculator::class);

        $this->answers[$kriteriaId]['pilihan'] = $pilihan;
        $this->answers[$kriteriaId]['skor_pilihan'] = $skor;
        $this->answers[$kriteriaId]['nilai_tertimbang'] = $calculator->hitungNilaiTertimbang($bobot, $skor);

        $this->recalculate();
        $this->persistDraft();
    }

    public function clearOption(int $kriteriaId): void
    {
        $this->ensureEditable();

        if (! isset($this->answers[$kriteriaId])) {
            return;
        }

        $this->answers[$kriteriaId]['pilihan'] = '';
        $this->answers[$kriteriaId]['skor_pilihan'] = null;
        $this->answers[$kriteriaId]['nilai_tertimbang'] = 0.0;
        $this->answers[$kriteriaId]['keterangan'] = '';

        $this->recalculate();
        $this->persistDraft();

        $this->dispatch('notify', message: 'Pilihan pada kriteria berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function updatedAnswers(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isAdmin() && $this->konteks->isEditableByOperator()) {
            $this->persistDraft();
        }
    }

    public function saveAndNext(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isAdmin() && $this->konteks->isEditableByOperator()) {
            $this->persistDraft();
        }
        $this->redirect(route('mkb.dampak.index', $this->konteks), navigate: false);
    }

    private function persistDraft(): void
    {
        $this->recalculate();
        if ($this->answeredCount === 0 && ! $this->konteks->kritikalitas()->exists()) {
            return;
        }

        $layanan = $this->konteks->layanan;
        $namaLayanan = trim($this->nama_layanan_tik) ?: ($this->konteks->nama_layanan_prioritas ?: ($layanan?->nama_layanan ?: 'Layanan Digital'));
        $instansi = trim($this->instansi) ?: ($this->konteks->nama_instansi ?: ($layanan?->creator?->nama_dinas ?: ($layanan?->unit_pelaksana ?: 'Perangkat Daerah')));
        $calculator = app(MkbKritikalitasCalculator::class);

        DB::transaction(function () use ($calculator, $namaLayanan, $instansi) {
            $kritikalitas = MkbKritikalitas::updateOrCreate(
                ['mkb_konteks_id' => $this->konteks->id],
                [
                    'nama_layanan_tik' => $namaLayanan,
                    'instansi' => $instansi,
                    'layanan_pendukung' => filled($this->layanan_pendukung) ? trim($this->layanan_pendukung) : null,
                    'skor_dampak_operasional' => $this->rekap['skor_dampak_operasional'],
                    'skor_ketergantungan_pengguna' => $this->rekap['skor_ketergantungan_pengguna'],
                    'skor_solusi_alternatif' => $this->rekap['skor_solusi_alternatif'],
                    'skor_ketergantungan_sistem' => $this->rekap['skor_ketergantungan_sistem'],
                    'total_nilai' => $this->rekap['total_nilai'],
                    'persentase_nilai' => $this->rekap['persentase_nilai'],
                    'kesimpulan' => $this->rekap['kesimpulan'],
                ]
            );

            $savedKriteriaIds = [];
            foreach ($this->answers as $kriteriaId => $ans) {
                if ($ans['skor_pilihan'] === null || $ans['pilihan'] === '') {
                    continue;
                }

                $nilai = $calculator->hitungNilaiTertimbang((int) $ans['bobot'], (int) $ans['skor_pilihan']);

                MkbKritikalitasDetail::updateOrCreate(
                    [
                        'mkb_kritikalitas_id' => $kritikalitas->id,
                        'ref_kriteria_bia_id' => (int) $kriteriaId,
                    ],
                    [
                        'pilihan' => $ans['pilihan'],
                        'skor_pilihan' => (int) $ans['skor_pilihan'],
                        'bobot' => (int) $ans['bobot'],
                        'nilai_tertimbang' => $nilai,
                        'keterangan' => filled($ans['keterangan'] ?? null) ? trim($ans['keterangan']) : null,
                    ]
                );

                $savedKriteriaIds[] = (int) $kriteriaId;
            }

            if (! empty($savedKriteriaIds)) {
                MkbKritikalitasDetail::where('mkb_kritikalitas_id', $kritikalitas->id)
                    ->whereNotIn('ref_kriteria_bia_id', $savedKriteriaIds)
                    ->delete();
            } else {
                MkbKritikalitasDetail::where('mkb_kritikalitas_id', $kritikalitas->id)->delete();
            }

            $calculator->sinkronkanHeader($kritikalitas);
        });
    }

    public function recalculate(): void
    {
        $calculator = app(MkbKritikalitasCalculator::class);
        $items = [];

        foreach ($this->answers as $ans) {
            if ($ans['skor_pilihan'] !== null && $ans['pilihan'] !== '') {
                $items[] = [
                    'kategori' => $ans['kategori'],
                    'bobot' => (int) $ans['bobot'],
                    'skor_pilihan' => (int) $ans['skor_pilihan'],
                ];
            }
        }

        $this->rekap = $calculator->hitungRekap($items);
    }

    public function getAnsweredCountProperty(): int
    {
        return collect($this->answers)
            ->filter(fn (array $a) => $a['skor_pilihan'] !== null && $a['pilihan'] !== '')
            ->count();
    }

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'nama_layanan_tik' => ['required', 'string', 'max:191'],
            'instansi' => ['required', 'string', 'max:191'],
            'layanan_pendukung' => ['nullable', 'string', 'max:4000'],
        ], [
            'nama_layanan_tik.required' => 'Nama Layanan / Sistem TIK wajib diisi.',
            'instansi.required' => 'Nama Instansi / Perangkat Daerah wajib diisi.',
        ]);

        $this->recalculate();
        $calculator = app(MkbKritikalitasCalculator::class);

        DB::transaction(function () use ($calculator) {
            $kritikalitas = MkbKritikalitas::updateOrCreate(
                ['mkb_konteks_id' => $this->konteks->id],
                [
                    'nama_layanan_tik' => trim($this->nama_layanan_tik),
                    'instansi' => trim($this->instansi),
                    'layanan_pendukung' => filled($this->layanan_pendukung) ? trim($this->layanan_pendukung) : null,
                    'skor_dampak_operasional' => $this->rekap['skor_dampak_operasional'],
                    'skor_ketergantungan_pengguna' => $this->rekap['skor_ketergantungan_pengguna'],
                    'skor_solusi_alternatif' => $this->rekap['skor_solusi_alternatif'],
                    'skor_ketergantungan_sistem' => $this->rekap['skor_ketergantungan_sistem'],
                    'total_nilai' => $this->rekap['total_nilai'],
                    'persentase_nilai' => $this->rekap['persentase_nilai'],
                    'kesimpulan' => $this->rekap['kesimpulan'],
                ]
            );

            $savedKriteriaIds = [];
            foreach ($this->answers as $kriteriaId => $ans) {
                if ($ans['skor_pilihan'] === null || $ans['pilihan'] === '') {
                    continue;
                }

                $nilai = $calculator->hitungNilaiTertimbang((int) $ans['bobot'], (int) $ans['skor_pilihan']);

                MkbKritikalitasDetail::updateOrCreate(
                    [
                        'mkb_kritikalitas_id' => $kritikalitas->id,
                        'ref_kriteria_bia_id' => (int) $kriteriaId,
                    ],
                    [
                        'pilihan' => $ans['pilihan'],
                        'skor_pilihan' => (int) $ans['skor_pilihan'],
                        'bobot' => (int) $ans['bobot'],
                        'nilai_tertimbang' => $nilai,
                        'keterangan' => filled($ans['keterangan'] ?? null) ? trim($ans['keterangan']) : null,
                    ]
                );

                $savedKriteriaIds[] = (int) $kriteriaId;
            }

            if (! empty($savedKriteriaIds)) {
                MkbKritikalitasDetail::where('mkb_kritikalitas_id', $kritikalitas->id)
                    ->whereNotIn('ref_kriteria_bia_id', $savedKriteriaIds)
                    ->delete();
            } else {
                MkbKritikalitasDetail::where('mkb_kritikalitas_id', $kritikalitas->id)->delete();
            }

            $calculator->sinkronkanHeader($kritikalitas);
        });

        $this->dispatch('notify', message: 'Formulir 9 (Penilaian Kritikalitas Layanan / BIA 1.0) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $groupedKriteria = RefKriteriaBia::orderBy('urutan_global')
            ->get()
            ->groupBy('kategori');

        return view('livewire.mkb.bia.kritikalitas-form', [
            'isEditable' => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'groupedKriteria' => $groupedKriteria,
            'kategoriLabels' => RefKriteriaBia::KATEGORI_LABELS,
            'answeredCount' => $this->answeredCount,
            'totalKriteria' => count($this->answers),
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks '.$this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'Formulir 9: Kritikalitas Layanan (BIA 1.0)' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks' => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
