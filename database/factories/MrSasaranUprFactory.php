<?php

namespace Database\Factories;

use App\Models\MrKonteks;
use App\Models\MrSasaranUpr;
use App\Models\RefSasaranNasional;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrSasaranUpr>
 */
class MrSasaranUprFactory extends Factory
{
    protected $model = MrSasaranUpr::class;

    public function definition(): array
    {
        return [
            'mr_konteks_id'           => MrKonteks::factory(),
            'ref_sasaran_nasional_id' => fn () => RefSasaranNasional::firstOrCreate([
                'teks_sasaran' => 'Terwujudnya tata kelola pemerintahan digital yang terpadu, transparan, dan akuntabel berbasis Satu Data Indonesia',
            ])->id,
            'sasaran_upr'             => 'Meningkatnya keandalan dan ketersediaan layanan digital publik yang terintegrasi.',
            'urutan'                  => 1,
        ];
    }
}
