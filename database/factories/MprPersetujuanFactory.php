<?php

namespace Database\Factories;

use App\Models\MprPersetujuan;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprPersetujuan>
 */
class MprPersetujuanFactory extends Factory
{
    protected $model = MprPersetujuan::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'mpr_perubahan_id' => MprPerubahan::factory(),
            'tahap'            => 'analisis_teknis',
            'status'           => 'Disetujui',
            'pic_penyetuju'    => 'Kepala Dinas Komunikasi dan Informatika',
            'catatan'          => 'Disetujui untuk dilaksanakan sesuai rencana mitigasi dan jadwal yang ditetapkan.',
            'tanggal'          => "{$tahun}-03-10",
        ];
    }

    public function tahap(string $tahap): static
    {
        return $this->state(fn () => ['tahap' => $tahap]);
    }

    public function disetujui(): static
    {
        return $this->state(fn () => ['status' => 'Disetujui']);
    }

    public function tidakDisetujui(): static
    {
        return $this->state(fn () => ['status' => 'Tidak Disetujui']);
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => ['tanggal' => "{$tahun}-03-10"]);
    }
}
