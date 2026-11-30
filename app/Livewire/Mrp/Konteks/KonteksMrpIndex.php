<?php

namespace App\Livewire\Mrp\Konteks;

use App\Models\Layanan;
use App\Models\MrpKonteks;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KonteksMrpIndex extends Component
{
    public ?Layanan $activeLayanan = null;

    // ─── State modal buat konteks baru ────────────────────────────────────────
    public bool $showCreateModal = false;

    public int $newTahun = 0;

    public ?int $selectedLayananId = null;

    public function mount(?Layanan $layanan = null): void
    {
        $this->newTahun = \App\Services\LayananProgresService::resolveTahunAktif();

        $user = auth()->user();

        if ($layanan && $layanan->exists) {
            if ($user->isOperator() && $layanan->created_by !== $user->id) {
                abort(403, 'Anda tidak memiliki akses ke layanan perangkat daerah lain.');
            }
            $this->activeLayanan = $layanan;
            $this->selectedLayananId = $layanan->id;

            return;
        }

        $layananId = session('active_layanan_id');
        if ($layananId) {
            $query = Layanan::query();
            if ($user->isOperator()) {
                $query->where('created_by', $user->id);
            }
            $this->activeLayanan = $query->find($layananId);
            $this->selectedLayananId = $this->activeLayanan?->id;
        }
    }

    public function createKonteks(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isOperator() && ! $user->isAdmin())) {
            abort(403);
        }

        $targetLayanan = $this->activeLayanan;
        if (! $targetLayanan && $this->selectedLayananId) {
            $q = Layanan::query();
            if ($user->isOperator()) {
                $q->where('created_by', $user->id);
            }
            $targetLayanan = $q->find($this->selectedLayananId);
        }

        if (! $targetLayanan) {
            $this->addError('newTahun', 'Silakan pilih layanan terlebih dahulu.');

            return;
        }

        $this->validate([
            'newTahun' => [
                'required',
                'integer',
                'min:2020',
                'max:2099',
                Rule::unique('mrp_konteks', 'tahun_penilaian')
                    ->where('layanan_id', $targetLayanan->id)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'newTahun.unique' => 'Dokumen Manajemen Relasi Pengguna (MRP) untuk Tahun Penilaian ini sudah ada.',
        ]);

        $konteks = MrpKonteks::create([
            'layanan_id'      => $targetLayanan->id,
            'tahun_penilaian' => $this->newTahun,
            'created_by'      => $user->id,
        ]);

        $this->showCreateModal = false;
        session()->flash('success', 'Dokumen Konteks MRP tahun ' . $this->newTahun . ' berhasil dibuat.');
        $this->redirect(route('konteks-mrp.form', $konteks), navigate: true);
    }

    public function deleteKonteks(int $id): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isOperator() && ! $user->isAdmin())) {
            abort(403);
        }

        $query = MrpKonteks::query();
        if ($user->isOperator()) {
            $query->whereHas('layanan', fn ($q) => $q->where('created_by', $user->id));
        }

        $konteks = $query->findOrFail($id);
        $konteks->delete();

        $pesan = 'Dokumen Konteks MRP berhasil dipindahkan ke Tempat Sampah.';
        session()->flash('success', $pesan);
        $this->dispatch('notify', message: $pesan, title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();

        $query = MrpKonteks::with(['layanan.creator'])
            ->withCount(['permintaanLayanan', 'kueri', 'insiden', 'masalah']);

        if ($user->isOperator()) {
            $query->whereHas('layanan', fn ($q) => $q->where('created_by', $user->id));
        }

        if ($this->activeLayanan) {
            $query->where('layanan_id', $this->activeLayanan->id);
        }

        $konteks = $query->orderByDesc('tahun_penilaian')->get();

        $layananOptions = collect();
        if (! $this->activeLayanan) {
            $layananQuery = Layanan::with('creator')->orderBy('nama_layanan');
            if ($user->isOperator()) {
                $layananQuery->where('created_by', $user->id);
            }
            $layananOptions = $layananQuery->get();
        }

        return view('livewire.mrp.konteks.index', [
            'konteks'        => $konteks,
            'layananOptions' => $layananOptions,
            'breadcrumb'     => [
                'Manajemen Relasi Pengguna' => $user->isAdmin() && $this->activeLayanan
                    ? route('admin.review.mrp.konteks', $this->activeLayanan->id)
                    : route('konteks-mrp.index'),
                ($this->activeLayanan ? $this->activeLayanan->nama_layanan : 'Daftar Konteks') => null,
            ],
        ]);
    }
}
