<?php

namespace Database\Factories;

use App\Models\MpnIndikatorCapaian;
use App\Models\MpnKonteks;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnIndikatorCapaian>
 */
class MpnIndikatorCapaianFactory extends Factory
{
    protected $model = MpnIndikatorCapaian::class;

    public function definition(): array
    {
        return [
            'mpn_konteks_id' => MpnKonteks::factory(),
            'urutan'         => 1,
            'indikator'      => 'Persentase pengetahuan kritis layanan digital yang terdokumentasi dan dipublikasikan',
            'kondisi_as_is'  => 45.00,
            'kondisi_to_be'  => 85.00,
        ];
    }
}
