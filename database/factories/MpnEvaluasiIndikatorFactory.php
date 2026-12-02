<?php

namespace Database\Factories;

use App\Models\MpnEvaluasiIndikator;
use App\Models\MpnIndikatorCapaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnEvaluasiIndikator>
 */
class MpnEvaluasiIndikatorFactory extends Factory
{
    protected $model = MpnEvaluasiIndikator::class;

    public function definition(): array
    {
        return [
            'mpn_indikator_capaian_id' => MpnIndikatorCapaian::factory(),
            'realisasi'                => 88.00,
            'analisis'                 => 'Target dokumentasi dan publikasi aset pengetahuan tercapai melalui kolaborasi rutin antar bidang.',
            'tindak_lanjut'            => 'Pertahankan siklus pemutakhiran pengetahuan setiap triwulan.',
            'pelaksana_terkait'        => 'Tim Pengelola Pengetahuan & Bidang Aplikasi Informatika',
        ];
    }

    public function tercapai(): static
    {
        return $this->state(fn () => [
            'realisasi' => 90.00,
            'analisis'  => 'Realisasi melampaui target perencanaan tahunan.',
        ]);
    }

    public function belumTercapai(): static
    {
        return $this->state(fn () => [
            'realisasi'     => 72.50,
            'analisis'      => 'Sebagian kegiatan alih pengetahuan antar OPD masih tertunda akibat penyesuaian jadwal.',
            'tindak_lanjut' => 'Menjadwalkan klinik teknis dan mentoring lanjutan pada triwulan berikutnya.',
        ]);
    }
}
