<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\MpnAlihPengetahuan;
use App\Models\MpnEvaluasiIndikator;
use App\Models\MpnIndikatorCapaian;
use App\Models\MpnKonteks;
use App\Models\MpnPemanfaatan;
use App\Models\MpnPengetahuan;
use App\Models\MpnPengumpulan;
use App\Models\MpnRencanaDokumentasi;
use App\Models\RefAspekPemdi;
use App\Models\RefIndikatorPemdi;
use App\Models\RefMetodePengolahan;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

class DemoMpnSeeder extends Seeder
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

        $aspekData = RefAspekPemdi::where('nama', 'Data')->first() ?? RefAspekPemdi::firstOrFail();
        $aspekTek = RefAspekPemdi::where('nama', 'Teknologi Digital')->first() ?? $aspekData;
        $aspekTataKelola = RefAspekPemdi::where('nama', 'Tata Kelola dan Manajemen')->first() ?? $aspekData;
        $aspekKeterpaduan = RefAspekPemdi::where('nama', 'Keterpaduan Layanan Digital Pemerintah')->first() ?? $aspekData;

        $indTataKelolaData = RefIndikatorPemdi::where('ref_aspek_pemdi_id', $aspekData->id)->first();
        $indTek = RefIndikatorPemdi::where('ref_aspek_pemdi_id', $aspekTek->id)->first() ?? $indTataKelolaData;
        $indManajemen = RefIndikatorPemdi::where('ref_aspek_pemdi_id', $aspekTataKelola->id)->first() ?? $indTataKelolaData;
        $indKeterpaduan = RefIndikatorPemdi::where('ref_aspek_pemdi_id', $aspekKeterpaduan->id)->first() ?? $indTataKelolaData;

        $metodeSintesis = RefMetodePengolahan::where('nama', 'like', '%Sintesis%')->first() ?? RefMetodePengolahan::firstOrFail();
        $metodeRingkas = RefMetodePengolahan::where('nama', 'like', '%Penyimpulan%')->first() ?? $metodeSintesis;
        $metodeTacit = RefMetodePengolahan::where('nama', 'like', '%Tacit%')->first() ?? $metodeSintesis;
        $metodeMateri = RefMetodePengolahan::where('nama', 'like', '%Pembelajaran%')->first() ?? $metodeSintesis;

        // ── L1: Portal Satu Data Daerah (4/4 Lengkap, termasuk revisi -REV1 & rating observer) ──
        $konteksL1 = MpnKonteks::updateOrCreate(
            ['layanan_id' => $l1->id, 'tahun_penilaian' => $tahun],
            ['tahun_pelaksanaan' => $tahun, 'created_by' => $opDiskominfo->id]
        );

        $indL1Data = [
            [
                'urutan'        => 1,
                'indikator'     => 'Persentase pengetahuan kritis integrasi & tata kelola Satu Data yang terdokumentasi (%)',
                'kondisi_as_is' => 40.00,
                'kondisi_to_be' => 85.00,
                'evaluasi'      => [
                    'realisasi'         => 92.00,
                    'analisis'          => 'Dokumentasi API integrasi, kamus metadata, dan runbook failover DRC telah lengkap dan tervalidasi.',
                    'tindak_lanjut'     => 'Pertahankan pembaruan otomatis dokumen pada setiap rilis v2.x.',
                    'pelaksana_terkait' => 'Bidang E-Government & Tim Walidata Diskominfo',
                ],
            ],
            [
                'urutan'        => 2,
                'indikator'     => 'Persentase OPD produsen data yang mengikuti kegiatan alih pengetahuan API Satu Data (%)',
                'kondisi_as_is' => 30.00,
                'kondisi_to_be' => 90.00,
                'evaluasi'      => [
                    'realisasi'         => 94.74,
                    'analisis'          => '36 dari 38 OPD hadir pada workshop dan mentoring teknis integrasi API.',
                    'tindak_lanjut'     => 'Pendampingan khusus bagi 2 OPD sisa pada awal Triwulan I tahun berikutnya.',
                    'pelaksana_terkait' => 'Tim Integrasi Aplikasi & Forum Walidata Daerah',
                ],
            ],
            [
                'urutan'        => 3,
                'indikator'     => 'Tingkat pemanfaatan repositori SIMPAN oleh pengelola data OPD (%)',
                'kondisi_as_is' => 25.00,
                'kondisi_to_be' => 80.00,
                'evaluasi'      => [
                    'realisasi'         => 76.50,
                    'analisis'          => 'Akses dokumen arsip dan draft panduan internal masih memerlukan sosialisasi kanal pencarian terpusat.',
                    'tindak_lanjut'     => 'Menambahkan tautan langsung repositori SIMPAN pada halaman dashboard walidata.',
                    'pelaksana_terkait' => 'Tim Pengelolaan Pengetahuan Diskominfo',
                ],
            ],
        ];

        foreach ($indL1Data as $item) {
            $ind = MpnIndikatorCapaian::updateOrCreate(
                ['mpn_konteks_id' => $konteksL1->id, 'urutan' => $item['urutan']],
                [
                    'indikator'     => $item['indikator'],
                    'kondisi_as_is' => $item['kondisi_as_is'],
                    'kondisi_to_be' => $item['kondisi_to_be'],
                ]
            );
            MpnEvaluasiIndikator::updateOrCreate(
                ['mpn_indikator_capaian_id' => $ind->id],
                $item['evaluasi']
            );
        }

        // 4 Pengetahuan L1 (2 Sudah + 2 Belum -> auto-create rencana dokumentasi via observer)
        $p1 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL1->id, 'nama_sub_fitur' => 'Integrasi API Data Sektoral'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Standar Spesifikasi REST API & Autentikasi Token Portal Satu Data v2',
                'sudah_terdokumentasi'   => 'Sudah',
                'ref_aspek_pemdi_id'     => $aspekData->id,
                'ref_indikator_pemdi_id' => $indTataKelolaData?->id,
                'apakah_terdokumentasi'  => true,
                'created_by'             => $opDiskominfo->id,
            ]
        );

        $p2 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL1->id, 'nama_sub_fitur' => 'Validasi Metadata & Walidata'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Pedoman Baku Kamus Metadata Sektoral & Tata Cara Kurasi Dataset OPD',
                'sudah_terdokumentasi'   => 'Sudah',
                'ref_aspek_pemdi_id'     => $aspekTataKelola->id,
                'ref_indikator_pemdi_id' => $indManajemen?->id,
                'apakah_terdokumentasi'  => true,
                'created_by'             => $opDiskominfo->id,
            ]
        );

        $p3 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL1->id, 'nama_sub_fitur' => 'Pemulihan Bencana & Failover DRC'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Runbook Teknis Failover Database & Switchover DNS ke DRC',
                'sudah_terdokumentasi'   => 'Belum',
                'ref_aspek_pemdi_id'     => $aspekTek->id,
                'ref_indikator_pemdi_id' => $indTek?->id,
                'apakah_terdokumentasi'  => false,
                'created_by'             => $opDiskominfo->id,
            ]
        );
        MpnRencanaDokumentasi::updateOrCreate(
            ['mpn_pengetahuan_id' => $p3->id],
            [
                'target_tahun_ini'         => true,
                'pemilik_pengetahuan'      => 'Bidang Infrastruktur & Keamanan Informasi',
                'tipe_teks'                => true,
                'tipe_gambar'              => true,
                'tipe_audio'               => false,
                'tipe_video'               => true,
                'penanggung_jawab'         => 'Ketua Tim Infrastruktur Server & DRC',
                'target_waktu_dokumentasi' => 'Triwulan II 2025',
            ]
        );

        $p4 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL1->id, 'nama_sub_fitur' => 'Pengelolaan Permintaan Dataset Publik'],
            [
                'layanan_prioritas'      => false,
                'nama_pengetahuan'       => 'Panduan Penanganan Permohonan Dataset Khusus & Anonimisasi Data',
                'sudah_terdokumentasi'   => 'Belum',
                'ref_aspek_pemdi_id'     => $aspekKeterpaduan->id,
                'ref_indikator_pemdi_id' => $indKeterpaduan?->id,
                'apakah_terdokumentasi'  => false,
                'created_by'             => $opDiskominfo->id,
            ]
        );
        MpnRencanaDokumentasi::updateOrCreate(
            ['mpn_pengetahuan_id' => $p4->id],
            [
                'target_tahun_ini'         => true,
                'pemilik_pengetahuan'      => 'Tim Walidata & PPID Diskominfo',
                'tipe_teks'                => true,
                'tipe_gambar'              => false,
                'tipe_audio'               => false,
                'tipe_video'               => false,
                'penanggung_jawab'         => 'Koordinator Walidata Daerah',
                'target_waktu_dokumentasi' => 'Triwulan III 2025',
            ]
        );

        // 5 Pengumpulan L1 (termasuk 1 versi revisi -REV1 & variasi status/visibilitas/lokasi)
        $kL1_1 = MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DISKOMINFO-2025-001'],
            [
                'mpn_pengetahuan_id'        => $p1->id,
                'revisi_dari_id'            => null,
                'nama_pengetahuan'          => 'Spesifikasi REST API Integrasi Portal Satu Data v1 (Rilis Awal)',
                'tanggal_pengumpulan'       => '2025-02-10',
                'unit_pengumpulan'          => 'Bidang E-Government Diskominfo',
                'lokasi_penyimpanan_lain'   => 'SIMPAN',
                'keterangan_lokasi_lainnya' => 'Repositori Pengetahuan Resmi SIMPAN Daerah',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Publik',
                'ref_metode_pengolahan_id'  => $metodeSintesis->id,
                'deskripsi_pengolahan'      => 'Sintesis spesifikasi OpenAPI 3.1, contoh payload JSON, dan panduan autentikasi token.',
                'tanggal_update_terakhir'   => '2025-02-18',
                'penulis'                   => 'Tim Arsitektur Integrasi Diskominfo',
                'label_tags'                => 'api, satu-data, integrasi, openapi',
                'kontributor'               => 'Admin Teknis Bappeda & Disdukcapil',
                'url'                       => 'https://simpan.diskominfo.test/kb/MRP-DISKOMINFO-2025-001',
            ]
        );

        $kL1_1_rev = MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DISKOMINFO-2025-001-REV1'],
            [
                'mpn_pengetahuan_id'        => $p1->id,
                'revisi_dari_id'            => $kL1_1->id,
                'nama_pengetahuan'          => 'Spesifikasi REST API Portal Satu Data v2 (Penambahan OAuth2 & Webhook)',
                'tanggal_pengumpulan'       => '2025-04-22',
                'unit_pengumpulan'          => 'Bidang E-Government Diskominfo',
                'lokasi_penyimpanan_lain'   => 'SIMPAN',
                'keterangan_lokasi_lainnya' => 'Pembaruan versi v2 dengan dukungan webhook status sinkronisasi',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Publik',
                'ref_metode_pengolahan_id'  => $metodeSintesis->id,
                'deskripsi_pengolahan'      => 'Pemutakhiran dokumentasi endpoint v2, skema webhook error handling, dan batas rate-limiting.',
                'tanggal_update_terakhir'   => '2025-05-02',
                'penulis'                   => 'Tim Arsitektur Integrasi Diskominfo',
                'label_tags'                => 'api-v2, oauth2, webhook, satu-data',
                'kontributor'               => 'Tim Keamanan Informasi & Walidata OPD',
                'url'                       => 'https://simpan.diskominfo.test/kb/MRP-DISKOMINFO-2025-001-REV1',
            ]
        );

        $kL1_2 = MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DISKOMINFO-2025-002'],
            [
                'mpn_pengetahuan_id'        => $p3->id,
                'revisi_dari_id'            => null,
                'nama_pengetahuan'          => 'Runbook Teknis Failover Database & DNS ke Environment DRC',
                'tanggal_pengumpulan'       => '2025-05-28',
                'unit_pengumpulan'          => 'Tim Infrastruktur & CSIRT Diskominfo',
                'lokasi_penyimpanan_lain'   => 'Database Manajemen Keberlangsungan',
                'keterangan_lokasi_lainnya' => 'Tautan SOP pemulihan pada modul MKB (UCB-DRP-01)',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Internal',
                'ref_metode_pengolahan_id'  => $metodeTacit->id,
                'deskripsi_pengolahan'      => 'Kodifikasi tacit knowledge DBA senior menjadi checklist langkah failover langkah-demi-langkah.',
                'tanggal_update_terakhir'   => '2025-06-05',
                'penulis'                   => 'Koordinator Infrastruktur & DBA',
                'label_tags'                => 'drp, failover, drc, runbook',
                'kontributor'               => 'Tim NOC Cloud Provider',
                'url'                       => 'https://simpan.diskominfo.test/kb/MRP-DISKOMINFO-2025-002',
            ]
        );

        MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DISKOMINFO-2025-003'],
            [
                'mpn_pengetahuan_id'        => $p2->id,
                'revisi_dari_id'            => null,
                'nama_pengetahuan'          => 'Kamus Metadata Baku Data Sektoral Daerah Tahun 2025',
                'tanggal_pengumpulan'       => '2025-07-14',
                'unit_pengumpulan'          => 'Tim Walidata Diskominfo',
                'lokasi_penyimpanan_lain'   => 'Database Manajemen Perubahan',
                'keterangan_lokasi_lainnya' => 'Disusun paralel dengan perubahan arsitektur Portal Satu Data v2',
                'status_publikasi_simpan'   => 'Draft',
                'visibilitas_dokumen'       => 'Internal',
                'ref_metode_pengolahan_id'  => $metodeRingkas->id,
                'deskripsi_pengolahan'      => 'Penyusunan ringkasan standar atribut metadata sesuai Perpres Satu Data Indonesia.',
                'tanggal_update_terakhir'   => '2025-07-20',
                'penulis'                   => 'Koordinator Walidata Daerah',
                'label_tags'                => 'metadata, walidata, draft',
                'kontributor'               => 'BPS Daerah & Bappeda',
                'url'                       => 'https://simpan.diskominfo.test/kb/MRP-DISKOMINFO-2025-003',
            ]
        );

        MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DISKOMINFO-2025-004'],
            [
                'mpn_pengetahuan_id'        => $p4->id,
                'revisi_dari_id'            => null,
                'nama_pengetahuan'          => 'Arsip SOP Pengiriman Berkas CSV Manual Periode Sebelum Integrasi API',
                'tanggal_pengumpulan'       => '2025-01-15',
                'unit_pengumpulan'          => 'Tim Helpdesk Satu Data',
                'lokasi_penyimpanan_lain'   => 'Lainnya',
                'keterangan_lokasi_lainnya' => 'Google Workspace Arsip Tata Kelola Lama',
                'status_publikasi_simpan'   => 'Diarsipkan',
                'visibilitas_dokumen'       => 'Internal',
                'ref_metode_pengolahan_id'  => $metodeMateri->id,
                'deskripsi_pengolahan'      => 'Diarsipkan sebagai referensi historis pasca berlakunya integrasi API otomatis.',
                'tanggal_update_terakhir'   => '2025-06-30',
                'penulis'                   => 'Service Desk Diskominfo',
                'label_tags'                => 'arsip, sop-lama, csv',
                'kontributor'               => 'Operator Walidata OPD',
                'url'                       => 'https://simpan.diskominfo.test/kb/MRP-DISKOMINFO-2025-004',
            ]
        );

        // Pemanfaatan (rating otomatis via MpnPemanfaatanObserver)
        $pemanfaatanL1 = [
            ['pengumpulan' => $kL1_1, 'tanggal' => '2025-03-05', 'jenis' => 'Internal', 'unit' => 'Tim TI Bappeda & Disdukcapil', 'tujuan' => 'Acuan awal penyambungan endpoint API ke Portal Satu Data.', 'rating' => 4],
            ['pengumpulan' => $kL1_1_rev, 'tanggal' => '2025-05-12', 'jenis' => 'Internal', 'unit' => '38 Admin Teknis OPD', 'tujuan' => 'Implementasi autentikasi OAuth2 dan pengujian payload pada sandbox v2.', 'rating' => 5],
            ['pengumpulan' => $kL1_1_rev, 'tanggal' => '2025-06-18', 'jenis' => 'Publik', 'unit' => 'Peneliti & Akademisi Perguruan Tinggi', 'tujuan' => 'Konsumsi endpoint open data statistik daerah untuk riset kebijakan publik.', 'rating' => 5],
            ['pengumpulan' => $kL1_2, 'tanggal' => '2025-06-10', 'jenis' => 'Internal', 'unit' => 'Tim NOC & DBA Diskominfo', 'tujuan' => 'Referensi utama saat pelaksanaan uji coba failover DRP (UCB-DRP-01).', 'rating' => 5],
        ];
        foreach ($pemanfaatanL1 as $pm) {
            MpnPemanfaatan::updateOrCreate(
                [
                    'mpn_pengumpulan_id'  => $pm['pengumpulan']->id,
                    'tanggal_pemanfaatan' => $pm['tanggal'],
                    'unit_pengguna'       => $pm['unit'],
                ],
                [
                    'jenis_pengguna'     => $pm['jenis'],
                    'tujuan_pemanfaatan' => $pm['tujuan'],
                    'rating'             => $pm['rating'],
                    'created_by'         => $opDiskominfo->id,
                ]
            );
        }

        // Alih Pengetahuan L1
        $alihL1 = [
            [
                'pengumpulan' => $kL1_1_rev,
                'tanggal'     => '2025-04-28',
                'pelatihan'   => true,
                'workshop'    => true,
                'sosialisasi' => false,
                'mentoring'   => false,
                'sharing'     => false,
                'penerima'    => '38 Admin Teknis & Walidata Perangkat Daerah',
                'hasil'       => 'Seluruh peserta berhasil menguji autentikasi OAuth2 dan sinkronisasi data contoh di lingkungan sandbox.',
            ],
            [
                'pengumpulan' => $kL1_2,
                'tanggal'     => '2025-06-16',
                'pelatihan'   => false,
                'workshop'    => false,
                'sosialisasi' => false,
                'mentoring'   => true,
                'sharing'     => true,
                'penerima'    => 'Tim Piket Operasional Server & CSIRT Diskominfo',
                'hasil'       => 'Anggota tim cadangan mampu menjalankan prosedur failover DRC mandiri di bawah target RTO 2 jam.',
            ],
            [
                'pengumpulan' => $kL1_1,
                'tanggal'     => '2025-03-14',
                'pelatihan'   => false,
                'workshop'    => false,
                'sosialisasi' => true,
                'mentoring'   => false,
                'sharing'     => true,
                'penerima'    => 'Forum Walidata Daerah & Pejabat Fungsional Statistisi',
                'hasil'       => 'Kesepakatan standar metadata dan jadwal migrasi otomatis lintas OPD.',
            ],
        ];
        foreach ($alihL1 as $al) {
            MpnAlihPengetahuan::updateOrCreate(
                ['mpn_pengumpulan_id' => $al['pengumpulan']->id, 'tanggal_kegiatan' => $al['tanggal']],
                [
                    'metode_pelatihan'     => $al['pelatihan'],
                    'metode_workshop'      => $al['workshop'],
                    'metode_sosialisasi'   => $al['sosialisasi'],
                    'metode_mentoring'     => $al['mentoring'],
                    'metode_sharing'       => $al['sharing'],
                    'metode_lainnya'       => false,
                    'penerima_pengetahuan' => $al['penerima'],
                    'hasil_evaluasi'       => $al['hasil'],
                ]
            );
        }

        // ── L2: e-Office & TTE (2/4 Sebagian: hanya Indikator Capaian & Inventarisasi Pengetahuan) ──
        $konteksL2 = MpnKonteks::updateOrCreate(
            ['layanan_id' => $l2->id, 'tahun_penilaian' => $tahun],
            ['tahun_pelaksanaan' => $tahun, 'created_by' => $opDiskominfo->id]
        );

        MpnIndikatorCapaian::updateOrCreate(
            ['mpn_konteks_id' => $konteksL2->id, 'urutan' => 1],
            ['indikator' => 'Persentase SOP penerbitan & pencabutan sertifikat TTE ASN yang terdokumentasi', 'kondisi_as_is' => 50.00, 'kondisi_to_be' => 100.00]
        );
        MpnIndikatorCapaian::updateOrCreate(
            ['mpn_konteks_id' => $konteksL2->id, 'urutan' => 2],
            ['indikator' => 'Ketersediaan panduan troubleshooting cepat e-Office bagi admin OPD', 'kondisi_as_is' => 40.00, 'kondisi_to_be' => 90.00]
        );

        MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL2->id, 'nama_sub_fitur' => 'Manajemen Sertifikat TTE BSrE'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Prosedur Pendaftaran, Pembaruan, dan Pemulihan Passphrase TTE ASN',
                'sudah_terdokumentasi'   => 'Sudah',
                'ref_aspek_pemdi_id'     => $aspekTataKelola->id,
                'ref_indikator_pemdi_id' => $indManajemen?->id,
                'apakah_terdokumentasi'  => true,
                'created_by'             => $opDiskominfo->id,
            ]
        );
        $pL2_2 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL2->id, 'nama_sub_fitur' => 'Penanganan Surat Darurat / Kontinjensi'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Panduan Verifikasi Keabsahan QR Code Dokumen Saat Gangguan Server',
                'sudah_terdokumentasi'   => 'Belum',
                'ref_aspek_pemdi_id'     => $aspekTek->id,
                'ref_indikator_pemdi_id' => $indTek?->id,
                'apakah_terdokumentasi'  => false,
                'created_by'             => $opDiskominfo->id,
            ]
        );
        MpnRencanaDokumentasi::updateOrCreate(
            ['mpn_pengetahuan_id' => $pL2_2->id],
            [
                'target_tahun_ini'         => true,
                'pemilik_pengetahuan'      => 'Bidang Persandian & Keamanan Informasi',
                'tipe_teks'                => true,
                'tipe_gambar'              => true,
                'penanggung_jawab'         => 'Ketua Tim Persandian',
                'target_waktu_dokumentasi' => 'Triwulan III 2025',
            ]
        );

        // ── L3: e-Planning & Musrenbang (Bappeda — 4/4 Lengkap) ───────────────────
        $konteksL3 = MpnKonteks::updateOrCreate(
            ['layanan_id' => $l3->id, 'tahun_penilaian' => $tahun],
            ['tahun_pelaksanaan' => $tahun, 'created_by' => $opBappeda->id]
        );

        $indL3a = MpnIndikatorCapaian::updateOrCreate(
            ['mpn_konteks_id' => $konteksL3->id, 'urutan' => 1],
            ['indikator' => 'Persentase dokumen panduan pemetaan kode Kepmendagri & SIPD-RI yang mutakhir', 'kondisi_as_is' => 55.00, 'kondisi_to_be' => 90.00]
        );
        MpnEvaluasiIndikator::updateOrCreate(
            ['mpn_indikator_capaian_id' => $indL3a->id],
            [
                'realisasi'         => 95.00,
                'analisis'          => 'Seluruh panduan kamus usulan dan pemetaan kode rekening 2025 dipublikasikan sebelum Musrenbang kecamatan.',
                'tindak_lanjut'     => 'Pemutakhiran rutin setiap ada pembaruan regulasi kodefikasi Kemendagri.',
                'pelaksana_terkait' => 'Bidang PPEP Bappeda',
            ]
        );

        $indL3b = MpnIndikatorCapaian::updateOrCreate(
            ['mpn_konteks_id' => $konteksL3->id, 'urutan' => 2],
            ['indikator' => 'Cakupan operator kecamatan yang mengikuti pelatihan alur verifikasi RKPD baru', 'kondisi_as_is' => 45.00, 'kondisi_to_be' => 95.00]
        );
        MpnEvaluasiIndikator::updateOrCreate(
            ['mpn_indikator_capaian_id' => $indL3b->id],
            [
                'realisasi'         => 82.00,
                'analisis'          => 'Masih terdapat pergantian operator di 3 kecamatan sehingga belum seluruhnya mengikuti sesi praktik.',
                'tindak_lanjut'     => 'Menyelenggarakan sesi pendampingan daring khusus operator kecamatan baru.',
                'pelaksana_terkait' => 'Subbidang Data & Informasi Perencanaan Bappeda',
            ]
        );

        $pL3_1 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL3->id, 'nama_sub_fitur' => 'Verifikasi & Pemetaan Kamus Usulan'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Pedoman Verifikasi Usulan Musrenbang & Pemetaan Kode Rekening SIPD-RI 2025',
                'sudah_terdokumentasi'   => 'Sudah',
                'ref_aspek_pemdi_id'     => $aspekTataKelola->id,
                'ref_indikator_pemdi_id' => $indManajemen?->id,
                'apakah_terdokumentasi'  => true,
                'created_by'             => $opBappeda->id,
            ]
        );
        $pL3_2 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL3->id, 'nama_sub_fitur' => 'Klinik Operasional Musrenbang Kecamatan'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'FAQ Penyelesaian Penolakan Sinkronisasi Data Usulan ke SIPD-RI',
                'sudah_terdokumentasi'   => 'Belum',
                'ref_aspek_pemdi_id'     => $aspekKeterpaduan->id,
                'ref_indikator_pemdi_id' => $indKeterpaduan?->id,
                'apakah_terdokumentasi'  => false,
                'created_by'             => $opBappeda->id,
            ]
        );
        MpnRencanaDokumentasi::updateOrCreate(
            ['mpn_pengetahuan_id' => $pL3_2->id],
            [
                'target_tahun_ini'         => true,
                'pemilik_pengetahuan'      => 'Tim Teknis e-Planning Bappeda',
                'tipe_teks'                => true,
                'tipe_video'               => true,
                'penanggung_jawab'         => 'Koordinator Helpdesk Perencanaan',
                'target_waktu_dokumentasi' => 'Triwulan II 2025',
            ]
        );

        $kL3_1 = MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-BAPPEDA-2025-001'],
            [
                'mpn_pengetahuan_id'        => $pL3_1->id,
                'nama_pengetahuan'          => 'Pedoman Verifikasi Usulan Musrenbang Tahun Perencanaan 2025',
                'tanggal_pengumpulan'       => '2025-01-25',
                'unit_pengumpulan'          => 'Bidang PPEP Bappeda',
                'lokasi_penyimpanan_lain'   => 'SIMPAN',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Publik',
                'ref_metode_pengolahan_id'  => $metodeMateri->id,
                'deskripsi_pengolahan'      => 'Disusun menjadi modul panduan langkah demi langkah verifikasi usulan kecamatan & OPD.',
                'tanggal_update_terakhir'   => '2025-01-30',
                'penulis'                   => 'Tim Fungsional Perencana Bappeda',
                'label_tags'                => 'musrenbang, rkpd, sipd, bappeda',
                'kontributor'               => 'Verifikator OPD & BPKAD',
                'url'                       => 'https://simpan.bappeda.test/kb/MRP-BAPPEDA-2025-001',
            ]
        );

        $kL3_1_rev = MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-BAPPEDA-2025-001-REV1'],
            [
                'mpn_pengetahuan_id'        => $pL3_1->id,
                'revisi_dari_id'            => $kL3_1->id,
                'nama_pengetahuan'          => 'Pedoman Verifikasi Usulan Musrenbang (Revisi Alur Verifikasi Berlapis)',
                'tanggal_pengumpulan'       => '2025-04-08',
                'unit_pengumpulan'          => 'Bidang PPEP Bappeda',
                'lokasi_penyimpanan_lain'   => 'SIMPAN',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Publik',
                'ref_metode_pengolahan_id'  => $metodeSintesis->id,
                'deskripsi_pengolahan'      => 'Penyesuaian alur persetujuan lintas bidang sesuai hasil perubahan organisasi MPR-BAPPEDA-2025-001.',
                'tanggal_update_terakhir'   => '2025-04-12',
                'penulis'                   => 'Tim Fungsional Perencana Bappeda',
                'label_tags'                => 'musrenbang, verifikasi-berlapis, revisi',
                'kontributor'               => 'Tim Pengelola Perubahan Bappeda',
                'url'                       => 'https://simpan.bappeda.test/kb/MRP-BAPPEDA-2025-001-REV1',
            ]
        );

        MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-BAPPEDA-2025-002'],
            [
                'mpn_pengetahuan_id'        => $pL3_2->id,
                'nama_pengetahuan'          => 'FAQ Penyelesaian Kendala Sinkronisasi Data ke SIPD-RI',
                'tanggal_pengumpulan'       => '2025-03-18',
                'unit_pengumpulan'          => 'Tim Helpdesk Perencanaan Bappeda',
                'lokasi_penyimpanan_lain'   => 'Database Manajemen Relasi Pengguna',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Internal',
                'ref_metode_pengolahan_id'  => $metodeTacit->id,
                'deskripsi_pengolahan'      => 'Kompilasi solusi dari tiket keluhan operator kecamatan saat Musrenbang berlangsung.',
                'tanggal_update_terakhir'   => '2025-03-25',
                'penulis'                   => 'Koordinator Helpdesk Perencanaan',
                'label_tags'                => 'faq, sipd-ri, troubleshooting',
                'kontributor'               => 'Operator Kecamatan',
                'url'                       => 'https://simpan.bappeda.test/kb/MRP-BAPPEDA-2025-002',
            ]
        );

        MpnPemanfaatan::updateOrCreate(
            ['mpn_pengumpulan_id' => $kL3_1_rev->id, 'tanggal_pemanfaatan' => '2025-04-20', 'unit_pengguna' => 'Verifikator 24 Kecamatan'],
            ['jenis_pengguna' => 'Internal', 'tujuan_pemanfaatan' => 'Pedoman teknis pelaksanaan verifikasi usulan RKPD dengan alur berlapis baru.', 'rating' => 5, 'created_by' => $opBappeda->id]
        );
        MpnPemanfaatan::updateOrCreate(
            ['mpn_pengumpulan_id' => $kL3_1->id, 'tanggal_pemanfaatan' => '2025-02-15', 'unit_pengguna' => 'Masyarakat & Delegasi Musrenbang'],
            ['jenis_pengguna' => 'Publik', 'tujuan_pemanfaatan' => 'Acuan pengajuan usulan prioritas desa/kelurahan.', 'rating' => 4, 'created_by' => $opBappeda->id]
        );

        MpnAlihPengetahuan::updateOrCreate(
            ['mpn_pengumpulan_id' => $kL3_1_rev->id, 'tanggal_kegiatan' => '2025-04-14'],
            [
                'metode_sosialisasi'   => true,
                'metode_workshop'      => true,
                'penerima_pengetahuan' => 'Operator Perencanaan Kecamatan & Verifikator OPD',
                'hasil_evaluasi'       => 'Alur verifikasi baru dipahami dan langsung diterapkan tanpa menghambat jadwal Forum OPD.',
            ]
        );

        // ── L5: SIMPUS (Dinkes — 4/4 Lengkap) ────────────────────────────────────
        $konteksL5 = MpnKonteks::updateOrCreate(
            ['layanan_id' => $l5->id, 'tahun_penilaian' => $tahun],
            ['tahun_pelaksanaan' => $tahun, 'created_by' => $opDinkes->id]
        );

        $indL5 = MpnIndikatorCapaian::updateOrCreate(
            ['mpn_konteks_id' => $konteksL5->id, 'urutan' => 1],
            ['indikator' => 'Persentase Puskesmas yang memiliki panduan standar integrasi RME SATUSEHAT & mode luring', 'kondisi_as_is' => 60.00, 'kondisi_to_be' => 100.00]
        );
        MpnEvaluasiIndikator::updateOrCreate(
            ['mpn_indikator_capaian_id' => $indL5->id],
            [
                'realisasi'         => 100.00,
                'analisis'          => 'Seluruh 28 Puskesmas telah menerima panduan operasional RME dan prosedur darurat jaringan.',
                'tindak_lanjut'     => 'Update berkala mengikuti standar FHIR Kemenkes terbaru.',
                'pelaksana_terkait' => 'Tim Sistem Informasi Kesehatan Dinkes',
            ]
        );

        $pL5_1 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL5->id, 'nama_sub_fitur' => 'Integrasi RME & SATUSEHAT'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'Panduan Pemetaan Diagnosa ICD-10 & Pengiriman Bundle FHIR ke SATUSEHAT',
                'sudah_terdokumentasi'   => 'Sudah',
                'ref_aspek_pemdi_id'     => $aspekKeterpaduan->id,
                'ref_indikator_pemdi_id' => $indKeterpaduan?->id,
                'apakah_terdokumentasi'  => true,
                'created_by'             => $opDinkes->id,
            ]
        );
        $pL5_2 = MpnPengetahuan::updateOrCreate(
            ['mpn_konteks_id' => $konteksL5->id, 'nama_sub_fitur' => 'Antrean Pasien Offline-First'],
            [
                'layanan_prioritas'      => true,
                'nama_pengetahuan'       => 'SOP Pengoperasian Antrean Darurat & Sinkronisasi Ulang Saat Gangguan Internet Puskesmas',
                'sudah_terdokumentasi'   => 'Sudah',
                'ref_aspek_pemdi_id'     => $aspekTek->id,
                'ref_indikator_pemdi_id' => $indTek?->id,
                'apakah_terdokumentasi'  => true,
                'created_by'             => $opDinkes->id,
            ]
        );

        $kL5_1 = MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DINKES-2025-001'],
            [
                'mpn_pengetahuan_id'        => $pL5_1->id,
                'nama_pengetahuan'          => 'Panduan Integrasi Rekam Medis Elektronik SIMPUS ke SATUSEHAT',
                'tanggal_pengumpulan'       => '2025-03-04',
                'unit_pengumpulan'          => 'Subbag SIK & Rekam Medis Dinkes',
                'lokasi_penyimpanan_lain'   => 'SIMPAN',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Internal',
                'ref_metode_pengolahan_id'  => $metodeSintesis->id,
                'deskripsi_pengolahan'      => 'Ringkasan teknis spesifikasi FHIR R4 dan validasi kode ICD-10 di lingkungan Puskesmas.',
                'tanggal_update_terakhir'   => '2025-03-10',
                'penulis'                   => 'Tim Pengelola SIMPUS Dinkes',
                'label_tags'                => 'simpus, rme, satusehat, fhir',
                'kontributor'               => 'Koordinator Rekam Medis Puskesmas',
                'url'                       => 'https://simpan.dinkes.test/kb/MRP-DINKES-2025-001',
            ]
        );

        MpnPengumpulan::updateOrCreate(
            ['id_pengetahuan' => 'MRP-DINKES-2025-002'],
            [
                'mpn_pengetahuan_id'        => $pL5_2->id,
                'nama_pengetahuan'          => 'SOP Penanganan Antrean Luring & Rekonsiliasi Klaim BPJS',
                'tanggal_pengumpulan'       => '2025-04-12',
                'unit_pengumpulan'          => 'Tim Pelayanan Kesehatan Primer',
                'lokasi_penyimpanan_lain'   => 'Database Manajemen Risiko',
                'status_publikasi_simpan'   => 'Dipublikasikan',
                'visibilitas_dokumen'       => 'Internal',
                'ref_metode_pengolahan_id'  => $metodeMateri->id,
                'deskripsi_pengolahan'      => 'Materi pelatihan ringkas untuk petugas loket pendaftaran Puskesmas.',
                'tanggal_update_terakhir'   => '2025-04-15',
                'penulis'                   => 'Tim Helpdesk SIMPUS',
                'label_tags'                => 'antrean, puskesmas, bpjs, sop',
                'kontributor'               => 'Kepala Tata Usaha Puskesmas',
                'url'                       => 'https://simpan.dinkes.test/kb/MRP-DINKES-2025-002',
            ]
        );

        MpnPemanfaatan::updateOrCreate(
            ['mpn_pengumpulan_id' => $kL5_1->id, 'tanggal_pemanfaatan' => '2025-04-25', 'unit_pengguna' => '28 Puskesmas Daerah'],
            ['jenis_pengguna' => 'Internal', 'tujuan_pemanfaatan' => 'Panduan konfigurasi integrasi modul poli ke platform SATUSEHAT.', 'rating' => 5, 'created_by' => $opDinkes->id]
        );
        MpnAlihPengetahuan::updateOrCreate(
            ['mpn_pengumpulan_id' => $kL5_1->id, 'tanggal_kegiatan' => '2025-03-20'],
            [
                'metode_pelatihan'     => true,
                'metode_mentoring'     => true,
                'penerima_pengetahuan' => 'Petugas IT & Rekam Medis 28 Puskesmas',
                'hasil_evaluasi'       => 'Seluruh Puskesmas berhasil melakukan pengiriman payload uji coba pasien ke SATUSEHAT.',
            ]
        );

        $this->command?->info('DemoMpnSeeder: MPN tahun 2025 untuk L1 (4/4), L2 (2/4), L3 (4/4), L5 (4/4) selesai.');
    }
}
