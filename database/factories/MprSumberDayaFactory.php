<?php

namespace Database\Factories;

use App\Models\MprPerubahan;
use App\Models\MprSumberDaya;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprSumberDaya>
 */
class MprSumberDayaFactory extends Factory
{
    protected $model = MprSumberDaya::class;

    public function definition(): array
    {
        return [
            'mpr_perubahan_id' => MprPerubahan::factory(),
            'jenis'            => fake()->randomElement(['TIK', 'SDM', 'Anggaran']),
            'deskripsi'        => 'Penambahan kapasitas infrastruktur server dan perangkat integrasi layanan.',
            'alokasi_anggaran' => 45000000,
            'skema_pembiayaan' => 'APBD Tahun 2025',
            'pic'              => 'Subbag Perencanaan & Keuangan',
            'urutan'           => 0,
        ];
    }
}
