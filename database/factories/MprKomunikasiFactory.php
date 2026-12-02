<?php

namespace Database\Factories;

use App\Models\MprKomunikasi;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprKomunikasi>
 */
class MprKomunikasiFactory extends Factory
{
    protected $model = MprKomunikasi::class;

    public function definition(): array
    {
        return [
            'mpr_perubahan_id'   => MprPerubahan::factory(),
            'informasi'          => 'Sosialisasi jadwal implementasi perubahan, panduan teknis, dan kontak dukungan transisi.',
            'pengirim'           => 'Tim Pengelola Perubahan OPD',
            'target_audiens'     => 'Operator Layanan & Pengguna Terkait',
            'media_komunikasi'   => 'Surat Edaran Resmi & Rapat Koordinasi',
            'periode_komunikasi' => 'Minggu ke-1 April 2025',
        ];
    }
}
