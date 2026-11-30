<?php

namespace App\Notifications;

use App\Models\Layanan;
use App\Models\User;
use App\Services\LayananProgresService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengingatKelengkapanModul extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $progres
     */
    public function __construct(
        public readonly Layanan $layanan,
        public readonly int $tahun,
        public readonly array $progres,
        public readonly User $pengirim,
        public readonly ?string $catatan = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $modulKurang = collect($this->progres['modul'] ?? [])
            ->filter(fn (array $m) => $m['status'] !== LayananProgresService::STATUS_LENGKAP)
            ->map(function (array $m) {
                if ($m['status'] === LayananProgresService::STATUS_SEBAGIAN) {
                    return "{$m['kode']} (Sedang Diisi {$m['tahap_selesai']}/{$m['total_tahap']})";
                }

                return "{$m['kode']} (Belum Diisi)";
            })
            ->values()
            ->all();

        return [
            'kategori' => 'pengingat_admin',
            'layanan_id' => $this->layanan->id,
            'nama_layanan' => $this->layanan->nama_layanan,
            'tahun' => $this->tahun,
            'persen_keseluruhan' => (int) ($this->progres['persen_keseluruhan'] ?? 0),
            'modul_lengkap' => (int) ($this->progres['modul_lengkap'] ?? 0),
            'total_modul' => (int) ($this->progres['total_modul'] ?? 5),
            'modul_kurang' => $modulKurang,
            'catatan' => $this->catatan,
            'pengirim_id' => $this->pengirim->id,
            'pengirim_nama' => $this->pengirim->name,
            'url' => route('layanan.dashboard', ['layanan' => $this->layanan->id, 'tahun' => $this->tahun]),
        ];
    }
}
