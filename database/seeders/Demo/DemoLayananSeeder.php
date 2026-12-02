<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

class DemoLayananSeeder extends Seeder
{
    public function run(): void
    {
        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opBappeda = User::where('email', DemoDataSeeder::EMAIL_BAPPEDA)->firstOrFail();
        $opDinkes = User::where('email', DemoDataSeeder::EMAIL_DINKES)->firstOrFail();

        $daftarLayanan = [
            [
                'owner' => $opDiskominfo,
                'nama_layanan' => DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA,
                'data' => [
                    'unit_pelaksana'         => 'Bidang E-Government & Pengelolaan Data',
                    'bidang_bagian'          => 'Bidang Aplikasi Informatika',
                    'status_layanan'         => 'berjalan',
                    'deskripsi_layanan'      => 'Sistem informasi yang mengintegrasikan berbagai data sektoral dari seluruh OPD untuk mendukung pengambilan keputusan dan keterbukaan informasi publik.',
                    'target_pengguna'        => 'publik/masyarakat',
                    'kl_terkait'             => 'Kementerian PPN/Bappenas (Sekretariat SDI), BPS, Kementerian Komdigi',
                    'supplier_data'          => '38 Perangkat Daerah Produsen Data Sektoral',
                    'nama_data_input'        => 'Dataset statistik sektoral tervalidasi walidata dan metadata baku standar SDI',
                    'nama_data_output'       => 'Katalog dataset terbuka, API JSON terbuka, dan dasbor analitik eksekutif daerah',
                    'sifat_data'             => 'terbuka',
                    'jenis_data'             => 'Data Terstruktur, Geospasial, dan Dokumen Statistik',
                    'validitas_data'         => 'Real-time / Sinkronisasi Harian',
                    'interoperabilitas'      => true,
                    'tujuan_integrasi'       => 'Otomatisasi pertukaran data sektoral antar aplikasi OPD dan Portal Satu Data Indonesia',
                    'metode_integrasi'       => 'REST API (JSON) via SPLP & API Gateway Daerah',
                    'link_dokumen_integrasi' => 'https://satudata.diskominfo.test/docs/api-integrasi',
                    'nama_aplikasi'          => 'Portal Satu Data Daerah v2',
                    'tipe_aplikasi'          => 'Web Application & Open Data API',
                    'link_aplikasi'          => 'https://satudata.diskominfo.test',
                    'keluaran_aplikasi'      => 'Dataset publik (CSV/JSON/XLSX), visualisasi indikator daerah, API endpoint',
                    'letak_server'           => 'Pusat Data Daerah & Pusat Data Nasional (PDN)',
                    'link_dpa'               => 'https://drive.diskominfo.test/dpa/satudata-2025',
                    'tahun_pembuatan'        => 2023,
                    'link_sla'               => 'https://drive.diskominfo.test/sla/satudata-2025',
                    'link_sop'               => 'https://drive.diskominfo.test/sop/satudata-2025',
                    'helpdesk'               => 'walidata@diskominfo.test / 0812-1500-201',
                    'is_prioritas'           => true,
                ],
            ],
            [
                'owner' => $opDiskominfo,
                'nama_layanan' => DemoDataSeeder::LAYANAN_DISKOMINFO_EOFFICE,
                'data' => [
                    'unit_pelaksana'         => 'Bidang Tata Kelola Pemerintahan Digital',
                    'bidang_bagian'          => 'Bidang Aplikasi Informatika & Persandian',
                    'status_layanan'         => 'berjalan',
                    'deskripsi_layanan'      => 'Layanan persuratan dinas elektronik internal antar perangkat daerah yang terintegrasi dengan Tanda Tangan Elektronik (TTE) tersertifikasi.',
                    'target_pengguna'        => 'internal pemerintahan',
                    'kl_terkait'             => 'BSrE BSSN, ANRI, Kementerian Komdigi',
                    'supplier_data'          => 'Bagian Umum, Sekretariat Daerah, dan ASN Pemda',
                    'nama_data_input'        => 'Naskah dinas elektronik, disposisi pimpinan, dan sertifikat elektronik ASN',
                    'nama_data_output'       => 'Surat dinas resmi bertanda tangan elektronik (PDF/A) dengan QR verifikasi',
                    'sifat_data'             => 'terbatas',
                    'jenis_data'             => 'Dokumen Elektronik & Metadata Naskah Dinas',
                    'validitas_data'         => 'Real-time',
                    'interoperabilitas'      => true,
                    'tujuan_integrasi'       => 'Penandatanganan elektronik tersertifikasi melalui API BSrE dan arsip SRIKANDI',
                    'metode_integrasi'       => 'REST API HTTPS Mutual TLS (BSrE BSSN)',
                    'link_dokumen_integrasi' => 'https://eoffice.diskominfo.test/docs/tte-integration',
                    'nama_aplikasi'          => 'e-Office & TTE Pemda',
                    'tipe_aplikasi'          => 'Web & Mobile App',
                    'link_aplikasi'          => 'https://eoffice.diskominfo.test',
                    'keluaran_aplikasi'      => 'Surat keluar bertanda tangan elektronik, log disposisi, dan arsip digital',
                    'letak_server'           => 'Pusat Data Daerah & DRC Regional',
                    'link_dpa'               => 'https://drive.diskominfo.test/dpa/eoffice-2025',
                    'tahun_pembuatan'        => 2022,
                    'link_sla'               => 'https://drive.diskominfo.test/sla/eoffice-2025',
                    'link_sop'               => 'https://drive.diskominfo.test/sop/eoffice-2025',
                    'helpdesk'               => 'eoffice-support@diskominfo.test / 0812-1500-202',
                    'is_prioritas'           => true,
                ],
            ],
            [
                'owner' => $opBappeda,
                'nama_layanan' => DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING,
                'data' => [
                    'unit_pelaksana'         => 'Bidang Perencanaan, Pengendalian dan Evaluasi Pembangunan',
                    'bidang_bagian'          => 'Subbidang Data & Informasi Perencanaan',
                    'status_layanan'         => 'berjalan',
                    'deskripsi_layanan'      => 'Platform penghimpunan aspirasi Musrenbang dari tingkat kelurahan/kecamatan hingga verifikasi RKPD antar OPD secara digital.',
                    'target_pengguna'        => 'publik/masyarakat',
                    'kl_terkait'             => 'Kementerian Dalam Negeri (SIPD-RI), Bappenas',
                    'supplier_data'          => 'Kecamatan, Desa/Kelurahan, Masyarakat, dan Seluruh OPD',
                    'nama_data_input'        => 'Usulan prioritas masyarakat, kamus usulan program, dan pagu indikatif OPD',
                    'nama_data_output'       => 'Berita acara Musrenbang, daftar usulan terverifikasi, dan rancangan awal RKPD',
                    'sifat_data'             => 'terbatas',
                    'jenis_data'             => 'Data Perencanaan Pembangunan & Anggaran Indikatif',
                    'validitas_data'         => 'Periodik Tahunan / Harian saat Musrenbang',
                    'interoperabilitas'      => true,
                    'tujuan_integrasi'       => 'Sinkronisasi kamus usulan daerah dengan SIPD-RI dan Portal Satu Data Daerah',
                    'metode_integrasi'       => 'REST API & Sinkronisasi Batch Terjadwal',
                    'link_dokumen_integrasi' => 'https://eplanning.bappeda.test/docs/sipd-sync',
                    'nama_aplikasi'          => 'Si-Musrenbang & e-Planning Daerah',
                    'tipe_aplikasi'          => 'Web Application',
                    'link_aplikasi'          => 'https://eplanning.bappeda.test',
                    'keluaran_aplikasi'      => 'Matriks usulan terverifikasi, berita acara digital, dan laporan capaian RKPD',
                    'letak_server'           => 'Pusat Data Daerah',
                    'link_dpa'               => 'https://drive.bappeda.test/dpa/eplanning-2025',
                    'tahun_pembuatan'        => 2023,
                    'link_sla'               => 'https://drive.bappeda.test/sla/eplanning-2025',
                    'link_sop'               => 'https://drive.bappeda.test/sop/eplanning-2025',
                    'helpdesk'               => 'helpdesk-renbang@bappeda.test / 0813-1500-301',
                    'is_prioritas'           => true,
                ],
            ],
            [
                'owner' => $opBappeda,
                'nama_layanan' => DemoDataSeeder::LAYANAN_BAPPEDA_STATISTIK,
                'data' => [
                    'unit_pelaksana'         => 'Bidang Riset dan Inovasi Daerah',
                    'bidang_bagian'          => 'Subbidang Pengolahan Data Pembangunan',
                    'status_layanan'         => 'direncanakan',
                    'deskripsi_layanan'      => 'Portal analisis proyeksi indikator makro ekonomi dan capaian kinerja pembangunan daerah berbasis data historis (dalam tahap perencanaan).',
                    'target_pengguna'        => 'internal pemerintahan',
                    'kl_terkait'             => 'BPS Daerah, Kementerian Dalam Negeri',
                    'supplier_data'          => 'Portal Satu Data Daerah dan BPS',
                    'nama_data_input'        => 'Indikator makro IPM, kemiskinan, pertumbuhan ekonomi, dan realisasi program',
                    'nama_data_output'       => 'Kajian proyeksi pembangunan daerah dan executive summary pimpinan',
                    'sifat_data'             => 'terbuka',
                    'jenis_data'             => 'Data Agregat Statistik Pembangunan',
                    'validitas_data'         => 'Triwulanan / Tahunan',
                    'interoperabilitas'      => false,
                    'tujuan_integrasi'       => null,
                    'metode_integrasi'       => null,
                    'link_dokumen_integrasi' => null,
                    'nama_aplikasi'          => 'Portal Analitik Bappeda (Rencana)',
                    'tipe_aplikasi'          => 'Web BI Dashboard',
                    'link_aplikasi'          => 'https://analitik.bappeda.test',
                    'keluaran_aplikasi'      => 'Dasbor proyeksi indikator pembangunan daerah',
                    'letak_server'           => 'Pusat Data Daerah',
                    'link_dpa'               => 'https://drive.bappeda.test/dpa/analitik-2025',
                    'tahun_pembuatan'        => 2025,
                    'link_sla'               => null,
                    'link_sop'               => null,
                    'helpdesk'               => 'analitik@bappeda.test',
                    'is_prioritas'           => false,
                ],
            ],
            [
                'owner' => $opDinkes,
                'nama_layanan' => DemoDataSeeder::LAYANAN_DINKES_SIMPUS,
                'data' => [
                    'unit_pelaksana'         => 'Bidang Pelayanan Kesehatan',
                    'bidang_bagian'          => 'Subbagian Sistem Informasi Kesehatan & Rekam Medis',
                    'status_layanan'         => 'berjalan',
                    'deskripsi_layanan'      => 'Sistem informasi terpadu pelayanan kesehatan tingkat pertama di seluruh Puskesmas meliputi antrean online, rekam medis elektronik, dan pelaporan penyakit.',
                    'target_pengguna'        => 'publik/masyarakat',
                    'kl_terkait'             => 'Kementerian Kesehatan (SATUSEHAT), BPJS Kesehatan, Disdukcapil',
                    'supplier_data'          => '28 Puskesmas Daerah, BPJS Kesehatan, dan Pasien',
                    'nama_data_input'        => 'NIK pasien, data antrean poli, resume medis elektronik, dan stok obat',
                    'nama_data_output'       => 'Nomor antrean digital, rekam medis elektronik (RME), dan laporan surveilans',
                    'sifat_data'             => 'tertutup',
                    'jenis_data'             => 'Data Pribadi Spesifik / Rekam Medis Kesehatan',
                    'validitas_data'         => 'Real-time',
                    'interoperabilitas'      => true,
                    'tujuan_integrasi'       => 'Pertukaran rekam medis elektronik dengan platform SATUSEHAT Kemenkes dan bridging P-Care BPJS',
                    'metode_integrasi'       => 'FHIR REST API (SATUSEHAT) & Bridging API BPJS Kesehatan',
                    'link_dokumen_integrasi' => 'https://simpus.dinkes.test/docs/satusehat-fhir',
                    'nama_aplikasi'          => 'SIMPUS & Antrean Sehat Daerah',
                    'tipe_aplikasi'          => 'Web & Mobile Patient Portal',
                    'link_aplikasi'          => 'https://simpus.dinkes.test',
                    'keluaran_aplikasi'      => 'Tiket antrean digital, RME terenkripsi, laporan profil kesehatan Puskesmas',
                    'letak_server'           => 'Pusat Data Daerah (Cluster Terenkripsi)',
                    'link_dpa'               => 'https://drive.dinkes.test/dpa/simpus-2025',
                    'tahun_pembuatan'        => 2022,
                    'link_sla'               => 'https://drive.dinkes.test/sla/simpus-2025',
                    'link_sop'               => 'https://drive.dinkes.test/sop/simpus-2025',
                    'helpdesk'               => 'helpdesk-simpus@dinkes.test / 0852-1500-401',
                    'is_prioritas'           => true,
                ],
            ],
            [
                'owner' => $opDinkes,
                'nama_layanan' => DemoDataSeeder::LAYANAN_DINKES_PENGADUAN,
                'data' => [
                    'unit_pelaksana'         => 'Bidang Sumber Daya Kesehatan & Mutu Layanan',
                    'bidang_bagian'          => 'Tim Pengelolaan Pengaduan & PPID Pelaksana',
                    'status_layanan'         => 'berjalan',
                    'deskripsi_layanan'      => 'Kanal informasi jadwal layanan, ketersediaan tempat tidur fasilitas kesehatan, serta pelaporan keluhan mutu layanan kesehatan masyarakat.',
                    'target_pengguna'        => 'publik/masyarakat',
                    'kl_terkait'             => 'Kementerian Kesehatan, Ombudsman, SP4N-LAPOR!',
                    'supplier_data'          => 'Puskesmas, RSUD Daerah, dan Masyarakat',
                    'nama_data_input'        => 'Laporan pengaduan masyarakat, jadwal dokter, dan kapasitas rawat inap',
                    'nama_data_output'       => 'Status tindak lanjut pengaduan dan informasi ketersediaan layanan kesehatan',
                    'sifat_data'             => 'terbuka',
                    'jenis_data'             => 'Informasi Publik & Tiket Pengaduan',
                    'validitas_data'         => 'Harian',
                    'interoperabilitas'      => false,
                    'tujuan_integrasi'       => null,
                    'metode_integrasi'       => null,
                    'link_dokumen_integrasi' => null,
                    'nama_aplikasi'          => 'Portal Info & Aduan Kesehatan',
                    'tipe_aplikasi'          => 'Web Portal',
                    'link_aplikasi'          => 'https://aduan-kesehatan.dinkes.test',
                    'keluaran_aplikasi'      => 'Tiket tindak lanjut pengaduan dan direktori fasilitas kesehatan',
                    'letak_server'           => 'Pusat Data Daerah',
                    'link_dpa'               => 'https://drive.dinkes.test/dpa/aduan-2025',
                    'tahun_pembuatan'        => 2024,
                    'link_sla'               => 'https://drive.dinkes.test/sla/aduan-2025',
                    'link_sop'               => 'https://drive.dinkes.test/sop/aduan-2025',
                    'helpdesk'               => 'aduan@dinkes.test / 0852-1500-402',
                    'is_prioritas'           => false,
                ],
            ],
        ];

        foreach ($daftarLayanan as $item) {
            $owner = $item['owner'];
            $payload = Layanan::factory()
                ->lengkap()
                ->make(array_merge($item['data'], [
                    'nama_layanan' => $item['nama_layanan'],
                    'created_by'   => $owner->id,
                ]))
                ->toArray();

            Layanan::updateOrCreate(
                [
                    'nama_layanan' => $item['nama_layanan'],
                    'created_by'   => $owner->id,
                ],
                $payload
            );
        }

        $this->command?->info('DemoLayananSeeder: 6 layanan lintas 3 OPD berhasil disiapkan.');
    }
}
