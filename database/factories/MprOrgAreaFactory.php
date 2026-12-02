<?php

namespace Database\Factories;

use App\Models\MprAnalisisOrganisasi;
use App\Models\MprOrgArea;
use App\Models\RefAreaDampakOrg;
use App\Models\RefUkuranKompleksitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprOrgArea>
 */
class MprOrgAreaFactory extends Factory
{
    protected $model = MprOrgArea::class;

    public function definition(): array
    {
        $areaId = RefAreaDampakOrg::firstOrCreate(
            ['nama' => 'Hubungan Pekerjaan'],
            ['urutan' => 1]
        )->id;

        $ukuranId = RefUkuranKompleksitas::firstOrCreate(
            ['nama' => 'Sedang'],
            [
                'bobot'    => 2,
                'definisi' => 'Perubahan melibatkan beberapa komponen atau unit kerja.',
            ]
        )->id;

        return [
            'mpr_analisis_organisasi_id' => MprAnalisisOrganisasi::factory(),
            'ref_area_dampak_org_id'     => $areaId,
            'ref_ukuran_kompleksitas_id' => $ukuranId,
        ];
    }
}
