<?php

namespace App\Livewire\Mrp\Insiden;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Services\MrpIdGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class InsidenForm extends Component
{
    public MrpKonteks $konteks;

    public ?MrpInsiden $insiden = null;

    // Form 3b fields
    public string $id_insiden = '';

    public string $waktu_terdeteksi = '';

    public string $deskripsi_insiden = '';

    public string $prioritas = MrpInsiden::PRIORITAS_TINGGI;

    public string $diagnosa_awal = '';

    public string $eskalasi = '';

    public string $tindakan = '';

    public string $target_waktu_selesai = '';

    public string $status = MrpInsiden::STATUS_DILAPORKAN;

    public string $waktu_selesai = '';

    public string $realisasi_penyelesaian = '';

    public bool $apakah_berulang = false;

    /** @var array<int, int> */
    public array $selectedKueriIds = [];

    // Pengaitan ke Form 3c (Masalah)
    public string $mode_masalah = 'none'; // 'none' | 'existing' | 'create_new'

    public ?int $mrp_masalah_id = null;

    public function mount(MrpKonteks $konteks, ?MrpInsiden $insiden = null): void
    {
        $this->konteks = $konteks->loadMissing('layanan.creator');

        if ($insiden && $insiden->exists) {
            if ((int) $insiden->mrp_konteks_id !== (int) $konteks->id) {
                abort(404);
            }
            $this->insiden = $insiden;
            $this->fillFromModel($insiden);
        } else {
            $this->id_insiden = app(MrpIdGenerator::class)->generateInsidenId((int) $konteks->tahun_penilaian);
            $this->waktu_terdeteksi = now()->format('Y-m-d\TH:i');
        }
    }

    private function fillFromModel(MrpInsiden $m): void
    {
        $this->id_insiden = $m->id_insiden;
        $this->waktu_terdeteksi = $m->waktu_terdeteksi ? $m->waktu_terdeteksi->format('Y-m-d\TH:i') : '';
        $this->deskripsi_insiden = $m->deskripsi_insiden ?? '';
        $this->prioritas = $m->prioritas ?: MrpInsiden::PRIORITAS_TINGGI;
        $this->diagnosa_awal = $m->diagnosa_awal ?? '';
        $this->eskalasi = $m->eskalasi ?? '';
        $this->tindakan = $m->tindakan ?? '';
        $this->target_waktu_selesai = $m->target_waktu_selesai ? $m->target_waktu_selesai->format('Y-m-d\TH:i') : '';
        $this->status = $m->status ?: MrpInsiden::STATUS_DILAPORKAN;
        $this->waktu_selesai = $m->waktu_selesai ? $m->waktu_selesai->format('Y-m-d\TH:i') : '';
        $this->realisasi_penyelesaian = $m->realisasi_penyelesaian ?? '';
        $this->apakah_berulang = (bool) $m->apakah_berulang;

        $this->selectedKueriIds = $m->kueriAsal()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->mrp_masalah_id = $m->mrp_masalah_id;
        $this->mode_masalah = $m->mrp_masalah_id ? 'existing' : 'none';
    }

    private function ensureEditable(): void
    {
        if (! $this->konteks->isEditableBy(auth()->user())) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
    }

    public function updatedWaktuSelesai(): void
    {
        $this->hitungRealisasiOtomatis();
    }

    public function updatedWaktuTerdeteksi(): void
    {
        $this->hitungRealisasiOtomatis();
    }

    public function hitungRealisasiOtomatis(): void
    {
        if (filled($this->waktu_terdeteksi) && filled($this->waktu_selesai)) {
            $hasil = MrpIdGenerator::hitungRealisasiWaktu($this->waktu_terdeteksi, $this->waktu_selesai);
            if ($hasil) {
                $this->realisasi_penyelesaian = $hasil;
            }
        }
    }

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'waktu_terdeteksi'       => ['required', 'date'],
            'deskripsi_insiden'      => ['required', 'string', 'max:4000'],
            'prioritas'              => ['required', Rule::in(MrpInsiden::PRIORITAS_OPTIONS)],
            'diagnosa_awal'          => ['nullable', 'string', 'max:4000'],
            'eskalasi'               => ['nullable', 'string', 'max:255'],
            'tindakan'               => ['nullable', 'string', 'max:4000'],
            'target_waktu_selesai'   => ['nullable', 'date'],
            'status'                 => ['required', Rule::in(MrpInsiden::STATUS_OPTIONS)],
            'waktu_selesai'          => ['nullable', 'date'],
            'realisasi_penyelesaian' => ['nullable', 'string', 'max:100'],
            'apakah_berulang'        => ['boolean'],
            'selectedKueriIds'       => ['array'],
        ], [
            'waktu_terdeteksi.required'  => 'Waktu terdeteksi insiden wajib diisi.',
            'deskripsi_insiden.required' => 'Deskripsi insiden wajib diisi.',
        ]);

        DB::transaction(function () {
            $masalahId = null;

            if ($this->mode_masalah === 'create_new') {
                $newMasalah = MrpMasalah::create([
                    'mrp_konteks_id'              => $this->konteks->id,
                    'diagnosa_akar_masalah'       => filled($this->diagnosa_awal) ? trim($this->diagnosa_awal) : trim($this->deskripsi_insiden),
                    'deskripsi_akar_masalah'      => trim($this->deskripsi_insiden),
                    'prioritas'                   => $this->prioritas,
                    'solusi_sementara'            => filled($this->tindakan) ? trim($this->tindakan) : null,
                    'status'                      => MrpMasalah::STATUS_TERIDENTIFIKASI,
                    'apakah_memerlukan_perubahan' => false,
                    'created_by'                  => auth()->id(),
                    'updated_by'                  => auth()->id(),
                ]);
                $masalahId = $newMasalah->id;
            } elseif ($this->mode_masalah === 'existing' && $this->mrp_masalah_id) {
                $validMasalah = MrpMasalah::where('mrp_konteks_id', $this->konteks->id)
                    ->find($this->mrp_masalah_id);
                $masalahId = $validMasalah?->id;
            }

            $payload = [
                'mrp_konteks_id'         => $this->konteks->id,
                'mrp_masalah_id'         => $masalahId,
                'waktu_terdeteksi'       => $this->waktu_terdeteksi,
                'deskripsi_insiden'      => trim($this->deskripsi_insiden),
                'prioritas'              => $this->prioritas,
                'diagnosa_awal'          => filled($this->diagnosa_awal) ? trim($this->diagnosa_awal) : null,
                'eskalasi'               => filled($this->eskalasi) ? trim($this->eskalasi) : null,
                'tindakan'               => filled($this->tindakan) ? trim($this->tindakan) : null,
                'target_waktu_selesai'   => filled($this->target_waktu_selesai) ? $this->target_waktu_selesai : null,
                'status'                 => $this->status,
                'waktu_selesai'          => filled($this->waktu_selesai) ? $this->waktu_selesai : null,
                'realisasi_penyelesaian' => filled($this->realisasi_penyelesaian) ? trim($this->realisasi_penyelesaian) : null,
                'apakah_berulang'        => $this->apakah_berulang,
            ];

            if ($this->insiden && $this->insiden->exists) {
                $this->insiden->update($payload);
                session()->flash('success', 'Data Insiden (' . $this->insiden->id_insiden . ') berhasil diperbarui.');
            } else {
                $payload['created_by'] = auth()->id();
                $payload['updated_by'] = auth()->id();
                $this->insiden = MrpInsiden::create($payload);
                session()->flash('success', 'Data Insiden baru (' . $this->insiden->id_insiden . ') berhasil ditambahkan.');
            }

            // Sinkronisasi dua arah dengan Kueri Asal (Form 3a)
            $cleanIds = array_map('intval', $this->selectedKueriIds);

            // Lepaskan kueri yang tadinya terkait ke insiden ini tapi di-uncheck
            MrpKueri::where('mrp_konteks_id', $this->konteks->id)
                ->where('mrp_insiden_id', $this->insiden->id)
                ->whereNotIn('id', $cleanIds)
                ->update(['mrp_insiden_id' => null]);

            // Kaitkan kueri yang dicentang ke insiden ini
            if ($cleanIds !== []) {
                MrpKueri::where('mrp_konteks_id', $this->konteks->id)
                    ->whereIn('id', $cleanIds)
                    ->update([
                        'apakah_insiden' => true,
                        'mrp_insiden_id' => $this->insiden->id,
                    ]);
            }
        });

        $this->redirect(route('mrp.insiden.index', $this->konteks), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $daftarKueri = $this->konteks->kueri()
            ->with('insiden')
            ->orderByDesc('waktu_masuk')
            ->get();

        $daftarMasalah = $this->konteks->masalah()->orderByDesc('id')->get();

        return view('livewire.mrp.insiden.form', [
            'isEditable'       => $this->konteks->isEditableBy($user),
            'prioritasOptions' => MrpInsiden::PRIORITAS_OPTIONS,
            'statusOptions'    => MrpInsiden::STATUS_OPTIONS,
            'daftarKueri'      => $daftarKueri,
            'daftarMasalah'    => $daftarMasalah,
            'breadcrumb'       => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 3b: Manajemen Insiden' => route('mrp.insiden.index', $this->konteks),
                $this->insiden?->exists ? 'Edit ' . $this->insiden->id_insiden : 'Tambah Insiden' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
