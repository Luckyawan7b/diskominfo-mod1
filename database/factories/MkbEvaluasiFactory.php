<?php

namespace Database\Factories;

use App\Models\MkbEvaluasi;
use App\Models\MkbUjiCoba;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbEvaluasi>
 */
class MkbEvaluasiFactory extends Factory
{
    protected $model = MkbEvaluasi::class;

    public function definition(): array
    {
        return [
            'mkb_uji_coba_id' => MkbUjiCoba::factory(),
            'urutan' => 1,
            'kode_referensi_uji' => 'UCB-DRP-01',
            'hasil_uji_ringkasan' => 'Target RTO tercapai, namun ditemukan jeda propagasi DNS pada sebagian jaringan pengguna',
            'pembelajaran' => 'Perlu penurunan nilai TTL DNS sebelum pemeliharaan atau otomatisasi health-check load balancer',
            'kendala_hambatan' => 'Propagasi cache DNS di sisi ISP membutuhkan waktu tambahan sekitar 10 menit',
            'rekomendasi_perbaikan' => 'Mengintegrasikan automated failover pada Load Balancer dan memperbarui SOP DRP',
            'jenis_perbaikan' => 'Penyempurnaan Konfigurasi Teknis & SOP',
            'penanggung_jawab' => 'Koordinator Infrastruktur TIK',
            'target_waktu' => 'Triwulan IV ' . date('Y'),
            'status_tindak_lanjut' => 'Dalam Proses',
            'catatan' => 'Akan diuji kembali pada siklus uji coba semester berikutnya',
        ];
    }
}
