<?php

namespace Database\Factories;

use App\Models\MkbUjiCoba;
use App\Models\MkbUjiCobaLangkah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbUjiCobaLangkah>
 */
class MkbUjiCobaLangkahFactory extends Factory
{
    protected $model = MkbUjiCobaLangkah::class;

    public function definition(): array
    {
        return [
            'mkb_uji_coba_id' => MkbUjiCoba::factory(),
            'urutan' => 1,
            'tujuan_langkah' => 'Memvalidasi kesiapan pengalihan trafik dan aktivasi server cadangan',
            'waktu_target' => '30 Menit',
            'aktivitas' => 'Aktivasi Server Cadangan & Pengalihan DNS',
            'aksi_detail' => 'Menjalankan script failover, mengalihkan endpoint DNS ke IP DRC, dan memeriksa koneksi database',
            'pic' => 'Tim Pemulihan Layanan Digital',
            'output_diharapkan' => 'Layanan kembali dapat diakses melalui environment DRC',
            'waktu_aktual' => '25 Menit',
            'kondisi_aktual' => 'Berhasil dialihkan sesuai prosedur tanpa kendala',
        ];
    }
}
