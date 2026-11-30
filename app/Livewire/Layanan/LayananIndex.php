<?php

namespace App\Livewire\Layanan;

use App\Models\Layanan;
use App\Services\LayananProgresService;
use App\Services\NotifikasiKelengkapanService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.hub')]
class LayananIndex extends Component
{
    #[Url(as: 'tahun')]
    public int $tahun = 0;

    public function mount(): void
    {
        if (auth()->user()->isAdmin()) {
            $this->redirect(route('admin.review.index'), navigate: true);

            return;
        }

        $this->tahun = LayananProgresService::resolveTahunAktif($this->tahun ?: null);
        session(['active_tahun_penilaian' => $this->tahun]);
    }

    public function updatedTahun(mixed $value): void
    {
        $this->tahun = LayananProgresService::resolveTahunAktif((int) $value ?: null);
        session(['active_tahun_penilaian' => $this->tahun]);
    }

    public function render()
    {
        $user = auth()->user();

        if ($user->isOperator()) {
            // Scoping by created_by: operator hanya melihat layanan miliknya sendiri
            $prioritas = Layanan::where('created_by', $user->id)
                ->where('is_prioritas', true)
                ->orderBy('nama_layanan')
                ->get();

            $reguler = Layanan::where('created_by', $user->id)
                ->where('is_prioritas', false)
                ->orderBy('nama_layanan')
                ->get();
        } else {
            // Admin: tampilkan semua layanan dengan info creator (nama_dinas)
            $prioritas = Layanan::with('creator')
                ->where('is_prioritas', true)
                ->orderBy('nama_layanan')
                ->get();

            $reguler = Layanan::with('creator')
                ->where('is_prioritas', false)
                ->orderBy('nama_layanan')
                ->get();
        }

        $semuaLayanan = $prioritas->concat($reguler);
        $progresService = app(LayananProgresService::class);
        $tahunAktif = LayananProgresService::resolveTahunAktif($this->tahun ?: null);
        $progresMap = $progresService->untukBanyakLayanan($semuaLayanan, $tahunAktif);
        $daftarTahun = $progresService->daftarTahunTersedia($semuaLayanan);

        if (! in_array($tahunAktif, $daftarTahun, true)) {
            $daftarTahun[] = $tahunAktif;
            rsort($daftarTahun);
        }

        $tahunBerjalan = (int) date('Y');
        $ringkasanNotifikasi = $user->isOperator()
            ? app(NotifikasiKelengkapanService::class)->ringkasanUntukOperator($user, $tahunBerjalan)
            : null;

        $jumlahTerhapus = $user->isOperator()
            ? Layanan::onlyTrashed()->where('created_by', $user->id)->count()
            : 0;

        return view('livewire.layanan.layanan-index', [
            'prioritas'           => $prioritas,
            'reguler'             => $reguler,
            'totalLayanan'        => $semuaLayanan->count(),
            'jumlahTerhapus'      => $jumlahTerhapus,
            'tahunAktif'          => $tahunAktif,
            'tahunBerjalan'       => $tahunBerjalan,
            'daftarTahun'         => $daftarTahun,
            'progresMap'          => $progresMap,
            'ringkasanNotifikasi' => $ringkasanNotifikasi,
        ]);
    }
}
