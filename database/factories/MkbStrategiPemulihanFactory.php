<?php

namespace Database\Factories;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbStrategiPemulihan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbStrategiPemulihan>
 */
class MkbStrategiPemulihanFactory extends Factory
{
    protected $model = MkbStrategiPemulihan::class;

    public function definition(): array
    {
        return [
            'mkb_analisis_dampak_id' => MkbAnalisisDampak::factory(),
            'urutan' => 1,
            'jenis_kejadian' => 'Gangguan Infrastruktur Server / Database Utama',
            'kategori_pemulihan' => null, // otomatis diwarisi dari MkbAnalisisDampak jika null
            'metode_pemulihan' => 'Failover ke Server Cadangan (DRC) & Restore Incremental Backup',
            'langkah_pemulihan' => "Skenario 1:\n1. Aktivasi prosedur pelayanan sementara.\nSkenario 2:\n1. Failover trafik DNS ke DRC.\n2. Verifikasi integritas database.\nSkenario 3:\n1. Sinkronisasi balik (failback) ke server utama setelah pulih.",
        ];
    }
}
