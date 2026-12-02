<?php

namespace Database\Factories;

use App\Models\MpnPemanfaatan;
use App\Models\MpnPengumpulan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnPemanfaatan>
 */
class MpnPemanfaatanFactory extends Factory
{
    protected $model = MpnPemanfaatan::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'mpn_pengumpulan_id'  => MpnPengumpulan::factory(),
            'tanggal_pemanfaatan' => "{$tahun}-04-10",
            'jenis_pengguna'      => fake()->randomElement(['Publik', 'Internal']),
            'unit_pengguna'       => 'OPD Produsen Data & Masyarakat Umum',
            'tujuan_pemanfaatan'  => 'Referensi teknis implementasi integrasi dan pemecahan kendala layanan harian.',
            'rating'              => fake()->numberBetween(4, 5),
            'created_by'          => User::factory()->operator(),
        ];
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'tanggal_pemanfaatan' => "{$tahun}-04-10",
        ]);
    }
}
