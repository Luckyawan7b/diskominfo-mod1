<?php

namespace Database\Factories;

use App\Models\MprLogbook;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprLogbook>
 */
class MprLogbookFactory extends Factory
{
    protected $model = MprLogbook::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'mpr_perubahan_id' => MprPerubahan::factory(),
            'unit_pelaksana'   => 'Tim Infrastruktur & Pengembangan Aplikasi',
            'pic_pelaksana'    => 'Ketua Tim Implementasi Perubahan',
            'tanggal_mulai'    => "{$tahun}-04-01",
            'tanggal_selesai'  => "{$tahun}-06-25",
            'catatan'          => 'Implementasi dan uji penerimaan pengguna berjalan lancar tanpa downtime kritis.',
            'bukti_url'        => 'https://rilis.diskominfo.test/logbook-perubahan',
            'status_perubahan' => 'Berhasil',
        ];
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'tanggal_mulai'   => "{$tahun}-04-01",
            'tanggal_selesai' => "{$tahun}-06-25",
        ]);
    }
}
