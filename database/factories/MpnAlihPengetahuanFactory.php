<?php

namespace Database\Factories;

use App\Models\MpnAlihPengetahuan;
use App\Models\MpnPengumpulan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnAlihPengetahuan>
 */
class MpnAlihPengetahuanFactory extends Factory
{
    protected $model = MpnAlihPengetahuan::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'mpn_pengumpulan_id'   => MpnPengumpulan::factory(),
            'tanggal_kegiatan'     => "{$tahun}-05-20",
            'metode_pelatihan'     => true,
            'metode_workshop'      => true,
            'metode_sosialisasi'   => false,
            'metode_mentoring'     => false,
            'metode_sharing'       => false,
            'metode_lainnya'       => false,
            'keterangan_lainnya'   => null,
            'penerima_pengetahuan' => 'Admin Teknis & Walidata Perangkat Daerah',
            'hasil_evaluasi'       => 'Peserta memahami alur integrasi dan mampu mengoperasikan layanan secara mandiri.',
        ];
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'tanggal_kegiatan' => "{$tahun}-05-20",
        ]);
    }
}
