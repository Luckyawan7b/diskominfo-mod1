<?php

namespace Database\Factories;

use App\Models\MkbKonteks;
use App\Models\MkbRencanaKomunikasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbRencanaKomunikasi>
 */
class MkbRencanaKomunikasiFactory extends Factory
{
    protected $model = MkbRencanaKomunikasi::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'urutan' => 1,
            'informasi_disampaikan' => 'Notifikasi gangguan layanan dan estimasi waktu pemulihan',
            'kategori_komunikasi' => fake()->randomElement(['Internal', 'Eksternal', 'Publik', 'Regulator']),
            'pengirim' => 'Ketua Tim Tanggap Insiden',
            'penerima' => 'Pengguna Layanan & Unit Terkait',
            'media_komunikasi' => 'WhatsApp Group, Email Resmi, Portal Pengumuman',
            'waktu_frekuensi' => 'Maksimal 30 menit sejak insiden terkonfirmasi',
            'aktivitas' => 'Pengiriman pemberitahuan awal dan pembaruan berkala',
            'tujuan' => 'Memastikan koordinasi pemulihan dan kepastian informasi bagi pengguna',
        ];
    }
}
