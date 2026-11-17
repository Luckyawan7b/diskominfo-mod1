<?php

namespace App\Livewire\Mrp\Kueri;

use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KueriIndex extends Component
{
    public MrpKonteks $konteks;

    public string $search = '';

    public string $filterJenis = '';

    public string $filterUrgensi = '';

    public string $filterStatus = '';

    public string $filterInsiden = '';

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

    public function deleteKueri(int $id): void
    {
        $this->ensureEditable();

        $item = MrpKueri::where('mrp_konteks_id', $this->konteks->id)->findOrFail($id);
        $item->delete();

        $this->dispatch('notify', message: 'Data Kueri (' . $item->id_kueri . ') berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $query = $this->konteks->kueri()->with('insiden');

        if (filled($this->search)) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('id_kueri', 'like', $term)
                    ->orWhere('judul', 'like', $term)
                    ->orWhere('id_pengguna', 'like', $term)
                    ->orWhere('cakupan_layanan', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('pic', 'like', $term);
            });
        }

        if (filled($this->filterJenis)) {
            $query->where('jenis', $this->filterJenis);
        }

        if (filled($this->filterUrgensi)) {
            $query->where('urgensi', $this->filterUrgensi);
        }

        if (filled($this->filterStatus)) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterInsiden === 'ya') {
            $query->where('apakah_insiden', true);
        } elseif ($this->filterInsiden === 'tidak') {
            $query->where('apakah_insiden', false);
        }

        $items = $query->orderByDesc('waktu_masuk')->orderByDesc('id')->get();

        return view('livewire.mrp.kueri.index', [
            'isEditable'     => $this->konteks->isEditableBy($user),
            'items'          => $items,
            'jenisOptions'   => MrpKueri::JENIS_OPTIONS,
            'urgensiOptions' => MrpKueri::URGENSI_OPTIONS,
            'statusOptions'  => MrpKueri::STATUS_OPTIONS,
            'tabel3a'        => MrpKueri::TABEL_3A_JENIS,
            'tabel3b'        => MrpKueri::TABEL_3B_URGENSI,
            'tabel3c'        => MrpKueri::TABEL_3C_STATUS,
            'breadcrumb'     => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 3a: Kueri & Keluhan' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
