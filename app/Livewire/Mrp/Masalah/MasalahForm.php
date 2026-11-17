<?php

namespace App\Livewire\Mrp\Masalah;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpMasalah;
use App\Services\MrpIdGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class MasalahForm extends Component
{
    public MrpKonteks $konteks;

    public ?MrpMasalah $masalah = null;

    public string $id_masalah = '';

    public string $diagnosa_akar_masalah = '';

    public string $deskripsi_akar_masalah = '';

    public string $prioritas = MrpMasalah::PRIORITAS_TINGGI;

    public string $solusi_sementara = '';

    public string $solusi_permanen = '';

    public string $target_waktu_selesai = '';

    public string $status = MrpMasalah::STATUS_TERIDENTIFIKASI;

    public bool $apakah_memerlukan_perubahan = false;

    public string $deskripsi_perubahan = '';

    /** @var array<int, int> */
    public array $selectedInsidenIds = [];

    public function mount(MrpKonteks $konteks, ?MrpMasalah $masalah = null): void
    {
        $this->konteks = $konteks->loadMissing('layanan.creator');

        if ($masalah && $masalah->exists) {
            if ((int) $masalah->mrp_konteks_id !== (int) $konteks->id) {
                abort(404);
            }
            $this->masalah = $masalah;
            $this->fillFromModel($masalah);
        } else {
            $this->id_masalah = app(MrpIdGenerator::class)->generateMasalahId((int) $konteks->tahun_penilaian);
        }
    }

    private function fillFromModel(MrpMasalah $m): void
    {
        $this->id_masalah = $m->id_masalah;
        $this->diagnosa_akar_masalah = $m->diagnosa_akar_masalah ?? '';
        $this->deskripsi_akar_masalah = $m->deskripsi_akar_masalah ?? '';
        $this->prioritas = $m->prioritas ?: MrpMasalah::PRIORITAS_TINGGI;
        $this->solusi_sementara = $m->solusi_sementara ?? '';
        $this->solusi_permanen = $m->solusi_permanen ?? '';
        $this->target_waktu_selesai = $m->target_waktu_selesai ? $m->target_waktu_selesai->format('Y-m-d') : '';
        $this->status = $m->status ?: MrpMasalah::STATUS_TERIDENTIFIKASI;
        $this->apakah_memerlukan_perubahan = (bool) $m->apakah_memerlukan_perubahan;
        $this->deskripsi_perubahan = $m->deskripsi_perubahan ?? '';

        $this->selectedInsidenIds = $m->insiden()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function ensureEditable(): void
    {
        if (! $this->konteks->isEditableBy(auth()->user())) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
    }

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'diagnosa_akar_masalah'       => ['required', 'string', 'max:4000'],
            'deskripsi_akar_masalah'      => ['required', 'string', 'max:4000'],
            'prioritas'                   => ['required', Rule::in(MrpMasalah::PRIORITAS_OPTIONS)],
            'solusi_sementara'            => ['nullable', 'string', 'max:4000'],
            'solusi_permanen'             => ['nullable', 'string', 'max:4000'],
            'target_waktu_selesai'        => ['nullable', 'date'],
            'status'                      => ['required', Rule::in(MrpMasalah::STATUS_OPTIONS)],
            'apakah_memerlukan_perubahan' => ['boolean'],
            'deskripsi_perubahan'         => ['nullable', 'string', 'max:4000'],
            'selectedInsidenIds'          => ['array'],
        ], [
            'diagnosa_akar_masalah.required'  => 'Diagnosa Akar Masalah wajib diisi.',
            'deskripsi_akar_masalah.required' => 'Deskripsi Akar Masalah wajib diisi.',
        ]);

        DB::transaction(function () {
            $payload = [
                'mrp_konteks_id'              => $this->konteks->id,
                'diagnosa_akar_masalah'       => trim($this->diagnosa_akar_masalah),
                'deskripsi_akar_masalah'      => trim($this->deskripsi_akar_masalah),
                'prioritas'                   => $this->prioritas,
                'solusi_sementara'            => filled($this->solusi_sementara) ? trim($this->solusi_sementara) : null,
                'solusi_permanen'             => filled($this->solusi_permanen) ? trim($this->solusi_permanen) : null,
                'target_waktu_selesai'        => filled($this->target_waktu_selesai) ? $this->target_waktu_selesai : null,
                'status'                      => $this->status,
                'apakah_memerlukan_perubahan' => $this->apakah_memerlukan_perubahan,
                'deskripsi_perubahan'         => $this->apakah_memerlukan_perubahan && filled($this->deskripsi_perubahan)
                    ? trim($this->deskripsi_perubahan)
                    : null,
            ];

            if ($this->masalah && $this->masalah->exists) {
                $this->masalah->update($payload);
                session()->flash('success', 'Data Masalah (' . $this->masalah->id_masalah . ') berhasil diperbarui.');
            } else {
                $payload['created_by'] = auth()->id();
                $payload['updated_by'] = auth()->id();
                $this->masalah = MrpMasalah::create($payload);
                session()->flash('success', 'Data Masalah baru (' . $this->masalah->id_masalah . ') berhasil ditambahkan.');
            }

            // Sinkronisasi dua arah dengan Insiden Terkait (Form 3b)
            $cleanIds = array_map('intval', $this->selectedInsidenIds);

            MrpInsiden::where('mrp_konteks_id', $this->konteks->id)
                ->where('mrp_masalah_id', $this->masalah->id)
                ->whereNotIn('id', $cleanIds)
                ->update(['mrp_masalah_id' => null]);

            if ($cleanIds !== []) {
                MrpInsiden::where('mrp_konteks_id', $this->konteks->id)
                    ->whereIn('id', $cleanIds)
                    ->update(['mrp_masalah_id' => $this->masalah->id]);
            }
        });

        $this->redirect(route('mrp.masalah.index', $this->konteks), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $daftarInsiden = $this->konteks->insiden()
            ->with('masalah')
            ->orderByDesc('waktu_terdeteksi')
            ->get();

        return view('livewire.mrp.masalah.form', [
            'isEditable'       => $this->konteks->isEditableBy($user),
            'prioritasOptions' => MrpMasalah::PRIORITAS_OPTIONS,
            'statusOptions'    => MrpMasalah::STATUS_OPTIONS,
            'daftarInsiden'    => $daftarInsiden,
            'breadcrumb'       => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 3c: Manajemen Masalah' => route('mrp.masalah.index', $this->konteks),
                $this->masalah?->exists ? 'Edit ' . $this->masalah->id_masalah : 'Tambah Masalah' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
