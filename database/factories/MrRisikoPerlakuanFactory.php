<?php

namespace Database\Factories;

use App\Models\MrRisiko;
use App\Models\MrRisikoPerlakuan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrRisikoPerlakuan>
 */
class MrRisikoPerlakuanFactory extends Factory
{
    protected $model = MrRisikoPerlakuan::class;

    public function definition(): array
    {
        return [
            'mr_risiko_id'               => MrRisiko::factory(),
            'keputusan_perlakuan'        => fake()->randomElement([
                'Menerima risiko',
                'Mengurangi risiko',
                'Membagi risiko',
                'Menghindari risiko',
            ]),
            'deskripsi_detail_perlakuan' => 'Implementasi penguatan kontrol akses, pemeliharaan terjadwal, dan mekanisme cadangan otomatis.',
            'waktu_rencana_perlakuan'    => 'Semester I–II 2025',
            'penanggung_jawab'           => 'Kepala Bidang Pengelolaan Layanan Digital',
        ];
    }
}
