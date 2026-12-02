<?php

namespace Database\Factories;

use App\Models\MprAnalisisOrganisasi;
use App\Models\MprPerubahan;
use App\Models\RefUkuranKompleksitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprAnalisisOrganisasi>
 */
class MprAnalisisOrganisasiFactory extends Factory
{
    protected $model = MprAnalisisOrganisasi::class;

    public function definition(): array
    {
        $ukuranId = RefUkuranKompleksitas::firstOrCreate(
            ['nama' => 'Sedang'],
            [
                'bobot'    => 2,
                'definisi' => 'Perubahan melibatkan beberapa komponen atau unit kerja serta memerlukan koordinasi terstruktur.',
            ]
        )->id;

        return [
            'mpr_perubahan_id'           => MprPerubahan::factory(),
            'ref_ukuran_kompleksitas_id' => $ukuranId,
            'rekomendasi'                => 'Diperlukan sosialisasi SOP baru, penunjukan agen perubahan, dan pendampingan teknis lintas unit.',
        ];
    }
}
