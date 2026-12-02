<?php

namespace Database\Factories;

use App\Models\MkbKonteks;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbUjiCoba>
 */
class MkbUjiCobaFactory extends Factory
{
    protected $model = MkbUjiCoba::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'mkb_strategi_pemulihan_id' => null,
            'kode_referensi' => 'UCB-DRP-' . fake()->numerify('##'),
            'judul_skenario' => 'Uji Coba Failover Server Aplikasi & Database ke DRC',
            'daftar_insiden' => 'Gangguan server aplikasi utama akibat kegagalan hardware atau jaringan',
            'jenis_kejadian' => 'Gangguan Infrastruktur Server / Database Utama',
            'tujuan_uji' => 'Memastikan kesiapan tim teknis dan pencapaian target RTO <= 4 jam saat failover',
            'jenis_uji' => 'Simulasi Teknis Failover DRP',
            'tanggal_uji' => date('Y-m-d'),
            'target_rto' => '4 Jam',
            'kriteria_keberhasilan' => 'Aplikasi dan database berhasil diakses melalui DRC dalam waktu kurang dari 4 jam tanpa kehilangan data melebihi RPO 1 jam',
        ];
    }

    public function bcp(): static
    {
        return $this->state(fn () => [
            'kode_referensi' => 'UCB-BCP-' . fake()->numerify('##'),
            'judul_skenario' => 'Simulasi Operasional Prosedur Layanan Alternatif (BCP)',
            'jenis_uji' => 'Simulasi Operasional BCP',
        ]);
    }

    public function drp(): static
    {
        return $this->state(fn () => [
            'kode_referensi' => 'UCB-DRP-' . fake()->numerify('##'),
            'judul_skenario' => 'Simulasi Pemulihan Teknis Infrastruktur & Database (DRP)',
            'jenis_uji' => 'Simulasi Pemulihan Teknis DRP',
        ]);
    }

    public function forStrategi(MkbStrategiPemulihan $strategi): static
    {
        $dampak = $strategi->analisisDampak;

        return $this->state(fn () => [
            'mkb_konteks_id' => $dampak->mkb_konteks_id,
            'mkb_strategi_pemulihan_id' => $strategi->id,
            'daftar_insiden' => $dampak->potensi_insiden,
            'jenis_kejadian' => $strategi->jenis_kejadian,
            'target_rto' => $dampak->rto,
        ]);
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'tanggal_uji' => "{$tahun}-05-15",
        ]);
    }
}
