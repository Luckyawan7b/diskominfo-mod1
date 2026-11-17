<?php

namespace App\Livewire\Mrp\Insiden;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class InsidenIndex extends Component
{
    public MrpKonteks $konteks;

    public string $search = '';

    public string $filterPrioritas = '';

    public string $filterStatus = '';

    public string $filterBerulang = '';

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

    public function deleteInsiden(int $id): void
    {
        $this->ensureEditable();

        $item = MrpInsiden::where('mrp_konteks_id', $this->konteks->id)->findOrFail($id);
        $item->delete();

        $this->dispatch('notify', message: 'Data Insiden (' . $item->id_insiden . ') berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $query = $this->konteks->insiden()->with(['kueriAsal', 'masalah']);

        if (filled($this->search)) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('id_insiden', 'like', $term)
                    ->orWhere('deskripsi_insiden', 'like', $term)
                    ->orWhere('diagnosa_awal', 'like', $term)
                    ->orWhere('eskalasi', 'like', $term)
                    ->orWhere('tindakan', 'like', $term);
            });
        }

        if (filled($this->filterPrioritas)) {
            $query->where('prioritas', $this->filterPrioritas);
        }

        if (filled($this->filterStatus)) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterBerulang === 'ya') {
            $query->where('apakah_berulang', true);
        } elseif ($this->filterBerulang === 'tidak') {
            $query->where('apakah_berulang', false);
        }

        $items = $query->orderByDesc('waktu_terdeteksi')->orderByDesc('id')->get();

        return view('livewire.mrp.insiden.index', [
            'isEditable'       => $this->konteks->isEditableBy($user),
            'items'            => $items,
            'prioritasOptions' => MrpInsiden::PRIORITAS_OPTIONS,
            'statusOptions'    => MrpInsiden::STATUS_OPTIONS,
            'tabel3e'          => MrpInsiden::TABEL_3E_PRIORITAS,
            'tabel3f'          => MrpInsiden::TABEL_3F_STATUS,
            'breadcrumb'       => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 3b: Manajemen Insiden' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
