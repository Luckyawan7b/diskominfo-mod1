<?php

namespace Database\Factories;

use App\Models\MkbKonteks;
use App\Models\MkbSumberDaya;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbSumberDaya>
 */
class MkbSumberDayaFactory extends Factory
{
    protected $model = MkbSumberDaya::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'kategori' => MkbSumberDaya::KATEGORI_SDM,
            'urutan' => 1,
            'nama_sumber_daya' => 'Administrator Sistem & Database',
            'kuantitas' => '2 orang',
            'sumber_penyedia' => 'Internal Dinas Kominfo',
            'strategi_mitigasi' => 'Penugasan personel cadangan (backup) lintas bidang dengan jadwal piket bergilir',
        ];
    }

    public function sdm(): static
    {
        return $this->state(fn () => [
            'kategori' => MkbSumberDaya::KATEGORI_SDM,
            'nama_sumber_daya' => 'Administrator Sistem & Database',
            'kuantitas' => '2 orang',
            'sumber_penyedia' => 'Internal Dinas Kominfo',
        ]);
    }

    public function fasilitasOperasional(): static
    {
        return $this->state(fn () => [
            'kategori' => MkbSumberDaya::KATEGORI_FASILITAS_OPERASIONAL,
            'nama_sumber_daya' => 'Ruang Kerja Alternatif & Perangkat Kerja Darurat',
            'kuantitas' => '1 ruang / 5 unit laptop',
            'sumber_penyedia' => 'Gedung Command Center Pemda',
        ]);
    }

    public function tik(): static
    {
        return $this->state(fn () => [
            'kategori' => MkbSumberDaya::KATEGORI_TIK,
            'nama_sumber_daya' => 'Server Aplikasi & Database Cadangan (DRC)',
            'kuantitas' => '1 cluster utama dan 1 node standby',
            'sumber_penyedia' => 'Pusat Data Daerah / Cloud DRC',
        ]);
    }

    public function eksternalTi(): static
    {
        return $this->state(fn () => [
            'kategori' => MkbSumberDaya::KATEGORI_EKSTERNAL_TI,
            'nama_sumber_daya' => 'Layanan Jaringan Internet Dedicated & Link Backup',
            'kuantitas' => '2 link ISP berbeda',
            'sumber_penyedia' => 'Penyedia Layanan Internet (ISP)',
        ]);
    }
}
