<?php

namespace App\Livewire\Admin;

use App\Models\Layanan;
use App\Models\User;
use App\Notifications\PengingatKelengkapanModul;
use App\Services\LayananProgresService;
use App\Services\NotifikasiKelengkapanService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Monitoring Admin — Halaman ini berfungsi sebagai monitoring read-only
 * kelengkapan 5 modul manajemen layanan per tahun penilaian + pengingat manual.
 */
#[Layout('components.layouts.app')]
class ReviewIndex extends Component
{
    #[Url(as: 'search')]
    public string $search = '';

    #[Url(as: 'dinas')]
    public string $filterDinas = '';

    #[Url(as: 'tahun')]
    public int $filterTahun = 0;

    #[Url(as: 'status')]
    public string $filterKelengkapan = '';

    public bool $showReminderModal = false;
    public ?int $reminderLayananId = null;
    public string $reminderCatatan = '';

    public function mount(): void
    {
        $this->filterTahun = LayananProgresService::resolveTahunAktif($this->filterTahun ?: null);
    }

    public function updatedFilterTahun(mixed $value): void
    {
        $this->filterTahun = LayananProgresService::resolveTahunAktif((int) $value ?: null);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterDinas = '';
        $this->filterKelengkapan = '';
        $this->filterTahun = (int) date('Y');
    }

    public function bukaModalPengingat(int $layananId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->resetValidation();
        $this->reminderLayananId = $layananId;
        $this->reminderCatatan = '';
        $this->showReminderModal = true;
    }

    public function tutupModalPengingat(): void
    {
        $this->showReminderModal = false;
        $this->reminderLayananId = null;
        $this->reminderCatatan = '';
        $this->resetValidation();
    }

    public function kirimPengingat(): void
    {
        $admin = auth()->user();
        abort_unless($admin && $admin->isAdmin(), 403);

        $this->validate([
            'reminderCatatan' => 'nullable|string|max:500',
        ]);

        if (! $this->reminderLayananId) {
            return;
        }

        $layanan = Layanan::with('creator')->findOrFail($this->reminderLayananId);
        if (! $layanan->creator) {
            $this->addError('reminderCatatan', 'Operator pemilik layanan tidak ditemukan.');

            return;
        }

        $tahun = LayananProgresService::resolveTahunAktif($this->filterTahun ?: null);
        $progres = app(LayananProgresService::class)->untukLayanan($layanan, $tahun);
        $catatan = filled($this->reminderCatatan) ? trim($this->reminderCatatan) : null;

        $layanan->creator->notify(new PengingatKelengkapanModul(
            layanan: $layanan,
            tahun: $tahun,
            progres: $progres,
            pengirim: $admin,
            catatan: $catatan,
        ));

        $namaLayanan = $layanan->nama_layanan;
        $namaPenerima = $layanan->creator->name;
        $this->tutupModalPengingat();

        session()->flash('success', "Pengingat kelengkapan tahun {$tahun} untuk \"{$namaLayanan}\" telah dikirim ke {$namaPenerima}.");
        $this->dispatch('notifikasi-diperbarui');
    }

    public function render()
    {
        $tahun = LayananProgresService::resolveTahunAktif($this->filterTahun ?: null);

        $query = Layanan::with('creator')
            ->withMax('mrKonteksHistory', 'updated_at')
            ->withMax('mpnKonteksHistory', 'updated_at')
            ->withMax('mprKonteksHistory', 'updated_at')
            ->withMax('mkbKonteksHistory', 'updated_at')
            ->withMax('mrpKonteksHistory', 'updated_at');

        $query->when($this->search, function ($q) {
            $term = "%{$this->search}%";
            $q->where(function ($qq) use ($term) {
                $qq->where('nama_layanan', 'like', $term)
                    ->orWhereHas('creator', fn ($c) => $c->where('nama_dinas', 'like', $term));
            });
        });

        $query->when($this->filterDinas, function ($q) {
            $q->whereHas('creator', fn ($c) => $c->where('nama_dinas', $this->filterDinas));
        });

        $allMatched = $query->orderByDesc('updated_at')->get();

        $progresService = app(LayananProgresService::class);
        $progresMap = $progresService->untukBanyakLayanan($allMatched, $tahun);
        $daftarTahun = $progresService->daftarTahunTersedia();

        if (! in_array($tahun, $daftarTahun, true)) {
            $daftarTahun[] = $tahun;
            rsort($daftarTahun);
        }

        $kpi = app(NotifikasiKelengkapanService::class)->bangunRingkasanAdminDariKoleksi(
            $allMatched,
            $progresMap,
            $tahun,
        );

        $layananList = $allMatched->filter(function (Layanan $item) use ($progresMap) {
            $p = $progresMap[$item->id] ?? null;
            if (! $p) {
                return false;
            }

            return match ($this->filterKelengkapan) {
                'belum_lengkap' => $item->status_layanan === 'berjalan' && ! $p['lengkap_semua'],
                'lengkap' => (bool) $p['lengkap_semua'],
                'belum_mulai' => $p['modul_dimulai'] === 0,
                default => true,
            };
        })->values();

        $lastUpdatedMap = [];
        foreach ($layananList as $item) {
            $timestamps = array_filter([
                $item->mr_konteks_history_max_updated_at,
                $item->mpn_konteks_history_max_updated_at,
                $item->mpr_konteks_history_max_updated_at,
                $item->mkb_konteks_history_max_updated_at,
                $item->mrp_konteks_history_max_updated_at,
            ]);
            $lastUpdatedMap[$item->id] = $timestamps !== []
                ? Carbon::parse(max($timestamps))->format('d M Y, H:i')
                : '-';
        }

        $reminderPreview = null;
        if ($this->showReminderModal && $this->reminderLayananId) {
            $target = $allMatched->firstWhere('id', $this->reminderLayananId)
                ?? Layanan::with('creator')->find($this->reminderLayananId);
            if ($target) {
                $targetProgres = $progresMap[$target->id] ?? $progresService->untukLayanan($target, $tahun);
                $reminderPreview = [
                    'layanan' => $target,
                    'progres' => $targetProgres,
                    'modul_kurang' => collect($targetProgres['modul'])
                        ->filter(fn (array $m) => $m['status'] !== LayananProgresService::STATUS_LENGKAP)
                        ->values()
                        ->all(),
                ];
            }
        }

        $dinasList = User::whereNotNull('nama_dinas')->distinct()->orderBy('nama_dinas')->pluck('nama_dinas');

        return view('livewire.admin.review', [
            'layananList'     => $layananList,
            'progresMap'      => $progresMap,
            'lastUpdatedMap'  => $lastUpdatedMap,
            'daftarTahun'     => $daftarTahun,
            'tahunAktif'      => $tahun,
            'kpi'             => $kpi,
            'dinasList'       => $dinasList,
            'reminderPreview' => $reminderPreview,
            'breadcrumb'      => [
                'Monitoring' => null,
            ],
        ]);
    }
}
