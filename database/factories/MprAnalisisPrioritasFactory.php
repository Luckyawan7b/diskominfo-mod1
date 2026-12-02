<?php

namespace Database\Factories;

use App\Models\MprAnalisisPrioritas;
use App\Models\MprKonteks;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprAnalisisPrioritas>
 */
class MprAnalisisPrioritasFactory extends Factory
{
    protected $model = MprAnalisisPrioritas::class;

    public function definition(): array
    {
        return [
            'mpr_konteks_id'         => MprKonteks::factory(),
            'nama_layanan_prioritas' => 'Layanan Digital Prioritas Daerah',
            'kondisi_perlu_berubah'  => 'Proses pertukaran data masih dilakukan manual dan belum terintegrasi antar unit.',
            'as_is'                  => 'Pengumpulan dan validasi dilakukan manual per periode bulanan.',
            'to_be'                  => 'Integrasi otomatis real-time melalui API Gateway dan validasi terpusat.',
            'prioritas'              => 1,
            'urutan'                 => 0,
        ];
    }
}
