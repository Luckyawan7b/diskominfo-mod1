<?php

namespace Database\Factories;

use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbKritikalitas>
 */
class MkbKritikalitasFactory extends Factory
{
    protected $model = MkbKritikalitas::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'nama_layanan_tik' => 'Layanan Perizinan Online',
            'instansi' => 'DPMPTSP Kabupaten Test',
            'layanan_pendukung' => 'Database Perizinan, TTE BSrE, Gateway Pembayaran',
            'skor_dampak_operasional' => 40.40,
            'skor_ketergantungan_pengguna' => 30.40,
            'skor_solusi_alternatif' => 8.00,
            'skor_ketergantungan_sistem' => 4.80,
            'total_nilai' => 83.60,
            'persentase_nilai' => 58.06,
            'kesimpulan' => MkbKritikalitas::KESIMPULAN_BCP,
        ];
    }

    public function bcp(): static
    {
        return $this->state(fn () => [
            'skor_dampak_operasional' => 40.40,
            'skor_ketergantungan_pengguna' => 30.40,
            'skor_solusi_alternatif' => 8.00,
            'skor_ketergantungan_sistem' => 4.80,
            'total_nilai' => 83.60,
            'persentase_nilai' => 58.06,
            'kesimpulan' => MkbKritikalitas::KESIMPULAN_BCP,
        ]);
    }

    public function drp(): static
    {
        return $this->state(fn () => [
            'skor_dampak_operasional' => 40.40,
            'skor_ketergantungan_pengguna' => 34.40,
            'skor_solusi_alternatif' => 14.40,
            'skor_ketergantungan_sistem' => 12.00,
            'total_nilai' => 101.20,
            'persentase_nilai' => 70.28,
            'kesimpulan' => MkbKritikalitas::KESIMPULAN_DRP,
        ]);
    }

    public function nonBcpDrp(): static
    {
        return $this->state(fn () => [
            'skor_dampak_operasional' => 12.00,
            'skor_ketergantungan_pengguna' => 8.00,
            'skor_solusi_alternatif' => 4.80,
            'skor_ketergantungan_sistem' => 4.80,
            'total_nilai' => 29.60,
            'persentase_nilai' => 20.56,
            'kesimpulan' => MkbKritikalitas::KESIMPULAN_NON_BCP_DRP,
        ]);
    }
}
