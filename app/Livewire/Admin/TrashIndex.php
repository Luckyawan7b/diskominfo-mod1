<?php

namespace App\Livewire\Admin;

use App\Models\Layanan;
use App\Services\AdminTrashService;
use App\Services\LayananRingkasanData;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class TrashIndex extends Component
{
    use WithPagination;

    public string $activeTab = 'all';

    public string $search = '';

    // Untuk force delete — konfirmasi ketik ulang nama item
    public ?int $confirmingForceDeleteId = null;

    public string $confirmingForceDeleteType = '';

    public string $confirmingForceDeleteName = '';

    public string $forceDeleteInput = '';

    public array $forceDeleteRingkasan = [];

    public function updatingActiveTab(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->activeTab = 'all';
        $this->search = '';
        $this->resetPage();
    }

    // ─── Restore ─────────────────────────────────────────────────────────────

    public function restore(string $type, int $id): void
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $service = app(AdminTrashService::class);
        $modelClass = $service->resolveModel($type);
        $modelClass::onlyTrashed()->findOrFail($id)->restore();

        session()->flash('success', 'Data berhasil dipulihkan.');
        $this->dispatch('trash-count-updated', count: $service->totalCount());
    }

    // ─── Force Delete ─────────────────────────────────────────────────────────

    public function openForceDeleteModal(string $type, int $id, string $name): void
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $this->confirmingForceDeleteId = $id;
        $this->confirmingForceDeleteType = $type;
        $this->confirmingForceDeleteName = $name;
        $this->forceDeleteInput = '';
        $this->forceDeleteRingkasan = [];

        if ($type === 'layanan') {
            $layanan = Layanan::onlyTrashed()->find($id);
            if ($layanan) {
                $this->forceDeleteRingkasan = app(LayananRingkasanData::class)->untuk($layanan, denganTerhapus: true);
            }
        }
    }

    public function closeForceDeleteModal(): void
    {
        $this->confirmingForceDeleteId = null;
        $this->confirmingForceDeleteType = '';
        $this->confirmingForceDeleteName = '';
        $this->forceDeleteInput = '';
        $this->forceDeleteRingkasan = [];
    }

    public function executeForceDelete(): void
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        if ($this->forceDeleteInput !== $this->confirmingForceDeleteName) {
            $this->addError('forceDeleteInput', 'Nama tidak cocok. Ketik ulang dengan tepat untuk mengkonfirmasi.');

            return;
        }

        $service = app(AdminTrashService::class);
        $modelClass = $service->resolveModel($this->confirmingForceDeleteType);
        $modelClass::onlyTrashed()->findOrFail($this->confirmingForceDeleteId)->forceDelete();

        $this->closeForceDeleteModal();
        session()->flash('success', 'Data berhasil dihapus secara permanen.');
        $this->dispatch('trash-count-updated', count: $service->totalCount());
    }

    // ─── Render ──────────────────────────────────────────────────────────────

    public function render()
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $service = app(AdminTrashService::class);
        $countsByType = $service->countsByType();
        $countsByGroup = $service->countsByGroup($countsByType);
        $totalTrashCount = $service->totalCount($countsByType);
        $nonEmptyCategoryCount = $service->nonEmptyCategoryCount($countsByType);

        $items = $service->fetchItems($this->activeTab, $this->search, $countsByType);

        $perPage = 15;
        $page = $this->getPage();
        $slice = $items->forPage($page, $perPage)->values();

        if ($page > 1 && $slice->isEmpty() && $items->isNotEmpty()) {
            $page = 1;
            $this->setPage(1);
            $slice = $items->forPage(1, $perPage)->values();
        }

        $trashedData = new LengthAwarePaginator(
            $slice,
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url()]
        );

        return view('livewire.admin.trash-index', [
            'trashedData'           => $trashedData,
            'groups'                => $service->groups(),
            'catalog'               => $service->catalog(),
            'countsByType'          => $countsByType,
            'countsByGroup'         => $countsByGroup,
            'totalTrashCount'       => $totalTrashCount,
            'nonEmptyCategoryCount' => $nonEmptyCategoryCount,
            'breadcrumb'            => [
                'Tempat Sampah' => null,
            ],
        ]);
    }
}
