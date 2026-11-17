<?php

namespace App\Livewire\Mrp\PermintaanLayanan;

use App\Models\MrpKonteks;
use App\Models\MrpPermintaanLayanan;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PermintaanLayananIndex extends Component
{
    public MrpKonteks $konteks;

    public string $search = '';

    public string $filterStatus = '';

    public string $filterUrgensi = '';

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

    public function deletePermintaan(int $id): void
    {
        $this->ensureEditable();

        $item = MrpPermintaanLayanan::where('mrp_konteks_id', $this->konteks->id)->findOrFail($id);
        $item->delete();

        $this->dispatch('notify', message: 'Data Permintaan Layanan (' . $item->id_request . ') berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $query = $this->konteks->permintaanLayanan();

        if (filled($this->search)) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('id_request', 'like', $term)
                    ->orWhere('id_pengguna', 'like', $term)
                    ->orWhere('cakupan_layanan', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('no_hp', 'like', $term)
                    ->orWhere('pic', 'like', $term);
            });
        }

        if (filled($this->filterStatus)) {
            $query->where('status', $this->filterStatus);
        }

        if (filled($this->filterUrgensi)) {
            $query->where('urgensi', $this->filterUrgensi);
        }

        $items = $query->orderByDesc('waktu_masuk')->orderByDesc('id')->get();

        return view('livewire.mrp.permintaan-layanan.index', [
            'isEditable'    => $this->konteks->isEditableBy($user),
            'items'         => $items,
            'statusOptions' => MrpPermintaanLayanan::STATUS_OPTIONS,
            'urgensiOptions' => MrpPermintaanLayanan::URGENSI_OPTIONS,
            'tabel2a'       => MrpPermintaanLayanan::TABEL_2A_URGENSI,
            'tabel2b'       => MrpPermintaanLayanan::TABEL_2B_STATUS,
            'breadcrumb'    => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 2: Permintaan Layanan' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
