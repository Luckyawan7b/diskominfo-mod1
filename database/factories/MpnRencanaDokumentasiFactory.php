<?php

namespace Database\Factories;

use App\Models\MpnPengetahuan;
use App\Models\MpnRencanaDokumentasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnRencanaDokumentasi>
 */
class MpnRencanaDokumentasiFactory extends Factory
{
    protected $model = MpnRencanaDokumentasi::class;

    public function definition(): array
    {
        return [
            'mpn_pengetahuan_id'       => MpnPengetahuan::factory()->terdokumentasi(),
            'target_tahun_ini'         => true,
            'pemilik_pengetahuan'      => 'Bidang Pengelolaan Layanan Digital',
            'tipe_teks'                => true,
            'tipe_gambar'              => true,
            'tipe_audio'               => false,
            'tipe_video'               => false,
            'penanggung_jawab'         => 'Ketua Tim Pengelolaan Data & Dokumentasi',
            'target_waktu_dokumentasi' => 'Triwulan II 2025',
        ];
    }
}
