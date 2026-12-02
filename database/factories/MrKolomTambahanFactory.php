<?php

namespace Database\Factories;

use App\Models\MrKolomTambahan;
use App\Models\MrRisiko;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrKolomTambahan>
 */
class MrKolomTambahanFactory extends Factory
{
    protected $model = MrKolomTambahan::class;

    public function definition(): array
    {
        return [
            'mr_risiko_id'               => MrRisiko::factory(),
            'layanan_pendukung'          => 'SPLP Daerah, API Gateway, Layanan TTE BSrE',
            'layanan_prioritas'          => 'Tematik',
            'pemilik_layanan'            => 'Milik sendiri',
            'strategis_atau_operasional' => 'Operasional',
            'lintas_sektor'              => true,
            'ippd_terkait'               => 'Seluruh Perangkat Daerah',
            'membutuhkan_perubahan'      => false,
        ];
    }

    public function prioritas(): static
    {
        return $this->state(fn () => [
            'layanan_prioritas'          => 'Prioritas',
            'strategis_atau_operasional' => 'Strategis',
            'membutuhkan_perubahan'      => true,
        ]);
    }

    public function tematik(): static
    {
        return $this->state(fn () => ['layanan_prioritas' => 'Tematik']);
    }

    public function instansional(): static
    {
        return $this->state(fn () => [
            'layanan_prioritas' => 'Instansional',
            'lintas_sektor'     => false,
        ]);
    }
}
