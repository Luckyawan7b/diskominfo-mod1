<?php

namespace Database\Factories;

use App\Models\MprImplementasi;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprImplementasi>
 */
class MprImplementasiFactory extends Factory
{
    protected $model = MprImplementasi::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'mpr_perubahan_id' => MprPerubahan::factory(),
            'tanggal_mulai'    => "{$tahun}-04-01",
            'tanggal_selesai'  => "{$tahun}-06-30",
            'jangka_waktu'     => '3 Bulan',
            'pic_implementasi' => 'Kepala Bidang Aplikasi Informatika',
        ];
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'tanggal_mulai'   => "{$tahun}-04-01",
            'tanggal_selesai' => "{$tahun}-06-30",
        ]);
    }
}
