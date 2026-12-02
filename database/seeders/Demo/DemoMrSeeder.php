<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\MrIndikatorKinerja;
use App\Models\MrKolomTambahan;
use App\Models\MrKonteks;
use App\Models\MrLayananDigital;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\MrRisikoPerlakuan;
use App\Models\MrRisikoResidual;
use App\Models\MrSasaranUpr;
use App\Models\MrStrukturPelaksana;
use App\Models\RefSasaranNasional;
use App\Models\User;
use App\Services\RiskMatrixCalculator;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

class DemoMrSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = DemoDataSeeder::TAHUN_DEMO;
        $calculator = app(RiskMatrixCalculator::class);

        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opBappeda = User::where('email', DemoDataSeeder::EMAIL_BAPPEDA)->firstOrFail();
        $opDinkes = User::where('email', DemoDataSeeder::EMAIL_DINKES)->firstOrFail();

        $l1 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA)->firstOrFail();
        $l2 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_EOFFICE)->firstOrFail();
        $l3 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING)->firstOrFail();
        $l5 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DINKES_SIMPUS)->firstOrFail();

        $sasaranNas = RefSasaranNasional::orderBy('id')->get();
        $nasSdi = $sasaranNas->get(0);
        $nasPublik = $sasaranNas->get(1) ?? $nasSdi;
        $nasBirokrasi = $sasaranNas->get(2) ?? $nasSdi;
        $nasRenbang = $sasaranNas->get(3) ?? $nasSdi;
        $nasKesehatan = $sasaranNas->get(4) ?? $nasSdi;

        // ── L1: Portal Satu Data Daerah (7/7 Lengkap, 5 risiko lintas kuadran 5x5) ──
        $this->seedMrLengkap($calculator, $tahun, $l1, $opDiskominfo, [
            'nama_instansi' => 'Pemerintah Provinsi',
            'nama_upr'      => 'Dinas Komunikasi dan Informatika',
            'tugas_upr'     => 'Melaksanakan urusan pemerintahan bidang komunikasi, informatika, statistik sektoral, dan persandian.',
            'fungsi_upr'    => 'Perumusan kebijakan tata kelola data dan layanan SPBE, pelaksanaan integrasi, evaluasi, serta pelaporan.',
            'selera_risiko' => 16,
            'struktur' => [
                'pemilik_risiko'     => 'Kepala Dinas Komunikasi dan Informatika',
                'koordinator_risiko' => 'Kepala Bidang E-Government & Pengelolaan Data',
                'pengelola_risiko'   => 'Tim Walidata Daerah, Tim Infrastruktur TIK, dan CSIRT Diskominfo',
            ],
            'sasaran' => [
                [
                    'urutan'   => 1,
                    'nasional' => $nasSdi,
                    'teks'     => 'Meningkatnya ketersediaan dan kualitas data sektoral daerah yang terintegrasi dan mudah diakses oleh publik',
                    'indikator' => [
                        ['urutan' => 1, 'indikator_kinerja' => 'Persentase ketersediaan (uptime) Portal Satu Data Daerah', 'target_kinerja' => '99,5%'],
                        ['urutan' => 2, 'indikator_kinerja' => 'Persentase OPD produsen data yang terintegrasi via API', 'target_kinerja' => '90%'],
                    ],
                ],
                [
                    'urutan'   => 2,
                    'nasional' => $nasPublik,
                    'teks'     => 'Terjaminnya keamanan, akurasi, dan keandalan pertukaran data lintas perangkat daerah melalui API Gateway',
                    'indikator' => [
                        ['urutan' => 1, 'indikator_kinerja' => 'Rata-rata waktu pemenuhan validasi & publikasi dataset', 'target_kinerja' => '<= 2 hari kerja'],
                        ['urutan' => 2, 'indikator_kinerja' => 'Jumlah insiden kebocoran/kegagalan otentikasi API', 'target_kinerja' => '0 insiden kritis'],
                    ],
                ],
            ],
            'risiko' => [
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-SD-001',
                    'kategori'       => 'Risiko Operasional',
                    'peristiwa'      => 'Terjadinya downtime server atau aplikasi Portal Satu Data yang mengakibatkan data tidak dapat diakses',
                    'penyebab'       => 'Pemeliharaan server yang tidak terjadwal dengan baik, kegagalan perangkat keras, atau serangan siber (DDoS)',
                    'dampak'         => 'Masyarakat dan pengambil keputusan tidak mendapatkan data secara real-time, menurunkan reputasi SPBE daerah',
                    'area_dampak'    => 'Gangguan Terhadap Layanan Organisasi',
                    'kemungkinan'    => 4,
                    'dampak_lvl'     => 5, // 20 = Sangat Tinggi (melampaui selera 16)
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Penerapan replikasi server DRC aktif-siaga, WAF anti-DDoS, dan penyusunan dokumen BCP/DRP teruji.',
                        'waktu_rencana_perlakuan'    => 'Semester I 2025',
                        'penanggung_jawab'           => 'Kabid E-Government & Infrastruktur TIK',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 3, 'keterangan' => 'Setelah aktivasi failover DRC dan proteksi WAF, risiko turun ke tingkat Sedang (6).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'SPLP Daerah, API Gateway, Database Sektoral',
                        'layanan_prioritas'          => 'Prioritas',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Strategis',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => '38 OPD Produsen Data & Bappenas (SDI)',
                        'membutuhkan_perubahan'      => true,
                    ],
                    'layanan_digital' => ['perlu_mkb' => true, 'pic' => 'Kabid E-Government & Infrastruktur TIK', 'target_waktu_penyusunan' => 'Semester I 2025'],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => 'Deployment WAF dan replikasi database ke DRC telah aktif; uji coba failover Juni 2025 berhasil dalam 85 menit.', 'catatan' => 'Berita acara uji failover & dashboard uptime 99,7%.', 'link' => 'https://drive.diskominfo.test/mr/2025/s1/rsk-sd-001'],
                        'semester_2' => ['hasil' => 'Monitoring kapasitas otomatis dan pemeliharaan terjadwal berjalan rutin tanpa gangguan layanan signifikan.', 'catatan' => 'Rekap laporan SLA Semester II 2025.', 'link' => 'https://drive.diskominfo.test/mr/2025/s2/rsk-sd-001'],
                    ],
                ],
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-SD-002',
                    'kategori'       => 'Risiko Kepatuhan',
                    'peristiwa'      => 'OPD tidak memperbarui data sektoral sesuai dengan jadwal yang telah ditetapkan',
                    'penyebab'       => 'Kurangnya kesadaran dan SOP yang mengikat terkait kewajiban update data dari produsen data',
                    'dampak'         => 'Data yang disajikan tidak akurat/usang, menyesatkan pengambilan keputusan',
                    'area_dampak'    => 'Penurunan Kinerja',
                    'kemungkinan'    => 4,
                    'dampak_lvl'     => 3, // 12 = Tinggi
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Integrasi API otomatis dari sistem sumber OPD dan pengiriman pengingat jadwal rilis data ke walidata.',
                        'waktu_rencana_perlakuan'    => 'Triwulan II–III 2025',
                        'penanggung_jawab'           => 'Ketua Tim Pengelolaan Data & Walidata',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 2, 'keterangan' => 'Sinkronisasi API otomatis menekan keterlambatan pembaruan dataset ke tingkat Rendah (4).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'Sistem Informasi Sektoral OPD',
                        'layanan_prioritas'          => 'Tematik',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'Seluruh OPD Kabupaten/Provinsi',
                        'membutuhkan_perubahan'      => true,
                    ],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => '30 dari 38 OPD telah mengikuti bimtek integrasi API dan jadwal pemutakhiran data.', 'catatan' => 'Daftar hadir bimtek & notulensi Forum Walidata.', 'link' => 'https://drive.diskominfo.test/mr/2025/s1/rsk-sd-002'],
                        'semester_2' => ['hasil' => '95% dataset prioritas terbarui otomatis tepat waktu pada akhir tahun 2025.', 'catatan' => 'Log sinkronisasi API Satu Data 2025.', 'link' => 'https://drive.diskominfo.test/mr/2025/s2/rsk-sd-002'],
                    ],
                ],
                [
                    'sasaran_urutan' => 2,
                    'kode_risiko'    => 'RSK-SD-003',
                    'kategori'       => 'Risiko Keamanan Informasi',
                    'peristiwa'      => 'Kebocoran API key atau akses tidak sah terhadap endpoint dataset berstatus terbatas',
                    'penyebab'       => 'Kredensial API tidak dirotasi berkala dan validasi token belum menerapkan pembatasan IP/scope',
                    'dampak'         => 'Akses tidak sah ke data sektoral terbatas serta potensi pencurian atau manipulasi data',
                    'area_dampak'    => 'Penurunan Reputasi',
                    'kemungkinan'    => 3,
                    'dampak_lvl'     => 5, // 15 = Tinggi
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Implementasi OAuth2 scoped token, rotasi API key 90 hari, dan audit log akses API.',
                        'waktu_rencana_perlakuan'    => 'Semester I 2025',
                        'penanggung_jawab'           => 'Ketua Tim Keamanan Informasi & CSIRT',
                    ],
                    'residual' => ['kemungkinan' => 1, 'dampak' => 4, 'keterangan' => 'Dengan OAuth2 dan rotasi token otomatis, kemungkinan kebocoran ditekan ke level 1 (skor 4).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'API Gateway & Identity Provider Daerah',
                        'layanan_prioritas'          => 'Prioritas',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Strategis',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'BSrE BSSN, OPD Pengguna API',
                        'membutuhkan_perubahan'      => false,
                    ],
                    'layanan_digital' => ['perlu_mkb' => true, 'pic' => 'Ketua Tim Keamanan Informasi & CSIRT', 'target_waktu_penyusunan' => 'Semester I 2025'],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => 'Rotasi API key berkala dan rate-limiting API Gateway sudah diaktifkan.', 'catatan' => 'Hasil vulnerability assessment & konfigurasi gateway.', 'link' => 'https://drive.diskominfo.test/mr/2025/s1/rsk-sd-003'],
                        'semester_2' => ['hasil' => 'Audit log akses API triwulan IV menunjukkan nol pelanggaran akses.', 'catatan' => 'Laporan audit keamanan informasi Semester II 2025.', 'link' => 'https://drive.diskominfo.test/mr/2025/s2/rsk-sd-003'],
                    ],
                ],
                [
                    'sasaran_urutan' => 2,
                    'kode_risiko'    => 'RSK-SD-004',
                    'kategori'       => 'Risiko Operasional',
                    'peristiwa'      => 'Ketidakcocokan format metadata antar sistem OPD saat pengiriman berkas CSV/JSON massal',
                    'penyebab'       => 'Standar struktur metadata belum dipatuhi seragam oleh seluruh admin teknis OPD',
                    'dampak'         => 'Proses impor data gagal sebagian dan membutuhkan perbaikan manual oleh tim walidata',
                    'area_dampak'    => 'Penurunan Kinerja',
                    'kemungkinan'    => 3,
                    'dampak_lvl'     => 3, // 9 = Sedang
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Membagi risiko',
                        'deskripsi_detail_perlakuan' => 'Penyediaan validator schema otomatis sebelum unggah serta pendampingan template metadata ke walidata OPD.',
                        'waktu_rencana_perlakuan'    => 'Triwulan II 2025',
                        'penanggung_jawab'           => 'Tim Integrasi Aplikasi Diskominfo',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 2, 'keterangan' => 'Validasi skema otomatis menurunkan kegagalan impor menjadi jarang terjadi (skor 4).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'Validator Metadata Portal Satu Data',
                        'layanan_prioritas'          => 'Instansional',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => false,
                        'ippd_terkait'               => null,
                        'membutuhkan_perubahan'      => false,
                    ],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => 'JSON Schema validator telah diterapkan pada modul unggah dan API v2.', 'catatan' => 'Catatan rilis Portal Satu Data v2.', 'link' => 'https://drive.diskominfo.test/mr/2025/s1/rsk-sd-004'],
                    ],
                ],
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-SD-005',
                    'kategori'       => 'Risiko Anggaran & Tata Kelola',
                    'peristiwa'      => 'Keterlambatan penyesuaian anggaran pemeliharaan lisensi cloud backup pada awal tahun anggaran',
                    'penyebab'       => 'Proses administrasi pengadaan perpanjangan lisensi dilakukan mendekati batas kontrak',
                    'dampak'         => 'Potensi jeda administratif perpanjangan dukungan teknis vendor',
                    'area_dampak'    => 'Keuangan',
                    'kemungkinan'    => 2,
                    'dampak_lvl'     => 2, // 4 = Rendah
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Menerima risiko',
                        'deskripsi_detail_perlakuan' => 'Menjadwalkan pengajuan pengadaan 60 hari sebelum kontrak berakhir dengan kontrol kalender pengingat.',
                        'waktu_rencana_perlakuan'    => 'Triwulan I 2025',
                        'penanggung_jawab'           => 'Subbag Perencanaan & Keuangan Diskominfo',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 2, 'keterangan' => 'Risiko tetap berada pada zona Rendah dan dapat diterima sesuai selera risiko.'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'Layanan Cloud Backup & DRC',
                        'layanan_prioritas'          => 'Instansional',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => false,
                        'ippd_terkait'               => null,
                        'membutuhkan_perubahan'      => false,
                    ],
                ],
            ],
        ]);

        // ── L2: e-Office & TTE (7/7 Lengkap) ─────────────────────────────────────
        $this->seedMrLengkap($calculator, $tahun, $l2, $opDiskominfo, [
            'nama_instansi' => 'Pemerintah Provinsi',
            'nama_upr'      => 'Dinas Komunikasi dan Informatika',
            'tugas_upr'     => 'Menyelenggarakan layanan tata naskah dinas elektronik dan layanan sertifikasi elektronik pemerintah daerah.',
            'fungsi_upr'    => 'Pengelolaan infrastruktur e-Office, integrasi BSrE BSSN, dan dukungan pengguna ASN.',
            'selera_risiko' => 16,
            'struktur' => [
                'pemilik_risiko'     => 'Kepala Dinas Komunikasi dan Informatika',
                'koordinator_risiko' => 'Kepala Bidang Persandian dan Keamanan Informasi',
                'pengelola_risiko'   => 'Tim Helpdesk e-Office & Pengelola Otoritas Pendaftaran TTE',
            ],
            'sasaran' => [
                [
                    'urutan'   => 1,
                    'nasional' => $nasBirokrasi,
                    'teks'     => 'Terwujudnya persuratan elektronik dan penandatanganan digital yang cepat, sah secara hukum, dan bebas gangguan',
                    'indikator' => [
                        ['urutan' => 1, 'indikator_kinerja' => 'Tingkat keberhasilan transaksi TTE BSrE per bulan', 'target_kinerja' => '>= 99%'],
                        ['urutan' => 2, 'indikator_kinerja' => 'Waktu respon penanganan kendala akun TTE ASN', 'target_kinerja' => '<= 1 jam'],
                    ],
                ],
            ],
            'risiko' => [
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-EO-001',
                    'kategori'       => 'Risiko Teknis & Ketergantungan Eksternal',
                    'peristiwa'      => 'Kegagalan penandatanganan surat dinas elektronik akibat sertifikat TTE kadaluarsa atau gangguan API BSrE',
                    'penyebab'       => 'Pejabat penanda tangan tidak memperbarui sertifikat sebelum masa berlaku habis atau timeout koneksi ke endpoint BSrE',
                    'dampak'         => 'Penundaan penerbitan surat keputusan dan naskah dinas mendesak pimpinan daerah',
                    'area_dampak'    => 'Gangguan Terhadap Layanan Organisasi',
                    'kemungkinan'    => 3,
                    'dampak_lvl'     => 4, // 12 = Tinggi
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Notifikasi pengingat masa berlaku sertifikat H-30 dan penerapan antrean ulang (retry queue) untuk API BSrE.',
                        'waktu_rencana_perlakuan'    => 'Semester I 2025',
                        'penanggung_jawab'           => 'Tim Persandian & e-Office Diskominfo',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 2, 'keterangan' => 'Pengingat otomatis dan retry queue menekan keterlambatan tanda tangan ke skor 4.'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'Layanan TTE BSrE BSSN',
                        'layanan_prioritas'          => 'Prioritas',
                        'pemilik_layanan'            => 'Instansi lain',
                        'strategis_atau_operasional' => 'Strategis',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'BSrE BSSN & Seluruh OPD',
                        'membutuhkan_perubahan'      => true,
                    ],
                    'layanan_digital' => ['perlu_mkb' => false, 'pic' => 'Kabid Persandian & Keamanan Informasi', 'target_waktu_penyusunan' => 'Semester II 2025'],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => 'Patch TLS & circuit-breaker API BSrE telah diterapkan; pembaruan sertifikat 120 pejabat selesai.', 'catatan' => 'Log monitoring transaksi TTE Triwulan I-II 2025.', 'link' => 'https://drive.diskominfo.test/mr/2025/s1/rsk-eo-001'],
                    ],
                ],
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-EO-002',
                    'kategori'       => 'Risiko Keamanan Informasi',
                    'peristiwa'      => 'Penyalahgunaan akun e-Office akibat kata sandi lemah atau akses dari perangkat tidak tepercaya',
                    'penyebab'       => 'Belum diterapkan autentikasi multifaktor (MFA) untuk akses jarak jauh di luar jaringan pemda',
                    'dampak'         => 'Kebocoran dokumen surat dinas bersifat terbatas',
                    'area_dampak'    => 'Penurunan Reputasi',
                    'kemungkinan'    => 2,
                    'dampak_lvl'     => 4, // 8 = Sedang
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Aktivasi OTP/MFA untuk pejabat struktural dan pembatasan sesi login bersamaan.',
                        'waktu_rencana_perlakuan'    => 'Triwulan II 2025',
                        'penanggung_jawab'           => 'Tim Keamanan Informasi',
                    ],
                    'residual' => ['kemungkinan' => 1, 'dampak' => 3, 'keterangan' => 'Penerapan MFA menurunkan potensi akses tidak sah menjadi skor 3.'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'SSO ASN Pemerintah Daerah',
                        'layanan_prioritas'          => 'Tematik',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'BKD & Seluruh OPD',
                        'membutuhkan_perubahan'      => false,
                    ],
                ],
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-EO-003',
                    'kategori'       => 'Risiko Operasional',
                    'peristiwa'      => 'Keterlambatan alur disposisi surat karena mutasi jabatan pegawai belum diperbarui pada struktur aplikasi',
                    'penyebab'       => 'Sinkronisasi data kepegawaian dari sistem BKD masih dilakukan manual pasca pelantikan',
                    'dampak'         => 'Surat masuk tertahan di akun pejabat lama',
                    'area_dampak'    => 'Penurunan Kinerja',
                    'kemungkinan'    => 3,
                    'dampak_lvl'     => 2, // 6 = Sedang
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Sinkronisasi API jabatan harian dengan database SIMPEG BKD.',
                        'waktu_rencana_perlakuan'    => 'Triwulan III 2025',
                        'penanggung_jawab'           => 'Admin e-Office & BKD',
                    ],
                    'residual' => ['kemungkinan' => 1, 'dampak' => 2, 'keterangan' => 'Sinkronisasi jabatan otomatis mencegah surat tertahan (skor 2).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'SIMPEG BKD',
                        'layanan_prioritas'          => 'Instansional',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'BKD',
                        'membutuhkan_perubahan'      => false,
                    ],
                ],
            ],
        ]);

        // ── L3: e-Planning & Musrenbang (Bappeda — 7/7 Lengkap) ───────────────────
        $this->seedMrLengkap($calculator, $tahun, $l3, $opBappeda, [
            'nama_instansi' => 'Badan Perencanaan Pembangunan Daerah',
            'nama_upr'      => 'Bidang Perencanaan, Pengendalian dan Evaluasi Pembangunan',
            'tugas_upr'     => 'Melaksanakan koordinasi penyusunan dokumen perencanaan pembangunan daerah dan evaluasi capaian kinerja.',
            'fungsi_upr'    => 'Pengelolaan Musrenbang digital, verifikasi usulan RKPD, dan sinkronisasi data dengan SIPD-RI.',
            'selera_risiko' => 15,
            'struktur' => [
                'pemilik_risiko'     => 'Kepala Bappeda',
                'koordinator_risiko' => 'Sekretaris Bappeda / Kabid PPEP',
                'pengelola_risiko'   => 'Tim Pengelola Sistem Perencanaan & Tim Fungsional Perencana',
            ],
            'sasaran' => [
                [
                    'urutan'   => 1,
                    'nasional' => $nasRenbang,
                    'teks'     => 'Terselenggaranya Musrenbang digital yang partisipatif, tepat waktu, dan selaras dengan sinkronisasi SIPD-RI',
                    'indikator' => [
                        ['urutan' => 1, 'indikator_kinerja' => 'Ketepatan waktu finalisasi usulan RKPD sesuai jadwal Permendagri', 'target_kinerja' => '100% tepat waktu'],
                        ['urutan' => 2, 'indikator_kinerja' => 'Tingkat keberhasilan sinkronisasi usulan ke SIPD-RI tanpa error', 'target_kinerja' => '>= 98%'],
                    ],
                ],
                [
                    'urutan'   => 2,
                    'nasional' => $nasSdi,
                    'teks'     => 'Terjaganya integritas dan validitas kamus usulan program prioritas lintas perangkat daerah',
                    'indikator' => [
                        ['urutan' => 1, 'indikator_kinerja' => 'Persentase usulan Musrenbang dengan kelengkapan dokumen teknis valid', 'target_kinerja' => '95%'],
                    ],
                ],
            ],
            'risiko' => [
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-EP-001',
                    'kategori'       => 'Risiko Operasional',
                    'peristiwa'      => 'Lonjakan akses serentak pada hari penutupan batas input Musrenbang menyebabkan aplikasi melambat atau timeout',
                    'penyebab'       => 'Seluruh kecamatan dan OPD mengunggah berkas proposal secara bersamaan menjelang batas akhir jam 23.59',
                    'dampak'         => 'Usulan pembangunan tidak tersimpan tepat waktu sehingga berpotensi terlewat dari rekapitulasi RKPD',
                    'area_dampak'    => 'Gangguan Terhadap Layanan Organisasi',
                    'kemungkinan'    => 4,
                    'dampak_lvl'     => 5, // 20 = Sangat Tinggi
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Penjadwalan jendela unggah bertahap per wilayah, penyediaan prosedur kontinjensi BCP, dan peningkatan worker server saat minggu puncak.',
                        'waktu_rencana_perlakuan'    => 'Semester I 2025',
                        'penanggung_jawab'           => 'Kabid PPEP & Subbidang Data Informasi Perencanaan',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 3, 'keterangan' => 'Load shedding dan prosedur penerimaan darurat BCP menurunkan risiko menjadi Sedang (6).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'SIPD-RI Kemendagri & Portal Satu Data',
                        'layanan_prioritas'          => 'Prioritas',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Strategis',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'Seluruh Kecamatan, OPD & Kemendagri',
                        'membutuhkan_perubahan'      => true,
                    ],
                    'layanan_digital' => ['perlu_mkb' => true, 'pic' => 'Kabid PPEP Bappeda', 'target_waktu_penyusunan' => 'Semester I 2025'],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => 'Simulasi BCP pembukaan kanal unggah cadangan saat Musrenbang RKPD berjalan efektif.', 'catatan' => 'Laporan pelaksanaan Musrenbang 2025 & log performa server.', 'link' => 'https://drive.bappeda.test/mr/2025/s1/rsk-ep-001'],
                        'semester_2' => ['hasil' => 'Evaluasi perubahan alur verifikasi berlapis disahkan untuk siklus perencanaan berikutnya.', 'catatan' => 'Dokumen evaluasi pasca-Musrenbang Perubahan 2025.', 'link' => 'https://drive.bappeda.test/mr/2025/s2/rsk-ep-001'],
                    ],
                ],
                [
                    'sasaran_urutan' => 1,
                    'kode_risiko'    => 'RSK-EP-002',
                    'kategori'       => 'Risiko Interoperabilitas',
                    'peristiwa'      => 'Kegagalan sinkronisasi kode sub-kegiatan saat transfer data dari e-Planning Daerah ke SIPD-RI',
                    'penyebab'       => 'Pembaruan nomenklatur kode rekening pada SIPD-RI belum langsung dipetakan pada kamus usulan lokal',
                    'dampak'         => 'Data usulan ditolak saat ekspor ke sistem pusat dan memerlukan pemetaan ulang',
                    'area_dampak'    => 'Penurunan Kinerja',
                    'kemungkinan'    => 3,
                    'dampak_lvl'     => 4, // 12 = Tinggi
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Membuat tabel mapping otomatis kode Kepmendagri 900 dan validasi pra-ekspor.',
                        'waktu_rencana_perlakuan'    => 'Triwulan I–II 2025',
                        'penanggung_jawab'           => 'Tim Teknis Perencanaan Bappeda',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 2, 'keterangan' => 'Validasi pra-ekspor menurunkan penolakan data saat sinkronisasi menjadi skor 4.'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'SIPD-RI Kemendagri',
                        'layanan_prioritas'          => 'Tematik',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => true,
                        'ippd_terkait'               => 'BPKAD & Seluruh OPD',
                        'membutuhkan_perubahan'      => false,
                    ],
                    'pemantauan' => [
                        'semester_1' => ['hasil' => 'Kamus pemetaan kode rekening 2025 telah diperbarui dan diuji.', 'catatan' => 'Log ekspor berhasil ke SIPD-RI.', 'link' => 'https://drive.bappeda.test/mr/2025/s1/rsk-ep-002'],
                    ],
                ],
                [
                    'sasaran_urutan' => 2,
                    'kode_risiko'    => 'RSK-EP-003',
                    'kategori'       => 'Risiko Tata Kelola',
                    'peristiwa'      => 'Duplikasi pengajuan usulan fisik yang sama antara kanal aspirasi masyarakat dan forum OPD',
                    'penyebab'       => 'Belum ada pengecekan koordinat geospasial dan kesamaan judul usulan pada formulir input',
                    'dampak'         => 'Pemborosan waktu tim verifikator dalam penyaringan daftar usulan',
                    'area_dampak'    => 'Penurunan Kinerja',
                    'kemungkinan'    => 3,
                    'dampak_lvl'     => 3, // 9 = Sedang
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Mengurangi risiko',
                        'deskripsi_detail_perlakuan' => 'Menambahkan deteksi kemiripan lokasi/kelurahan dan panduan verifikasi berjenjang.',
                        'waktu_rencana_perlakuan'    => 'Triwulan II 2025',
                        'penanggung_jawab'           => 'Tim Verifikasi Kecamatan & OPD',
                    ],
                    'residual' => ['kemungkinan' => 2, 'dampak' => 2, 'keterangan' => 'Duplikasi berkurang signifikan menjadi skor 4.'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'WebGIS Daerah',
                        'layanan_prioritas'          => 'Instansional',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => false,
                        'ippd_terkait'               => null,
                        'membutuhkan_perubahan'      => true,
                    ],
                ],
                [
                    'sasaran_urutan' => 2,
                    'kode_risiko'    => 'RSK-EP-004',
                    'kategori'       => 'Risiko Sumber Daya Manusia',
                    'peristiwa'      => 'Kesalahan pengisian indikator kinerja usulan oleh operator baru di tingkat kecamatan',
                    'penyebab'       => 'Pergantian operator kecamatan tanpa proses serah terima panduan penggunaan sistem',
                    'dampak'         => 'Banyak usulan dikembalikan untuk perbaikan administratif',
                    'area_dampak'    => 'Penurunan Kinerja',
                    'kemungkinan'    => 2,
                    'dampak_lvl'     => 2, // 4 = Rendah
                    'perlakuan'      => [
                        'keputusan_perlakuan'        => 'Menerima risiko',
                        'deskripsi_detail_perlakuan' => 'Menyediakan video panduan singkat dan klinik desk daring menjelang Musrenbang.',
                        'waktu_rencana_perlakuan'    => 'Triwulan I 2025',
                        'penanggung_jawab'           => 'Subbidang Data & Informasi Perencanaan',
                    ],
                    'residual' => ['kemungkinan' => 1, 'dampak' => 2, 'keterangan' => 'Risiko terkendali di level Rendah (2).'],
                    'tambahan' => [
                        'layanan_pendukung'          => 'Portal Pengetahuan Bappeda',
                        'layanan_prioritas'          => 'Instansional',
                        'pemilik_layanan'            => 'Milik sendiri',
                        'strategis_atau_operasional' => 'Operasional',
                        'lintas_sektor'              => false,
                        'ippd_terkait'               => null,
                        'membutuhkan_perubahan'      => false,
                    ],
                ],
            ],
        ]);

        // ── L5: SIMPUS (Dinkes — 4/7 Sebagian: sengaja tanpa Struktur, tanpa PIC LayananDigital, tanpa Pemantauan) ──
        $konteksL5 = MrKonteks::updateOrCreate(
            ['layanan_id' => $l5->id, 'tahun_penilaian' => $tahun],
            [
                'nama_instansi'     => 'Dinas Kesehatan',
                'nama_upr'          => 'Bidang Pelayanan Kesehatan & Sistem Informasi Kesehatan',
                'tugas_upr'         => 'Menyelenggarakan pembinaan pelayanan kesehatan tingkat pertama dan pengelolaan sistem informasi kesehatan daerah.',
                'fungsi_upr'        => 'Pengelolaan operasional SIMPUS, integrasi SATUSEHAT/BPJS, dan perlindungan data rekam medis pasien.',
                'tahun_pelaksanaan' => $tahun,
                'selera_risiko'     => 15,
                'created_by'        => $opDinkes->id,
            ]
        );

        $sasaranL5 = MrSasaranUpr::updateOrCreate(
            ['mr_konteks_id' => $konteksL5->id, 'urutan' => 1],
            [
                'ref_sasaran_nasional_id' => $nasKesehatan?->id,
                'sasaran_upr'             => 'Terjaminnya kontinuitas layanan antrean digital dan keamanan rekam medis elektronik di seluruh Puskesmas',
            ]
        );

        $indL5 = MrIndikatorKinerja::updateOrCreate(
            ['mr_sasaran_upr_id' => $sasaranL5->id, 'urutan' => 1],
            [
                'indikator_kinerja' => 'Persentase Puskesmas yang menjalankan RME terintegrasi SATUSEHAT tanpa gangguan layanan',
                'target_kinerja'    => '100% (28 Puskesmas)',
            ]
        );

        $rL5a = MrRisiko::updateOrCreate(
            ['mr_konteks_id' => $konteksL5->id, 'kode_risiko' => 'RSK-SP-001'],
            [
                'mr_sasaran_upr_id'                    => $sasaranL5->id,
                'kategori_risiko'                      => 'Risiko Keamanan Informasi & Privasi',
                'sasaran_pembangunan_nasional_snapshot' => $nasKesehatan?->teks_sasaran,
                'sasaran_upr_snapshot'                 => $sasaranL5->sasaran_upr,
                'indikator_kinerja_snapshot'           => $indL5->indikator_kinerja,
                'peristiwa_risiko'                     => 'Terputusnya koneksi jaringan Puskesmas menyebabkan sinkronisasi antrean BPJS dan SATUSEHAT tertunda',
                'penyebab'                             => 'Gangguan jaringan internet di Puskesmas wilayah pinggiran dan belum adanya mode antrean luring otomatis',
                'dampak'                               => 'Penumpukan antrean pasien di loket pendaftaran dan keterlambatan pelaporan kunjungan',
                'area_dampak'                          => 'Gangguan Terhadap Layanan Organisasi',
                'level_kemungkinan'                    => 4,
                'level_dampak'                         => 4, // 16 = Tinggi
                'created_by'                           => $opDinkes->id,
            ]
        );

        MrRisikoPerlakuan::updateOrCreate(
            ['mr_risiko_id' => $rL5a->id],
            [
                'keputusan_perlakuan'        => 'Mengurangi risiko',
                'deskripsi_detail_perlakuan' => 'Penyediaan modem backup dual-SIM dan mode antrean offline-first yang tersinkronisasi otomatis saat koneksi pulih.',
                'waktu_rencana_perlakuan'    => 'Semester II 2025',
                'penanggung_jawab'           => 'Tim Sistem Informasi Kesehatan Dinkes',
            ]
        );

        // Set layanan_prioritas='Prioritas' akan membuat MrLayananDigital kosong (pic/target null)
        // sehingga step3 (Layanan Digital Prioritas) tetap false -> total progres MR L5 = tepat 4/7.
        MrKolomTambahan::updateOrCreate(
            ['mr_risiko_id' => $rL5a->id],
            [
                'layanan_pendukung'          => 'SATUSEHAT Kemenkes & Bridging P-Care BPJS',
                'layanan_prioritas'          => 'Prioritas',
                'pemilik_layanan'            => 'Milik sendiri',
                'strategis_atau_operasional' => 'Strategis',
                'lintas_sektor'              => true,
                'ippd_terkait'               => 'Kemenkes & BPJS Kesehatan',
                'membutuhkan_perubahan'      => false,
            ]
        );

        $rL5b = MrRisiko::updateOrCreate(
            ['mr_konteks_id' => $konteksL5->id, 'kode_risiko' => 'RSK-SP-002'],
            [
                'mr_sasaran_upr_id'                    => $sasaranL5->id,
                'kategori_risiko'                      => 'Risiko Keamanan Informasi',
                'sasaran_pembangunan_nasional_snapshot' => $nasKesehatan?->teks_sasaran,
                'sasaran_upr_snapshot'                 => $sasaranL5->sasaran_upr,
                'indikator_kinerja_snapshot'           => $indL5->indikator_kinerja,
                'peristiwa_risiko'                     => 'Akses tidak sah terhadap data rekam medis pasien akibat sesi browser petugas poli tidak dikunci',
                'penyebab'                             => 'Komputer poli digunakan bergantian oleh beberapa tenaga kesehatan tanpa auto-logout',
                'dampak'                               => 'Pelanggaran kepatuhan perlindungan data pribadi pasien (UU PDP)',
                'area_dampak'                          => 'Penurunan Reputasi',
                'level_kemungkinan'                    => 3,
                'level_dampak'                         => 4, // 12 = Tinggi
                'created_by'                           => $opDinkes->id,
            ]
        );

        MrKolomTambahan::updateOrCreate(
            ['mr_risiko_id' => $rL5b->id],
            [
                'layanan_pendukung'          => 'Modul Rekam Medis Elektronik',
                'layanan_prioritas'          => 'Instansional',
                'pemilik_layanan'            => 'Milik sendiri',
                'strategis_atau_operasional' => 'Operasional',
                'lintas_sektor'              => false,
                'ippd_terkait'               => null,
                'membutuhkan_perubahan'      => false,
            ]
        );

        $this->command?->info('DemoMrSeeder: MR tahun 2025 untuk L1 (7/7), L2 (7/7), L3 (7/7), L5 (4/7) selesai.');
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function seedMrLengkap(
        RiskMatrixCalculator $calculator,
        int $tahun,
        Layanan $layanan,
        User $owner,
        array $cfg
    ): void {
        $konteks = MrKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            [
                'nama_instansi'     => $cfg['nama_instansi'],
                'nama_upr'          => $cfg['nama_upr'],
                'tugas_upr'         => $cfg['tugas_upr'],
                'fungsi_upr'        => $cfg['fungsi_upr'],
                'tahun_pelaksanaan' => $tahun,
                'selera_risiko'     => $cfg['selera_risiko'],
                'created_by'        => $owner->id,
            ]
        );

        MrStrukturPelaksana::updateOrCreate(
            ['mr_konteks_id' => $konteks->id],
            $cfg['struktur']
        );

        $sasaranMap = [];
        foreach ($cfg['sasaran'] as $sas) {
            $sasaranModel = MrSasaranUpr::updateOrCreate(
                ['mr_konteks_id' => $konteks->id, 'urutan' => $sas['urutan']],
                [
                    'ref_sasaran_nasional_id' => $sas['nasional']?->id,
                    'sasaran_upr'             => $sas['teks'],
                ]
            );

            $indikatorPertama = null;
            foreach ($sas['indikator'] as $ind) {
                $indModel = MrIndikatorKinerja::updateOrCreate(
                    ['mr_sasaran_upr_id' => $sasaranModel->id, 'urutan' => $ind['urutan']],
                    [
                        'indikator_kinerja' => $ind['indikator_kinerja'],
                        'target_kinerja'    => $ind['target_kinerja'],
                    ]
                );
                $indikatorPertama ??= $indModel;
            }

            $sasaranMap[$sas['urutan']] = [
                'model'     => $sasaranModel,
                'nasional'  => $sas['nasional'],
                'indikator' => $indikatorPertama,
            ];
        }

        foreach ($cfg['risiko'] as $r) {
            $sasRef = $sasaranMap[$r['sasaran_urutan']];

            $risiko = MrRisiko::updateOrCreate(
                ['mr_konteks_id' => $konteks->id, 'kode_risiko' => $r['kode_risiko']],
                [
                    'mr_sasaran_upr_id'                    => $sasRef['model']->id,
                    'kategori_risiko'                      => $r['kategori'],
                    'sasaran_pembangunan_nasional_snapshot' => $sasRef['nasional']?->teks_sasaran,
                    'sasaran_upr_snapshot'                 => $sasRef['model']->sasaran_upr,
                    'indikator_kinerja_snapshot'           => $sasRef['indikator']?->indikator_kinerja,
                    'peristiwa_risiko'                     => $r['peristiwa'],
                    'penyebab'                             => $r['penyebab'],
                    'dampak'                               => $r['dampak'],
                    'area_dampak'                          => $r['area_dampak'],
                    'level_kemungkinan'                    => $r['kemungkinan'],
                    'level_dampak'                         => $r['dampak_lvl'],
                    'created_by'                           => $owner->id,
                ]
            );

            MrRisikoPerlakuan::updateOrCreate(
                ['mr_risiko_id' => $risiko->id],
                $r['perlakuan']
            );

            $resK = $r['residual']['kemungkinan'];
            $resD = $r['residual']['dampak'];
            MrRisikoResidual::updateOrCreate(
                ['mr_risiko_id' => $risiko->id],
                [
                    'level_kemungkinan'   => $resK,
                    'level_dampak'        => $resD,
                    'besaran_risiko'      => $calculator->hitung($resK, $resD),
                    'keterangan_residual' => $r['residual']['keterangan'],
                ]
            );

            // Kolom tambahan dibuat lebih dulu sebelum MrLayananDigital karena MrKolomTambahanObserver
            MrKolomTambahan::updateOrCreate(
                ['mr_risiko_id' => $risiko->id],
                $r['tambahan']
            );

            if (! empty($r['layanan_digital'])) {
                MrLayananDigital::updateOrCreate(
                    ['mr_risiko_id' => $risiko->id],
                    $r['layanan_digital']
                );
            }

            foreach (($r['pemantauan'] ?? []) as $periode => $pantau) {
                MrPemantauanRisiko::updateOrCreate(
                    ['mr_risiko_id' => $risiko->id, 'periode' => $periode, 'tahun' => $tahun],
                    [
                        'hasil_pelaksanaan'   => $pantau['hasil'],
                        'data_dukung_catatan' => $pantau['catatan'],
                        'link_bukti_dukung'   => $pantau['link'],
                        'created_by'          => $owner->id,
                    ]
                );
            }
        }
    }
}
