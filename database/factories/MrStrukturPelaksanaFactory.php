<?php

namespace Database\Factories;

use App\Models\MrKonteks;
use App\Models\MrStrukturPelaksana;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrStrukturPelaksana>
 */
class MrStrukturPelaksanaFactory extends Factory
{
    protected $model = MrStrukturPelaksana::class;

    public function definition(): array
    {
        return [
            'mr_konteks_id'      => MrKonteks::factory(),
            'pemilik_risiko'     => 'Kepala Dinas / Kepala Perangkat Daerah',
            'koordinator_risiko' => 'Sekretaris Dinas / Kepala Bidang Layanan Digital',
            'pengelola_risiko'   => 'Tim Teknis Pengelola Layanan & Keamanan Informasi',
        ];
    }
}
