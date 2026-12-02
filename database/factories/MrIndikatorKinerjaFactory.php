<?php

namespace Database\Factories;

use App\Models\MrIndikatorKinerja;
use App\Models\MrSasaranUpr;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrIndikatorKinerja>
 */
class MrIndikatorKinerjaFactory extends Factory
{
    protected $model = MrIndikatorKinerja::class;

    public function definition(): array
    {
        return [
            'mr_sasaran_upr_id' => MrSasaranUpr::factory(),
            'indikator_kinerja' => 'Persentase ketersediaan (uptime) layanan digital dan ketepatan waktu pemenuhan SLA',
            'target_kinerja'    => '99,5%',
            'urutan'            => 1,
        ];
    }
}
