<?php

namespace App\Livewire\Mrp\Masalah;

use App\Models\MrpKonteks;
use App\Models\MrpMasalah;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class MasalahIndex extends Component
{
    public MrpKonteks $konteks;

    public string $search = '';

    public string $filterPrioritas = '';

    public string $filterStatus = '';

    public string $filterPerubahan = '';

    public function mount(MrpKonteks $konteks): void
    {
        $this->konteks = $konteks->loadMissing('layanan.creator');
    }

    private function ensureEditable(): void
    {
        if (! $this->konteks->isEditableBy(auth()->user())) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
    }

    public function deleteMasalah(int $id): void
    {
        $this->ensureEditable();

        $item = MrpMasalah::where('mrp_konteks_id', $this->konteks->id)->findOrFail($id);
        $item->delete();

        $this->dispatch('notify', message: 'Data Masalah (' . $item->id_masalah . ') berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $query = $this->konteks->masalah()->with('insiden');

        if (filled($this->search)) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('id_masalah', 'like', $term)
                    ->orWhere('diagnosa_akar_masalah', 'like', $term)
                    ->orWhere('deskripsi_akar_masalah', 'like', $term)
                    ->orWhere('solusi_sementara', 'like', $term)
                    ->orWhere('solusi_permanen', 'like', $term)
                    ->orWhere('deskripsi_perubahan', 'like', $term);
            });
        }

        if (filled($this->filterPrioritas)) {
            $query->where('prioritas', $this->filterPrioritas);
        }

        if (filled($this->filterStatus)) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterPerubahan === 'ya') {
            $query->where('apakah_memerlukan_perubahan', true);
        } elseif ($this->filterPerubahan === 'tidak') {
            $query->where('apakah_memerlukan_perubahan', false);
        }

        $items = $query->orderByDesc('id')->get();

        return view('livewire.mrp.masalah.index', [
            'isEditable'          => $this->konteks->isEditableBy($user),
            'items'               => $items,
            'prioritasOptions'    => MrpMasalah::PRIORITAS_OPTIONS,
            'statusOptions'       => MrpMasalah::STATUS_OPTIONS,
            'prioritasKeterangan' => MrpMasalah::PRIORITAS_KETERANGAN,
            'statusKeterangan'    => MrpMasalah::STATUS_KETERANGAN,
            'breadcrumb'          => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 3c: Manajemen Masalah' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
