<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

class DemoMrpSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = DemoDataSeeder::TAHUN_DEMO;

        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opBappeda = User::where('email', DemoDataSeeder::EMAIL_BAPPEDA)->firstOrFail();
        $opDinkes = User::where('email', DemoDataSeeder::EMAIL_DINKES)->firstOrFail();

        $l1 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA)->firstOrFail();
        $l2 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_EOFFICE)->firstOrFail();
        $l3 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING)->firstOrFail();
        $l5 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DINKES_SIMPUS)->firstOrFail();

        $this->seedL1SatuData($tahun, $l1, $opDiskominfo);
        $this->seedL2Eoffice($tahun, $l2, $opDiskominfo);
        $this->seedL3Eplanning($tahun, $l3, $opBappeda);
        $this->seedL5Simpus($tahun, $l5, $opDinkes);

        $this->command?->info('DemoMrpSeeder: MRP tahun 2025 untuk L1 (2/2), L2 (1/2), L3 (2/2), L5 (2/2) selesai.');
    }

    private function seedL1SatuData(int $tahun, Layanan $layanan, User $owner): void
    {
        $konteks = MrpKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            ['created_by' => $owner->id]
        );

        $permintaanData = [
            [
                'id_request'              => 'SR-2025-001',
                'id_pengguna'             => 'NIP-19870412001',
                'waktu_masuk'             => '2025-01-14 09:15:00',
                'cakupan_layanan'         => 'Permohonan Token API Dataset Sektoral',
                'email'                   => 'walidata.disdukcapil@pemda.go.id',
                'no_hp'                   => '0812-3456-7890',
                'kanal_masuk'             => 'Website',
                'url_persyaratan'         => 'https://drive.diskominfo.test/mrp/api-req-001',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Andi (Tim Integrasi Satu Data)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Verifikasi surat penunjukan walidata dan penerbitan client_id/secret sandbox API.',
                'waktu_update'            => '2025-01-15 14:00:00',
                'catatan'                 => 'Akses API aktif dan telah diuji koneksi oleh admin OPD.',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '35 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 3 hari kerja',
                'realisasi_penyelesaian'  => '1 hari kerja',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
            [
                'id_request'              => 'SR-2025-002',
                'id_pengguna'             => 'NIP-19850712002',
                'waktu_masuk'             => '2025-02-04 08:40:00',
                'cakupan_layanan'         => 'Publikasi Dataset Statistik Pendidikan 2024',
                'email'                   => 'data.disdik@pemda.go.id',
                'no_hp'                   => '0813-1111-2222',
                'kanal_masuk'             => 'Website',
                'url_persyaratan'         => 'https://drive.diskominfo.test/mrp/dataset-002',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Sari (Kurator Walidata Diskominfo)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_RENDAH,
                'tindakan'                => 'Validasi kelengkapan kamus metadata SDI dan publikasi ke katalog terbuka.',
                'waktu_update'            => '2025-02-05 11:20:00',
                'catatan'                 => 'Dataset terbit pada katalog publik Portal Satu Data.',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '25 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 2 hari kerja',
                'realisasi_penyelesaian'  => '1 hari kerja',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
            [
                'id_request'              => 'SR-2025-003',
                'id_pengguna'             => '3517xxxxxxxx0045',
                'waktu_masuk'             => '2025-03-11 10:25:00',
                'cakupan_layanan'         => 'Permohonan Data Terbuka Spasial Wilayah Rawan Bencana',
                'email'                   => 'riset@universitas.ac.id',
                'no_hp'                   => '0852-9999-1234',
                'kanal_masuk'             => 'Email',
                'url_persyaratan'         => 'https://drive.diskominfo.test/mrp/riset-003',
                'status'                  => MrpPermintaanLayanan::STATUS_DIPROSES,
                'pic'                     => 'Andi (Tim Integrasi Satu Data)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_TINGGI,
                'tindakan'                => 'Koordinasi verifikasi atribut geospasial bersama BPBD selaku produsen data.',
                'waktu_update'            => '2025-03-14 09:00:00',
                'catatan'                 => 'Menunggu konfirmasi pembaruan shapefile terbaru dari BPBD.',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '50 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 5 hari kerja',
                'realisasi_penyelesaian'  => 'Dalam proses',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_BELUM_TERCAPAI,
            ],
            [
                'id_request'              => 'SR-2025-004',
                'id_pengguna'             => 'NIP-19900203004',
                'waktu_masuk'             => '2025-04-07 13:05:00',
                'cakupan_layanan'         => 'Pendaftaran Akun Admin Produsen Data Baru',
                'email'                   => 'operator.dlh@pemda.go.id',
                'no_hp'                   => '0857-3333-4444',
                'kanal_masuk'             => 'WhatsApp',
                'url_persyaratan'         => null,
                'status'                  => MrpPermintaanLayanan::STATUS_DIKEMBALIKAN,
                'pic'                     => 'Sari (Kurator Walidata Diskominfo)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Permintaan dikembalikan untuk melampirkan SK penunjukan pengelola data OPD.',
                'waktu_update'            => '2025-04-07 13:40:00',
                'catatan'                 => 'Surat tugas pengelola data belum dilampirkan pemohon.',
                'sla_respon'              => '≤ 30 menit',
                'realisasi_respon'        => '25 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 1 hari kerja',
                'realisasi_penyelesaian'  => null,
                'pencapaian_penyelesaian' => null,
            ],
        ];

        foreach ($permintaanData as $row) {
            MrpPermintaanLayanan::updateOrCreate(
                ['id_request' => $row['id_request']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }

        // Form 3c: Masalah (PRB-2025-001 & PRB-2025-002)
        $prb1 = MrpMasalah::updateOrCreate(
            ['id_masalah' => 'PRB-2025-001'],
            [
                'mrp_konteks_id'              => $konteks->id,
                'diagnosa_akar_masalah'       => 'Kapasitas worker API Gateway belum mendukung sinkronisasi serentak dari banyak OPD di awal bulan.',
                'deskripsi_akar_masalah'      => 'Terjadi bottleneck antrean permintaan API pada hari pertama setiap bulan sehingga memicu timeout (INC-2025-001 dan INC-2025-003).',
                'prioritas'                   => MrpMasalah::PRIORITAS_TINGGI,
                'solusi_sementara'            => 'Pembagian jendela waktu sinkronisasi per klaster OPD dan restart worker otomatis.',
                'solusi_permanen'             => 'Implementasi pipeline API Gateway asinkron dan auto-scaling worker (MPR-DISKOMINFO-2025-001).',
                'target_waktu_selesai'        => '2025-06-30',
                'status'                      => MrpMasalah::STATUS_SELESAI_DITUTUP,
                'apakah_memerlukan_perubahan' => true,
                'deskripsi_perubahan'         => 'Pembaruan arsitektur Portal Satu Data v2 dengan API Gateway asinkron dan Redis caching.',
                'created_by'                  => $owner->id,
                'updated_by'                  => $owner->id,
            ]
        );

        $prb2 = MrpMasalah::updateOrCreate(
            ['id_masalah' => 'PRB-2025-002'],
            [
                'mrp_konteks_id'              => $konteks->id,
                'diagnosa_akar_masalah'       => 'Modul impor CSV/GeoJSON belum melakukan streaming parsing untuk berkas berukuran di atas 25 MB.',
                'deskripsi_akar_masalah'      => 'Proses pemuatan seluruh berkas ke memori memicu kehabisan RAM saat beberapa OPD mengunggah dataset geospasial (INC-2025-002 dan INC-2025-004).',
                'prioritas'                   => MrpMasalah::PRIORITAS_TINGGI,
                'solusi_sementara'            => 'Pemecahan dataset menjadi beberapa bagian di bawah 15 MB sebelum diunggah.',
                'solusi_permanen'             => 'Refaktor parser menjadi chunked streaming upload melalui background queue.',
                'target_waktu_selesai'        => '2025-09-30',
                'status'                      => MrpMasalah::STATUS_DALAM_ANALISIS,
                'apakah_memerlukan_perubahan' => true,
                'deskripsi_perubahan'         => 'Peningkatan batas ukuran unggah chunked dan queue worker pemrosesan dataset geospasial.',
                'created_by'                  => $owner->id,
                'updated_by'                  => $owner->id,
            ]
        );

        // Form 3b: Insiden (INC-2025-001 s/d INC-2025-004)
        $inc1 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-001'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb1->id,
                'waktu_terdeteksi'       => '2025-02-03 08:15:00',
                'deskripsi_insiden'      => 'Endpoint sinkronisasi API Portal Satu Data mengalami HTTP 504 Timeout saat pengiriman data awal bulan serentak.',
                'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
                'diagnosa_awal'          => 'Jumlah koneksi paralel worker API mencapai batas maksimum pool.',
                'eskalasi'               => 'Eskalasi ke Tim Infrastruktur & Integrasi Diskominfo',
                'tindakan'               => 'Penambahan worker pool sementara dan pemrosesan ulang antrean webhook gagal.',
                'target_waktu_selesai'   => '2025-02-03 12:15:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-02-03 11:05:00',
                'realisasi_penyelesaian' => '2 Jam 50 Menit',
                'apakah_berulang'        => true,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        $inc2 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-002'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb2->id,
                'waktu_terdeteksi'       => '2025-02-18 13:20:00',
                'deskripsi_insiden'      => 'Gagal mengunggah dataset geospasial GeoJSON berukuran 32 MB pada halaman walidata (Error 500).',
                'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
                'diagnosa_awal'          => 'Batas memory limit PHP/worker terlampaui saat parsing JSON besar.',
                'eskalasi'               => 'Eskalasi ke Tim Pengembang Portal Satu Data',
                'tindakan'               => 'Pembersihan cache sementara dan pembagian berkas unggahan menjadi 2 partisi.',
                'target_waktu_selesai'   => '2025-02-18 17:00:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-02-18 15:45:00',
                'realisasi_penyelesaian' => '2 Jam 25 Menit',
                'apakah_berulang'        => true,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        $inc3 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-003'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb1->id,
                'waktu_terdeteksi'       => '2025-03-03 08:05:00',
                'deskripsi_insiden'      => 'Timeout berulang pada endpoint sinkronisasi API saat pengiriman data awal Maret.',
                'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
                'diagnosa_awal'          => 'Akar masalah bottleneck worker masih dalam tahap migrasi ke arsitektur v2.',
                'eskalasi'               => 'Eskalasi ke Manajemen Masalah (PRB-2025-001)',
                'tindakan'               => 'Penjadwalan ulang cron job OPD secara bertahap dan pengalihan ke worker cadangan.',
                'target_waktu_selesai'   => '2025-03-03 11:00:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-03-03 10:15:00',
                'realisasi_penyelesaian' => '2 Jam 10 Menit',
                'apakah_berulang'        => true,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        $inc4 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-004'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb2->id,
                'waktu_terdeteksi'       => '2025-04-14 10:30:00',
                'deskripsi_insiden'      => 'Proses validasi unggah CSV statistik kependudukan macet pada tahap pratinjau.',
                'prioritas'              => MrpInsiden::PRIORITAS_SEDANG,
                'diagnosa_awal'          => 'Parser memproses seluruh 150 ribu baris secara sinkron pada thread web.',
                'eskalasi'               => 'Eskalasi ke Manajemen Masalah (PRB-2025-002)',
                'tindakan'               => 'Impor dataset melalui script CLI walidata dan pemantauan memori worker.',
                'target_waktu_selesai'   => '2025-04-14 14:00:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-04-14 12:30:00',
                'realisasi_penyelesaian' => '2 Jam 00 Menit',
                'apakah_berulang'        => true,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        // Form 3a: Kueri (Q-2025-001 s/d Q-2025-010)
        $kueriData = [
            [
                'id_kueri'               => 'Q-2025-001',
                'waktu_masuk'            => '2025-01-10 09:10:00',
                'cakupan_layanan'        => 'Katalog Dataset Terbuka',
                'id_pengguna'            => '3517xxxxxxxx0045',
                'email'                  => 'mahasiswa@kampus.ac.id',
                'no_hp'                  => '0852-9999-1234',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Cara mengunduh dataset dalam format JSON via API',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Menanyakan tautan dokumentasi endpoint publik Portal Satu Data.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Service Desk Satu Data',
                'respon'                 => 'Diberikan tautan dokumentasi OpenAPI dan contoh query parameter publik.',
                'waktu_update'           => '2025-01-10 13:10:00',
                'waktu_selesai'          => '2025-01-10 13:10:00',
                'realisasi_penyelesaian' => '4 Jam 00 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2025-002',
                'waktu_masuk'            => '2025-02-03 08:15:00',
                'cakupan_layanan'        => 'Integrasi API OPD',
                'id_pengguna'            => 'NIP-19850712002',
                'email'                  => 'admin.bappeda@pemda.go.id',
                'no_hp'                  => '0813-1111-2222',
                'kanal_masuk'            => 'WA',
                'judul'                  => 'Push data API awal bulan timeout (504)',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Job sinkronisasi pagi ini gagal berulang kali dengan pesan Gateway Timeout.',
                'bukti_tambahan'         => 'Log respons HTTP 504',
                'url_bukti'              => 'https://drive.diskominfo.test/mrp/err-api-a',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Integrasi Diskominfo',
                'respon'                 => 'Ditindaklanjuti pada insiden INC-2025-001; sinkronisasi ulang berhasil dilakukan.',
                'waktu_update'           => '2025-02-03 11:05:00',
                'waktu_selesai'          => '2025-02-03 11:05:00',
                'realisasi_penyelesaian' => '2 Jam 50 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc1->id,
            ],
            [
                'id_kueri'               => 'Q-2025-003',
                'waktu_masuk'            => '2025-02-03 08:22:00',
                'cakupan_layanan'        => 'Integrasi API OPD',
                'id_pengguna'            => 'NIP-19900203004',
                'email'                  => 'admin.dinkes@pemda.go.id',
                'no_hp'                  => '0857-3333-4444',
                'kanal_masuk'            => 'Email',
                'judul'                  => 'Koneksi API Portal Satu Data tidak merespons',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Melaporkan endpoint ingestion tidak dapat diakses sejak pukul 08.15 WIB.',
                'bukti_tambahan'         => 'Tangkapan layar error log',
                'url_bukti'              => 'https://drive.diskominfo.test/mrp/err-api-b',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Integrasi Diskominfo',
                'respon'                 => 'Digabung ke penanganan insiden INC-2025-001 dan layanan telah pulih.',
                'waktu_update'           => '2025-02-03 11:10:00',
                'waktu_selesai'          => '2025-02-03 11:10:00',
                'realisasi_penyelesaian' => '2 Jam 48 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc1->id,
            ],
            [
                'id_kueri'               => 'Q-2025-004',
                'waktu_masuk'            => '2025-02-10 09:00:00',
                'cakupan_layanan'        => 'Dasbor Analitik Daerah',
                'id_pengguna'            => '3517xxxxxxxx0102',
                'email'                  => 'agus.jurnalis@media.id',
                'no_hp'                  => '0811-5555-6677',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Usulan penambahan filter tahun pada grafik kemiskinan',
                'jenis'                  => MrpKueri::JENIS_MASUKAN,
                'deskripsi'              => 'Menyarankan fitur perbandingan multi-tahun langsung pada grafik interaktif publik.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Pemilik Layanan Satu Data',
                'respon'                 => 'Masukan dicatat untuk roadmap pengembangan dasbor Triwulan III.',
                'waktu_update'           => '2025-02-11 09:30:00',
                'waktu_selesai'          => '2025-02-11 09:30:00',
                'realisasi_penyelesaian' => '24 Jam 30 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2025-005',
                'waktu_masuk'            => '2025-02-18 13:20:00',
                'cakupan_layanan'        => 'Unggah Dataset Geospasial',
                'id_pengguna'            => 'NIP-19880506005',
                'email'                  => 'gis.pupr@pemda.go.id',
                'no_hp'                  => '0812-2222-3333',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Gagal unggah berkas GeoJSON jaringan jalan (Error 500)',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Unggahan berkas 32 MB selalu gagal setelah progress bar mencapai 100%.',
                'bukti_tambahan'         => 'Tangkapan layar error 500',
                'url_bukti'              => 'https://drive.diskominfo.test/mrp/err-geo-a',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Pengembang Portal',
                'respon'                 => 'Ditindaklanjuti dalam insiden INC-2025-002; berkas berhasil dipublikasikan dalam 2 partisi.',
                'waktu_update'           => '2025-02-18 15:45:00',
                'waktu_selesai'          => '2025-02-18 15:45:00',
                'realisasi_penyelesaian' => '2 Jam 25 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc2->id,
            ],
            [
                'id_kueri'               => 'Q-2025-006',
                'waktu_masuk'            => '2025-02-18 14:00:00',
                'cakupan_layanan'        => 'Unggah Dataset Geospasial',
                'id_pengguna'            => 'NIP-19920811006',
                'email'                  => 'walidata.bpbd@pemda.go.id',
                'no_hp'                  => '0852-4444-5555',
                'kanal_masuk'            => 'WA',
                'judul'                  => 'Layer peta rawan banjir gagal tersimpan',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Melaporkan modul unggah peta menampilkan pesan server error untuk file besar.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.diskominfo.test/mrp/err-geo-b',
                'urgensi'                => MrpKueri::URGENSI_SEDANG,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Pengembang Portal',
                'respon'                 => 'Dikaitkan dengan insiden INC-2025-002 dan solusi sementara diterapkan.',
                'waktu_update'           => '2025-02-18 16:00:00',
                'waktu_selesai'          => '2025-02-18 16:00:00',
                'realisasi_penyelesaian' => '2 Jam 00 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc2->id,
            ],
            [
                'id_kueri'               => 'Q-2025-007',
                'waktu_masuk'            => '2025-03-03 08:05:00',
                'cakupan_layanan'        => 'Integrasi API OPD',
                'id_pengguna'            => 'NIP-19870923007',
                'email'                  => 'admin.disdukcapil@pemda.go.id',
                'no_hp'                  => '0857-6666-7777',
                'kanal_masuk'            => 'Telepon',
                'judul'                  => 'Sinkronisasi API awal Maret kembali timeout',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Kendala timeout awal bulan terulang pada pengiriman data Maret 2025.',
                'bukti_tambahan'         => 'Log sinkronisasi cron',
                'url_bukti'              => 'https://drive.diskominfo.test/mrp/err-api-c',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Infrastruktur Diskominfo',
                'respon'                 => 'Ditindaklanjuti sebagai insiden berulang INC-2025-003.',
                'waktu_update'           => '2025-03-03 10:15:00',
                'waktu_selesai'          => '2025-03-03 10:15:00',
                'realisasi_penyelesaian' => '2 Jam 10 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc3->id,
            ],
            [
                'id_kueri'               => 'Q-2025-008',
                'waktu_masuk'            => '2025-04-14 10:30:00',
                'cakupan_layanan'        => 'Validasi Dataset CSV',
                'id_pengguna'            => 'NIP-19910304008',
                'email'                  => 'stat.disnaker@pemda.go.id',
                'no_hp'                  => '0813-5656-7878',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Pratinjau CSV 150 ribu baris macet',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Halaman pratinjau berhenti merespons saat memvalidasi data ketenagakerjaan.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.diskominfo.test/mrp/err-csv-a',
                'urgensi'                => MrpKueri::URGENSI_SEDANG,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Walidata Diskominfo',
                'respon'                 => 'Ditindaklanjuti dalam INC-2025-004 dan diimpor via CLI walidata.',
                'waktu_update'           => '2025-04-14 12:30:00',
                'waktu_selesai'          => '2025-04-14 12:30:00',
                'realisasi_penyelesaian' => '2 Jam 00 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc4->id,
            ],
            [
                'id_kueri'               => 'Q-2025-009',
                'waktu_masuk'            => '2025-05-08 11:00:00',
                'cakupan_layanan'        => 'Kamus Metadata SDI',
                'id_pengguna'            => 'NIP-19890615009',
                'email'                  => 'walidata.dishub@pemda.go.id',
                'no_hp'                  => '0811-1010-2020',
                'kanal_masuk'            => 'Email',
                'judul'                  => 'Usulan template Excel metadata untuk dataset transportasi',
                'jenis'                  => MrpKueri::JENIS_MASUKAN,
                'deskripsi'              => 'Mengusulkan contoh pengisian metadata baku khusus sektor perhubungan.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Kurator Walidata Diskominfo',
                'respon'                 => 'Template contoh ditambahkan ke panduan kamus metadata 2025.',
                'waktu_update'           => '2025-05-09 09:00:00',
                'waktu_selesai'          => '2025-05-09 09:00:00',
                'realisasi_penyelesaian' => '22 Jam 00 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2025-010',
                'waktu_masuk'            => '2025-07-02 09:20:00',
                'cakupan_layanan'        => 'Katalog Dataset Terbuka',
                'id_pengguna'            => '3517xxxxxxxx0501',
                'email'                  => 'warga@email.com',
                'no_hp'                  => '0857-2323-4545',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Pertanyaan lisensi penggunaan ulang data terbuka untuk aplikasi komunitas',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Menanyakan ketentuan atribusi saat menggunakan dataset terbuka pada aplikasi mobile.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'PPID & Walidata Diskominfo',
                'respon'                 => 'Dijelaskan ketentuan lisensi terbuka CC-BY 4.0 beserta format atribusi sumber.',
                'waktu_update'           => '2025-07-02 13:40:00',
                'waktu_selesai'          => '2025-07-02 13:40:00',
                'realisasi_penyelesaian' => '4 Jam 20 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
        ];

        foreach ($kueriData as $row) {
            MrpKueri::updateOrCreate(
                ['id_kueri' => $row['id_kueri']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }
    }

    private function seedL2Eoffice(int $tahun, Layanan $layanan, User $owner): void
    {
        // Sengaja dibuat 1/2 (Sebagian): semua tiket berstatus Diajukan / Diproses (belum ada yang Selesai/Ditutup)
        $konteks = MrpKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            ['created_by' => $owner->id]
        );

        $permintaan = [
            [
                'id_request'      => 'SR-2025-005',
                'id_pengguna'     => 'NIP-19830101001',
                'waktu_masuk'     => '2025-08-12 09:00:00',
                'cakupan_layanan' => 'Penerbitan Sertifikat TTE Pejabat Eselon III Baru',
                'email'           => 'kabid.baru@pemda.go.id',
                'no_hp'           => '0812-7700-1122',
                'kanal_masuk'     => 'Website',
                'url_persyaratan' => 'https://drive.diskominfo.test/mrp/tte-005',
                'status'          => MrpPermintaanLayanan::STATUS_DIPROSES,
                'pic'             => 'Tim Persandian Diskominfo',
                'urgensi'         => MrpPermintaanLayanan::URGENSI_TINGGI,
                'tindakan'        => 'Verifikasi berkas pengajuan ke BSrE BSSN, menunggu aktivasi tautan oleh pemohon.',
                'waktu_update'    => '2025-08-12 11:30:00',
                'catatan'         => 'Menunggu pemohon melakukan aktivasi passphrase.',
                'sla_respon'      => '≤ 1 jam',
                'realisasi_respon' => '40 menit',
                'pencapaian_respon' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
            [
                'id_request'      => 'SR-2025-006',
                'id_pengguna'     => 'NIP-19940214002',
                'waktu_masuk'     => '2025-08-14 14:20:00',
                'cakupan_layanan' => 'Pembaruan Struktur Unit Kerja & Delegasi Disposisi e-Office',
                'email'           => 'umum.bkd@pemda.go.id',
                'no_hp'           => '0813-8800-3344',
                'kanal_masuk'     => 'Email',
                'url_persyaratan' => 'https://drive.diskominfo.test/mrp/eoffice-006',
                'status'          => MrpPermintaanLayanan::STATUS_DIAJUKAN,
                'urgensi'         => MrpPermintaanLayanan::URGENSI_SEDANG,
            ],
        ];
        foreach ($permintaan as $row) {
            MrpPermintaanLayanan::updateOrCreate(
                ['id_request' => $row['id_request']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }

        $kueri = [
            [
                'id_kueri'        => 'Q-2025-011',
                'waktu_masuk'     => '2025-08-13 10:15:00',
                'cakupan_layanan' => 'Tanda Tangan Elektronik (TTE)',
                'id_pengguna'     => 'NIP-19860520003',
                'email'           => 'sekdis.pupr@pemda.go.id',
                'no_hp'           => '0812-6611-7788',
                'kanal_masuk'     => 'WA',
                'judul'           => 'Reset passphrase TTE setelah pergantian perangkat',
                'jenis'           => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'       => 'Meminta panduan dan proses reset passphrase sertifikat elektronik.',
                'urgensi'         => MrpKueri::URGENSI_SEDANG,
                'status'          => MrpKueri::STATUS_DIPROSES,
                'pic'             => 'Helpdesk Persandian',
                'respon'          => 'Tautan verifikasi identitas sedang diproses oleh tim persandian.',
                'waktu_update'    => '2025-08-13 11:00:00',
                'apakah_insiden'  => false,
            ],
            [
                'id_kueri'        => 'Q-2025-012',
                'waktu_masuk'     => '2025-08-15 08:50:00',
                'cakupan_layanan' => 'Disposisi Surat Masuk',
                'id_pengguna'     => 'NIP-19910901004',
                'email'           => 'agendaris.bpkad@pemda.go.id',
                'no_hp'           => '0852-9911-2233',
                'kanal_masuk'     => 'Website',
                'judul'           => 'Notifikasi disposisi e-Office terlambat masuk ke aplikasi mobile',
                'jenis'           => MrpKueri::JENIS_KELUHAN,
                'deskripsi'       => 'Notifikasi push baru muncul setelah membuka menu kotak masuk secara manual.',
                'urgensi'         => MrpKueri::URGENSI_SEDANG,
                'status'          => MrpKueri::STATUS_DIAJUKAN,
                'apakah_insiden'  => false,
            ],
        ];
        foreach ($kueri as $row) {
            MrpKueri::updateOrCreate(
                ['id_kueri' => $row['id_kueri']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }
    }

    private function seedL3Eplanning(int $tahun, Layanan $layanan, User $owner): void
    {
        $konteks = MrpKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            ['created_by' => $owner->id]
        );

        $permintaan = [
            [
                'id_request'              => 'SR-2025-007',
                'id_pengguna'             => 'NIP-19840310001',
                'waktu_masuk'             => '2025-02-05 09:00:00',
                'cakupan_layanan'         => 'Penambahan Kamus Usulan Infrastruktur Desa 2025',
                'email'                   => 'camat.timur@pemda.go.id',
                'no_hp'                   => '0813-3300-4411',
                'kanal_masuk'             => 'Website',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Tim Kamus Usulan Bappeda',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Pemetaan kode sub-kegiatan sesuai Kepmendagri 900 dan aktivasi pada formulir Musrenbang.',
                'waktu_update'            => '2025-02-06 15:00:00',
                'catatan'                 => 'Item kamus usulan sudah tersedia bagi seluruh kecamatan.',
                'sla_respon'              => '≤ 2 jam',
                'realisasi_respon'        => '45 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 2 hari kerja',
                'realisasi_penyelesaian'  => '1 hari kerja',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
            [
                'id_request'              => 'SR-2025-008',
                'id_pengguna'             => 'NIP-19900817002',
                'waktu_masuk'             => '2025-03-04 10:15:00',
                'cakupan_layanan'         => 'Aktivasi Role Verifikator Berlapis Kecamatan Baru',
                'email'                   => 'op.kecamatan@pemda.go.id',
                'no_hp'                   => '0813-4400-5522',
                'kanal_masuk'             => 'Email',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Admin e-Planning Bappeda',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_TINGGI,
                'tindakan'                => 'Pemberian hak akses verifikasi tingkat kecamatan sesuai SK Camat.',
                'waktu_update'            => '2025-03-04 14:30:00',
                'catatan'                 => 'Akun aktif dan siap digunakan untuk Forum Kecamatan.',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '30 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 1 hari kerja',
                'realisasi_penyelesaian'  => '4 jam',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
            [
                'id_request'              => 'SR-2025-009',
                'id_pengguna'             => 'NIP-19881122003',
                'waktu_masuk'             => '2025-04-20 11:10:00',
                'cakupan_layanan'         => 'Permintaan Ekspor Matriks Usulan Prioritas Lintas OPD',
                'email'                   => 'perencana.pupr@pemda.go.id',
                'no_hp'                   => '0852-7788-9900',
                'kanal_masuk'             => 'Website',
                'status'                  => MrpPermintaanLayanan::STATUS_DIPROSES,
                'pic'                     => 'Subbidang Data & Informasi Bappeda',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Rekapitulasi pagu indikatif hasil penyelarasan Forum OPD.',
                'waktu_update'            => '2025-04-21 09:00:00',
                'sla_respon'              => '≤ 2 jam',
                'realisasi_respon'        => '1 jam',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
        ];
        foreach ($permintaan as $row) {
            MrpPermintaanLayanan::updateOrCreate(
                ['id_request' => $row['id_request']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }

        $prb3 = MrpMasalah::updateOrCreate(
            ['id_masalah' => 'PRB-2025-003'],
            [
                'mrp_konteks_id'              => $konteks->id,
                'diagnosa_akar_masalah'       => 'Lonjakan akses serentak menjelang penutupan batas input Musrenbang kecamatan dan ketidaksinkronan kode rekening SIPD.',
                'deskripsi_akar_masalah'      => 'Operator menunggu hari terakhir untuk mengunggah usulan bersamaan sehingga beban server meningkat tajam (INC-2025-005 dan INC-2025-006).',
                'prioritas'                   => MrpMasalah::PRIORITAS_TINGGI,
                'solusi_sementara'            => 'Penerapan jendela unggah per zona kecamatan dan impor template Excel darurat.',
                'solusi_permanen'             => 'Restrukturisasi alur verifikasi berlapis (MPR-BAPPEDA-2025-001) dan validasi pra-ekspor SIPD-RI.',
                'target_waktu_selesai'        => '2025-05-31',
                'status'                      => MrpMasalah::STATUS_SELESAI_DITUTUP,
                'apakah_memerlukan_perubahan' => true,
                'deskripsi_perubahan'         => 'Pembagian peran verifikator berlapis kecamatan–bidang Bappeda.',
                'created_by'                  => $owner->id,
                'updated_by'                  => $owner->id,
            ]
        );

        $inc5 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-005'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb3->id,
                'waktu_terdeteksi'       => '2025-02-27 20:10:00',
                'deskripsi_insiden'      => 'Halaman unggah proposal Musrenbang mengalami kelambatan berat menjelang penutupan input kecamatan.',
                'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
                'diagnosa_awal'          => '24 kecamatan mengakses modul unggah dokumen bersamaan pada jam puncak.',
                'eskalasi'               => 'Eskalasi ke Tim Teknis Bappeda & NOC Diskominfo',
                'tindakan'               => 'Penambahan worker aplikasi sementara dan perpanjangan batas waktu input 12 jam.',
                'target_waktu_selesai'   => '2025-02-28 02:00:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-02-27 23:30:00',
                'realisasi_penyelesaian' => '3 Jam 20 Menit',
                'apakah_berulang'        => true,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        $inc6 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-006'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb3->id,
                'waktu_terdeteksi'       => '2025-03-21 14:00:00',
                'deskripsi_insiden'      => 'Validasi ekspor matriks RKPD ke SIPD-RI menolak 18 baris usulan akibat pembaruan kode rekening.',
                'prioritas'              => MrpInsiden::PRIORITAS_SEDANG,
                'diagnosa_awal'          => 'Kamus pemetaan kode rekening 2025 memiliki 3 sub-kegiatan baru dari Kemendagri.',
                'eskalasi'               => 'Eskalasi ke Bidang PPEP Bappeda',
                'tindakan'               => 'Pembaruan tabel pemetaan kode rekening dan ekspor ulang matriks RKPD.',
                'target_waktu_selesai'   => '2025-03-21 18:00:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-03-21 16:45:00',
                'realisasi_penyelesaian' => '2 Jam 45 Menit',
                'apakah_berulang'        => false,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        $kueri = [
            [
                'id_kueri'               => 'Q-2025-013',
                'waktu_masuk'            => '2025-02-12 09:30:00',
                'cakupan_layanan'        => 'Pengajuan Usulan Musrenbang',
                'id_pengguna'            => '3517xxxxxxxx0711',
                'email'                  => 'lpmk.melati@desa.id',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Format proposal teknis usulan perbaikan drainase',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Menanyakan batas ukuran PDF dan kelengkapan foto titik lokasi usulan.',
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Helpdesk Perencanaan Bappeda',
                'respon'                 => 'Dijelaskan batas ukuran maksimal 5 MB dan koordinat GPS wajib diisi.',
                'waktu_update'           => '2025-02-12 12:00:00',
                'waktu_selesai'          => '2025-02-12 12:00:00',
                'realisasi_penyelesaian' => '2 Jam 30 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2025-014',
                'waktu_masuk'            => '2025-02-27 20:10:00',
                'cakupan_layanan'        => 'Unggah Berkas Musrenbang',
                'id_pengguna'            => 'NIP-19840310001',
                'email'                  => 'op.kecamatan.utara@pemda.go.id',
                'kanal_masuk'            => 'WA',
                'judul'                  => 'Portal e-Planning lambat saat unggah berita acara kecamatan',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Proses simpan usulan memutar lama saat banyak kecamatan mengakses serentak.',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Teknis Bappeda',
                'respon'                 => 'Ditangani dalam INC-2025-005 dan jendela waktu input diperpanjang.',
                'waktu_update'           => '2025-02-27 23:30:00',
                'waktu_selesai'          => '2025-02-27 23:30:00',
                'realisasi_penyelesaian' => '3 Jam 20 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc5->id,
            ],
            [
                'id_kueri'               => 'Q-2025-015',
                'waktu_masuk'            => '2025-03-21 14:00:00',
                'cakupan_layanan'        => 'Sinkronisasi SIPD-RI',
                'id_pengguna'            => 'NIP-19891201004',
                'email'                  => 'perencana.bappeda@pemda.go.id',
                'kanal_masuk'            => 'Email',
                'judul'                  => '18 usulan gagal ekspor ke SIPD-RI karena kode sub-kegiatan',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Validasi ekspor mengembalikan error kode rekening tidak ditemukan.',
                'urgensi'                => MrpKueri::URGENSI_SEDANG,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Bidang PPEP Bappeda',
                'respon'                 => 'Ditindaklanjuti pada insiden INC-2025-006; tabel kode telah diperbarui.',
                'waktu_update'           => '2025-03-21 16:45:00',
                'waktu_selesai'          => '2025-03-21 16:45:00',
                'realisasi_penyelesaian' => '2 Jam 45 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc6->id,
            ],
            [
                'id_kueri'               => 'Q-2025-016',
                'waktu_masuk'            => '2025-04-28 10:00:00',
                'cakupan_layanan'        => 'Verifikasi Berlapis Forum OPD',
                'id_pengguna'            => 'NIP-19860404005',
                'email'                  => 'sekretaris.disdik@pemda.go.id',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Saran fitur notifikasi otomatis status verifikasi ke pengusul desa',
                'jenis'                  => MrpKueri::JENIS_MASUKAN,
                'deskripsi'              => 'Mengusulkan tampilan riwayat verifikasi publik agar kelurahan dapat memantau alasan persetujuan/penolakan.',
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Pemilik Layanan e-Planning',
                'respon'                 => 'Masukan diterima dan masuk rencana penyempurnaan modul pelacakan tahun 2026.',
                'waktu_update'           => '2025-04-29 10:00:00',
                'waktu_selesai'          => '2025-04-29 10:00:00',
                'realisasi_penyelesaian' => '24 Jam 00 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
        ];
        foreach ($kueri as $row) {
            MrpKueri::updateOrCreate(
                ['id_kueri' => $row['id_kueri']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }
    }

    private function seedL5Simpus(int $tahun, Layanan $layanan, User $owner): void
    {
        $konteks = MrpKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            ['created_by' => $owner->id]
        );

        $permintaan = [
            [
                'id_request'              => 'SR-2025-010',
                'id_pengguna'             => 'NIP-19880912001',
                'waktu_masuk'             => '2025-03-10 08:30:00',
                'cakupan_layanan'         => 'Aktivasi Bridging SATUSEHAT Puskesmas Wilayah Selatan',
                'email'                   => 'it.puskesmas04@dinkes.go.id',
                'no_hp'                   => '0852-1122-3344',
                'kanal_masuk'             => 'Website',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Tim SIK Dinkes',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_TINGGI,
                'tindakan'                => 'Konfigurasi Organization ID SATUSEHAT dan uji pengiriman bundle FHIR pasien.',
                'waktu_update'            => '2025-03-11 14:00:00',
                'catatan'                 => 'Bridging aktif dan data kunjungan terpantau masuk ke SATUSEHAT.',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '35 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 3 hari kerja',
                'realisasi_penyelesaian'  => '1 hari kerja',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
            [
                'id_request'              => 'SR-2025-011',
                'id_pengguna'             => 'NIP-19930118002',
                'waktu_masuk'             => '2025-06-02 09:45:00',
                'cakupan_layanan'         => 'Penambahan Poli Gigi pada Modul Antrean Online Pasien',
                'email'                   => 'tu.puskesmas11@dinkes.go.id',
                'no_hp'                   => '0852-5566-7788',
                'kanal_masuk'             => 'WhatsApp',
                'status'                  => MrpPermintaanLayanan::STATUS_DIPROSES,
                'pic'                     => 'Admin SIMPUS Dinkes',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Penyesuaian kuota jadwal dokter dan bridging kode poli BPJS.',
                'waktu_update'            => '2025-06-03 10:00:00',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '45 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
            ],
        ];
        foreach ($permintaan as $row) {
            MrpPermintaanLayanan::updateOrCreate(
                ['id_request' => $row['id_request']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }

        $prb4 = MrpMasalah::updateOrCreate(
            ['id_masalah' => 'PRB-2025-004'],
            [
                'mrp_konteks_id'              => $konteks->id,
                'diagnosa_akar_masalah'       => 'Ketidakstabilan koneksi ISP lokal di beberapa Puskesmas pinggiran mengganggu antrean real-time.',
                'deskripsi_akar_masalah'      => 'Aplikasi SIMPUS saat ini memerlukan koneksi sinkron langsung ke server pusat saat mencetak nomor antrean loket (INC-2025-007).',
                'prioritas'                   => MrpMasalah::PRIORITAS_TINGGI,
                'solusi_sementara'            => 'Pengalihan ke pencatatan antrean manual dan input susulan saat koneksi pulih.',
                'solusi_permanen'             => 'Penyediaan modem backup dual-SIM dan modul antrean lokal offline-first.',
                'target_waktu_selesai'        => '2025-10-31',
                'status'                      => MrpMasalah::STATUS_DALAM_ANALISIS,
                'apakah_memerlukan_perubahan' => true,
                'deskripsi_perubahan'         => 'Pengembangan modul antrean offline-first di sisi klien loket Puskesmas.',
                'created_by'                  => $owner->id,
                'updated_by'                  => $owner->id,
            ]
        );

        $inc7 = MrpInsiden::updateOrCreate(
            ['id_insiden' => 'INC-2025-007'],
            [
                'mrp_konteks_id'         => $konteks->id,
                'mrp_masalah_id'         => $prb4->id,
                'waktu_terdeteksi'       => '2025-04-22 08:10:00',
                'deskripsi_insiden'      => 'Loket pendaftaran 3 Puskesmas tidak dapat mencetak nomor antrean online akibat gangguan serat optik wilayah.',
                'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
                'diagnosa_awal'          => 'Koneksi internet utama putus di wilayah utara sehingga bridging antrean tidak merespons.',
                'eskalasi'               => 'Eskalasi ke Tim SIK Dinkes & NOC ISP',
                'tindakan'               => 'Aktivasi tethering/modem cadangan dan pencatatan antrean luring sementara.',
                'target_waktu_selesai'   => '2025-04-22 11:00:00',
                'status'                 => MrpInsiden::STATUS_SELESAI,
                'waktu_selesai'          => '2025-04-22 10:20:00',
                'realisasi_penyelesaian' => '2 Jam 10 Menit',
                'apakah_berulang'        => true,
                'created_by'             => $owner->id,
                'updated_by'             => $owner->id,
            ]
        );

        $kueri = [
            [
                'id_kueri'               => 'Q-2025-017',
                'waktu_masuk'            => '2025-04-22 08:10:00',
                'cakupan_layanan'        => 'Antrean Online Puskesmas',
                'id_pengguna'            => 'NIP-19910515003',
                'email'                  => 'loket.puskesmas08@dinkes.go.id',
                'kanal_masuk'            => 'Telepon',
                'judul'                  => 'Modul antrean loket gagal terhubung ke server SIMPUS',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Koneksi terputus saat jam puncak pelayanan poli pagi sehingga antrean pasien tertahan.',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim SIK Dinkes',
                'respon'                 => 'Ditindaklanjuti dalam insiden INC-2025-007 dengan aktivasi jalur cadangan.',
                'waktu_update'           => '2025-04-22 10:20:00',
                'waktu_selesai'          => '2025-04-22 10:20:00',
                'realisasi_penyelesaian' => '2 Jam 10 Menit',
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc7->id,
            ],
            [
                'id_kueri'               => 'Q-2025-018',
                'waktu_masuk'            => '2025-05-14 09:00:00',
                'cakupan_layanan'        => 'Antrean Online Pasien',
                'id_pengguna'            => '3517xxxxxxxx0890',
                'email'                  => 'pasien.sehat@email.com',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Pertanyaan syarat pendaftaran antrean online poli KIA',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Menanyakan apakah pendaftaran antrean dapat menggunakan nomor KK jika KTP tertinggal.',
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Service Desk SIMPUS Dinkes',
                'respon'                 => 'Dijelaskan NIK yang tertera pada KK dapat digunakan saat registrasi daring.',
                'waktu_update'           => '2025-05-14 10:30:00',
                'waktu_selesai'          => '2025-05-14 10:30:00',
                'realisasi_penyelesaian' => '1 Jam 30 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2025-019',
                'waktu_masuk'            => '2025-06-18 11:15:00',
                'cakupan_layanan'        => 'Rekam Medis Elektronik',
                'id_pengguna'            => 'NIP-19870209004',
                'email'                  => 'dokter.puskesmas02@dinkes.go.id',
                'kanal_masuk'            => 'WA',
                'judul'                  => 'Usulan template cepat catatan anamnesis poli umum',
                'jenis'                  => MrpKueri::JENIS_MASUKAN,
                'deskripsi'              => 'Menyarankan dropdown diagnosa ICD-10 yang paling sering dipakai agar pengisian RME lebih cepat.',
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Tim Pengembang SIMPUS',
                'respon'                 => 'Usulan diterima dan dijadwalkan pada rilis pembaruan UI poli.',
                'waktu_update'           => '2025-06-19 09:15:00',
                'waktu_selesai'          => '2025-06-19 09:15:00',
                'realisasi_penyelesaian' => '22 Jam 00 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
        ];
        foreach ($kueri as $row) {
            MrpKueri::updateOrCreate(
                ['id_kueri' => $row['id_kueri']],
                array_merge($row, [
                    'mrp_konteks_id' => $konteks->id,
                    'created_by'     => $owner->id,
                    'updated_by'     => $owner->id,
                ])
            );
        }
    }
}
