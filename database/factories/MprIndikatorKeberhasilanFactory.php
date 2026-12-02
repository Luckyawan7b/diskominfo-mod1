<?php

namespace Database\Factories;

use App\Models\MprIndikatorKeberhasilan;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprIndikatorKeberhasilan>
 */
class MprIndikatorKeberhasilanFactory extends Factory
{
    protected $model = MprIndikatorKeberhasilan::class;

    public function definition(): array
    {
        return [
            'mpr_perubahan_id' => MprPerubahan::factory(),
            'indikator'        => 'Persentase unit kerja atau komponen layanan yang berhasil bermigrasi tanpa gangguan kritis',
            'satuan'           => '%',
            'target'           => 90,
            'realisasi'        => 95,
            'urutan'           => 0,
        ];
    }
}
