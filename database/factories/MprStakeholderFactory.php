<?php

namespace Database\Factories;

use App\Models\MprPerubahan;
use App\Models\MprStakeholder;
use App\Models\RefJenisResistensi;
use App\Models\RefKategoriStakeholder;
use App\Models\RefTingkatResistensi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprStakeholder>
 */
class MprStakeholderFactory extends Factory
{
    protected $model = MprStakeholder::class;

    public function definition(): array
    {
        $kategoriId = RefKategoriStakeholder::firstOrCreate(['nama' => 'Pemangku kepentingan utama'])->id;
        $jenisId = RefJenisResistensi::firstOrCreate(['nama' => 'Penolakan secara pasif'])->id;
        $tingkatId = RefTingkatResistensi::firstOrCreate(['nama' => 'Floating Voter'])->id;

        return [
            'mpr_perubahan_id'            => MprPerubahan::factory(),
            'nama_stakeholder'            => 'Pengelola Layanan & Walidata OPD',
            'ref_kategori_stakeholder_id' => $kategoriId,
            'ref_jenis_resistensi_id'     => $jenisId,
            'ref_tingkat_resistensi_id'   => $tingkatId,
        ];
    }
}
