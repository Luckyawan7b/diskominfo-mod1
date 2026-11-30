<?php

namespace App\Livewire;

use App\Models\Layanan;
use App\Services\LayananProgresService;
use App\Services\NotifikasiKelengkapanService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.hub')]
class Dashboard extends Component
{
    public Layanan $layanan;

    #[Url(as: 'tahun')]
    public int $tahun = 0;

    public function mount(Layanan $layanan): void
    {
        $user = auth()->user();

        // Pastikan operator hanya bisa akses layanan miliknya (scoping by created_by)
        if ($user->isOperator() && $layanan->created_by !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke layanan ini.');
        }

        $this->layanan = $layanan;
        $this->tahun = LayananProgresService::resolveTahunAktif($this->tahun ?: null);
        session(['active_tahun_penilaian' => $this->tahun]);
    }

    public function updatedTahun(mixed $value): void
    {
        $this->tahun = LayananProgresService::resolveTahunAktif((int) $value ?: null);
        session(['active_tahun_penilaian' => $this->tahun]);
    }

    /**
     * Dipanggil saat user klik kartu Manajemen Risiko.
     */
    public function openModulMR(): void
    {
        session([
            'active_layanan_id' => $this->layanan->id,
            'active_tahun_penilaian' => $this->tahun,
        ]);
        $this->redirect(route('konteks.index'), navigate: true);
    }

    /**
     * Dipanggil saat user klik kartu Manajemen Pengetahuan.
     */
    public function openModulMPN(): void
    {
        session([
            'active_layanan_id' => $this->layanan->id,
            'active_tahun_penilaian' => $this->tahun,
        ]);
        $this->redirect(route('konteks-mpn.index'), navigate: true);
    }

    /**
     * Dipanggil saat user klik kartu Manajemen Perubahan.
     */
    public function openModulMPR(): void
    {
        session([
            'active_layanan_id' => $this->layanan->id,
            'active_tahun_penilaian' => $this->tahun,
        ]);
        $this->redirect(route('konteks-mpr.index'), navigate: true);
    }

    /**
     * Dipanggil saat user klik kartu Manajemen Keberlangsungan.
     */
    public function openModulMKB(): void
    {
        session([
            'active_layanan_id' => $this->layanan->id,
            'active_tahun_penilaian' => $this->tahun,
        ]);
        $this->redirect(route('konteks-mkb.index'), navigate: true);
    }

    /**
     * Dipanggil saat user klik kartu Manajemen Relasi Pengguna.
     */
    public function openModulMRP(): void
    {
        session([
            'active_layanan_id' => $this->layanan->id,
            'active_tahun_penilaian' => $this->tahun,
        ]);
        $this->redirect(route('konteks-mrp.index'), navigate: true);
    }

    public function render()
    {
        $layanan = $this->layanan;
        $tahunAktif = LayananProgresService::resolveTahunAktif($this->tahun ?: null);

        $progresService = app(LayananProgresService::class);
        $progres = $progresService->untukLayanan($layanan, $tahunAktif);
        $daftarTahun = $progresService->daftarTahunTersedia($layanan);

        if (! in_array($tahunAktif, $daftarTahun, true)) {
            $daftarTahun[] = $tahunAktif;
            rsort($daftarTahun);
        }

        $urgensi = app(NotifikasiKelengkapanService::class)->hitungUrgensi($tahunAktif);

        return view('livewire.dashboard', [
            'layanan' => $layanan,
            'tahunAktif' => $tahunAktif,
            'tahunBerjalan' => (int) date('Y'),
            'daftarTahun' => $daftarTahun,
            'progres' => $progres,
            'urgensi' => $urgensi,
            'modules' => $this->getModules($progres),
        ]);
    }

    /**
     * @param  array<string, mixed>  $progres
     * @return list<array<string, mixed>>
     */
    private function getModules(array $progres): array
    {
        $modul = $progres['modul'];

        $config = [
            'mr' => [
                'name' => 'Manajemen Risiko',
                'description' => 'Identifikasi, analisis, dan penanganan risiko SPBE',
                'icon' => 'shield-check',
                'wireAction' => 'openModulMR',
                'tint' => 'module-1',
            ],
            'mpn' => [
                'name' => 'Manajemen Pengetahuan',
                'description' => 'Pengelolaan dan berbagi pengetahuan organisasi',
                'icon' => 'book-open',
                'wireAction' => 'openModulMPN',
                'tint' => 'module-2',
            ],
            'mpr' => [
                'name' => 'Manajemen Perubahan',
                'description' => 'Perencanaan dan pelaksanaan perubahan organisasi',
                'icon' => 'arrows-right-left',
                'wireAction' => 'openModulMPR',
                'tint' => 'module-3',
            ],
            'mkb' => [
                'name' => 'Manajemen Keberlangsungan',
                'description' => 'Jaminan kelangsungan layanan dan operasional (BCP / DRP)',
                'icon' => 'arrow-path',
                'wireAction' => 'openModulMKB',
                'tint' => 'module-4',
            ],
            'mrp' => [
                'name' => 'Manajemen Relasi',
                'description' => 'Permintaan layanan, kueri, keluhan, insiden, dan manajemen masalah (MRP)',
                'icon' => 'users',
                'wireAction' => 'openModulMRP',
                'tint' => 'module-5',
            ],
        ];

        $items = [];
        foreach ($config as $key => $meta) {
            $m = $modul[$key];
            $items[] = [
                'key' => $key,
                'kode' => $m['kode'],
                'name' => $meta['name'],
                'description' => $meta['description'],
                'icon' => $meta['icon'],
                'route' => null,
                'wireAction' => $meta['wireAction'],
                'active' => true,
                'filled' => $m['status'] !== LayananProgresService::STATUS_BELUM,
                'status' => $m['status'],
                'status_label' => $m['status_label'],
                'persen' => $m['persen'],
                'tahap_selesai' => $m['tahap_selesai'],
                'total_tahap' => $m['total_tahap'],
                'tahap_berikutnya' => $m['tahap_berikutnya'],
                'konteks_id' => $m['konteks_id'],
                'tint' => $meta['tint'],
                'badge_count' => 0,
            ];
        }

        return $items;
    }
}
