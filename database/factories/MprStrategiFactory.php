<?php

namespace Database\Factories;

use App\Models\MprPerubahan;
use App\Models\MprStrategi;
use App\Models\RefStrategiIt;
use App\Models\RefStrategiOrganisasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprStrategi>
 */
class MprStrategiFactory extends Factory
{
    protected $model = MprStrategi::class;

    public function definition(): array
    {
        $strategiItId = RefStrategiIt::firstOrCreate(['nama' => 'Blue - Green'])->id;
        $strategiOrgId = RefStrategiOrganisasi::firstOrCreate(['nama' => 'Pendekatan Empiris-Rasional'])->id;

        return [
            'mpr_perubahan_id'           => MprPerubahan::factory(),
            'ref_strategi_it_id'         => $strategiItId,
            'deskripsi_strategi_it'      => 'Menyiapkan environment paralel sebelum pengalihan trafik layanan produksi.',
            'rollback_plan'              => 'Mengembalikan routing load balancer ke versi stabil sebelumnya apabila tingkat galat melebihi ambang batas.',
            'ref_strategi_organisasi_id' => $strategiOrgId,
            'detail_strategi_organisasi' => 'Komunikasi manfaat perubahan, pendampingan teknis, dan uji coba bersama unit pengguna.',
        ];
    }
}
