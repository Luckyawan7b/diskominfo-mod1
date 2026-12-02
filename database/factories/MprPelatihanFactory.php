<?php

namespace Database\Factories;

use App\Models\MprPelatihan;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprPelatihan>
 */
class MprPelatihanFactory extends Factory
{
    protected $model = MprPelatihan::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'mpr_perubahan_id'    => MprPerubahan::factory(),
            'nama_pelatihan'      => 'Bimbingan Teknis Operasional Layanan Pasca Perubahan',
            'target_peserta'      => 'Administrator & Operator Perangkat Daerah',
            'target_jumlah'       => 35,
            'metode_pelatihan'    => 'Workshop Tatap Muka & Praktik Sandbox',
            'tanggal_pelaksanaan' => "{$tahun}-04-15",
        ];
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'tanggal_pelaksanaan' => "{$tahun}-04-15",
        ]);
    }
}
