<?php

namespace Database\Factories;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbAnalisisDampak>
 */
class MkbAnalisisDampakFactory extends Factory
{
    protected $model = MkbAnalisisDampak::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'urutan' => 1,
            'potensi_insiden' => 'Gangguan server aplikasi utama akibat kegagalan hardware atau jaringan',
            'modul_terkait' => 'Modul Pengajuan & Verifikasi Permohonan',
            'mtpd' => '24 Jam',
            'rto' => '4 Jam',
            'rpo' => '1 Jam',
            'mbco' => 'Minimal 70% layanan pengajuan dan verifikasi tetap berjalan',
            'kategori_dampak' => 'Sangat Tinggi',
            'prioritas_pemulihan' => 1,
            'dep_manusia' => 'Administrator Sistem, DBA, dan Petugas Loket Pelayanan',
            'dep_informasi_data' => 'Database perizinan aktif dan dokumen pemohon',
            'dep_bangunan_lingkungan' => 'Ruang Server Pusat Data Daerah & Loket Pelayanan',
            'dep_fasilitas_peralatan' => 'Perangkat Server, UPS, Genset, dan PC Operasional',
            'dep_sistem_tik' => 'Server Aplikasi, Database Cluster, Jaringan Intranet/Internet',
            'dep_transportasi' => 'Kendaraan operasional teknisi menuju lokasi DRC/Data Center',
            'dep_pembiayaan_anggaran' => 'Anggaran pemeliharaan darurat dan kontinjensi TIK',
            'dep_mitra_pemasok' => 'Penyedia Layanan Internet (ISP) dan BSrE (TTE)',
            'kategori_keberlangsungan' => 'DRP',
            'skenario_1' => 'Pengalihan penerimaan berkas sementara melalui formulir terstandar/antrean terkelola',
            'skenario_2' => 'Aktivasi node standby pada Disaster Recovery Center (DRC) dan restore backup terakhir',
            'skenario_3' => 'Pelayanan semi-manual di loket darurat hingga infrastruktur utama pulih',
        ];
    }

    public function bcp(): static
    {
        return $this->state(fn () => [
            'kategori_keberlangsungan' => 'BCP',
            'kategori_dampak' => 'Tinggi',
        ]);
    }

    public function drp(): static
    {
        return $this->state(fn () => [
            'kategori_keberlangsungan' => 'DRP',
            'kategori_dampak' => 'Sangat Tinggi',
        ]);
    }

    public function hybrid(): static
    {
        return $this->state(fn () => [
            'kategori_keberlangsungan' => 'Hybrid',
            'kategori_dampak' => 'Tinggi',
        ]);
    }
}
