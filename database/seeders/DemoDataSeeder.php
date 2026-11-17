<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\MkbUjiCoba;
use App\Models\MprAnalisisRisiko;
use App\Models\MprKonteks;
use App\Models\MprPerubahan;
use App\Models\MrKonteks;
use App\Models\MrLayananDigital;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\MrRisiko;
use App\Models\MrSasaranUpr;
use App\Models\RefAreaDampakOrg;
use App\Models\RefAspekPemdi;
use App\Models\RefJenisResistensi;
use App\Models\RefKategoriStakeholder;
use App\Models\RefKlasifikasiPerubahan;
use App\Models\RefKriteriaBia;
use App\Models\RefLingkupPerubahan;
use App\Models\RefStrategiIt;
use App\Models\RefStrategiOrganisasi;
use App\Models\RefTingkatResistensi;
use App\Models\RefUkuranKompleksitas;
use App\Models\User;
use App\Services\MkbKritikalitasCalculator;
use App\Services\MprKesimpulanOrganisasi;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the operator user to be the creator of the demo data
        $operator = User::where('email', 'operator.diskominfo@diskominfo.test')->first();

        if (!$operator) {
            $this->command->warn('Operator user not found. Demo data not seeded. Please run UserSeeder first.');
            return;
        }

        // 1. Create Layanan
        $layanan = Layanan::create([
            'unit_pelaksana' => 'Bidang E-Government',
            'bidang_bagian' => 'Bidang Aplikasi Informatika',
            'status_layanan' => 'berjalan',
            'nama_layanan' => 'Layanan Portal Satu Data Daerah',
            'deskripsi_layanan' => 'Sistem informasi yang mengintegrasikan berbagai data sektoral dari seluruh OPD untuk mendukung pengambilan keputusan.',
            'target_pengguna' => 'publik/masyarakat',
            'sifat_data' => 'terbuka',
            'interoperabilitas' => true,
            'tahun_pembuatan' => 2023,
            'is_prioritas' => true,
            'created_by' => $operator->id,
        ]);

        $this->command->info('Demo data Layanan created: ' . $layanan->nama_layanan);

        // 2. Create Konteks Manajemen Risiko
        $konteks = MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Pemerintah Provinsi',
            'nama_upr' => 'Dinas Komunikasi dan Informatika',
            'tugas_upr' => 'Melaksanakan urusan pemerintahan bidang komunikasi dan informatika',
            'fungsi_upr' => 'Perumusan kebijakan, pelaksanaan kebijakan, evaluasi dan pelaporan',
            'tahun_penilaian' => 2025,
            'tahun_pelaksanaan' => 2025,
            'selera_risiko' => 16,
            'created_by' => $operator->id,
        ]);

        $this->command->info('Demo data MrKonteks created.');

        // 3. Create Sasaran UPR
        $sasaranUpr = MrSasaranUpr::create([
            'mr_konteks_id' => $konteks->id,
            'sasaran_upr' => 'Meningkatnya ketersediaan dan kualitas data sektoral daerah yang terintegrasi dan mudah diakses oleh publik',
            'urutan' => 1,
        ]);
        
        $this->command->info('Demo data MrSasaranUpr created.');

        // 4. Create Risiko
        $risiko = MrRisiko::create([
            'mr_konteks_id' => $konteks->id,
            'mr_sasaran_upr_id' => $sasaranUpr->id,
            'kategori_risiko' => 'Risiko Operasional',
            'sasaran_pembangunan_nasional_snapshot' => null,
            'sasaran_upr_snapshot' => $sasaranUpr->sasaran_upr,
            'indikator_kinerja_snapshot' => null,
            'kode_risiko' => 'RSK-SD-001',
            'peristiwa_risiko' => 'Terjadinya downtime server atau aplikasi Portal Satu Data yang mengakibatkan data tidak dapat diakses',
            'penyebab' => 'Pemeliharaan server yang tidak terjadwal dengan baik, atau serangan siber (DDoS)',
            'dampak' => 'Masyarakat dan pengambil keputusan tidak mendapatkan data secara real-time, menurunkan reputasi SPBE daerah',
            'area_dampak' => 'Gangguan Terhadap Layanan Organisasi',
            'level_kemungkinan' => 3, // Mungkin terjadi
            'level_dampak' => 4, // Berdampak signifikan
            'besaran_risiko' => 12, // 3 * 4
            'prioritas_risiko' => 1,
            'created_by' => $operator->id,
        ]);

        $this->command->info('Demo data MrRisiko created.');
        
        $risiko2 = MrRisiko::create([
            'mr_konteks_id' => $konteks->id,
            'mr_sasaran_upr_id' => $sasaranUpr->id,
            'kategori_risiko' => 'Risiko Kepatuhan',
            'sasaran_pembangunan_nasional_snapshot' => null,
            'sasaran_upr_snapshot' => $sasaranUpr->sasaran_upr,
            'indikator_kinerja_snapshot' => null,
            'kode_risiko' => 'RSK-SD-002',
            'peristiwa_risiko' => 'OPD tidak memperbarui data sektoral sesuai dengan jadwal yang telah ditetapkan',
            'penyebab' => 'Kurangnya kesadaran dan SOP yang mengikat terkait kewajiban update data dari produsen data',
            'dampak' => 'Data yang disajikan tidak akurat/usang, menyesatkan pengambilan keputusan',
            'area_dampak' => 'Penurunan Kinerja',
            'level_kemungkinan' => 4, // Sering terjadi
            'level_dampak' => 3, // Berdampak sedang
            'besaran_risiko' => 12, // 4 * 3
            'prioritas_risiko' => 2,
            'created_by' => $operator->id,
        ]);
        
        $this->command->info('Demo data MrRisiko (2) created.');

        // 5. Create Konteks & Perubahan MPR (Manajemen Perubahan)
        $mprKonteks = MprKonteks::create([
            'layanan_id'          => $layanan->id,
            'nama_instansi'       => $operator->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
            'nama_opd_terkait'    => 'Bappeda, Disdukcapil',
            'tahun_penilaian'     => 2025,
            'periode_perencanaan' => 'Jan–Des 2025',
            'created_by'          => $operator->id,
        ]);

        // F0: Analisis Prioritas
        $prioritas = $mprKonteks->analisisPrioritas()->create([
            'kondisi_perlu_berubah' => 'Sinkronisasi data sektoral antar OPD masih dilakukan manual lewat unggah berkas bulanan.',
            'as_is'                 => 'Unggah spreadsheet manual setiap akhir bulan.',
            'to_be'                 => 'Integrasi API otomatis real-time antar sistem OPD dengan Portal Satu Data.',
            'prioritas'             => 1,
            'urutan'                => 0,
        ]);

        $aspekPertama = RefAspekPemdi::with('indikatorPemdi')->first();
        if ($aspekPertama) {
            $prioritas->aspek()->sync([$aspekPertama->id]);
            $indIds = $aspekPertama->indikatorPemdi->take(2)->pluck('id')->all();
            if ($indIds !== []) {
                $prioritas->indikator()->sync($indIds);
            }
        }

        // F1: Permohonan Perubahan (Normal + Teknis & Organisasi)
        $klasifikasiNormal = RefKlasifikasiPerubahan::where('nama', 'Normal')->first();
        $lingkupTno = RefLingkupPerubahan::where('nama', 'Teknis & Organisasi')->first();

        if ($klasifikasiNormal && $lingkupTno) {
            $perubahan = MprPerubahan::create([
                'mpr_konteks_id'               => $mprKonteks->id,
                'mpr_analisis_prioritas_id'    => $prioritas->id,
                'id_perubahan'                 => 'MPR-DISKOMINFO-2025-001',
                'nama_layanan_digital'         => 'Portal Satu Data Daerah v2 (Integrasi API)',
                'is_layanan_prioritas'         => true,
                'detail_perubahan'             => 'Pembaruan arsitektur Portal Satu Data untuk mendukung pipeline API otomatis dari seluruh OPD.',
                'unit_pemohon'                 => 'Bidang E-Government',
                'ref_klasifikasi_perubahan_id' => $klasifikasiNormal->id,
                'ref_lingkup_perubahan_id'     => $lingkupTno->id,
                'created_by'                   => $operator->id,
            ]);

            // F2A: Analisis Risiko (1 risiko baru, 1 dari MR)
            MprAnalisisRisiko::create([
                'mpr_perubahan_id'           => $perubahan->id,
                'layanan_id'                 => $layanan->id,
                'kode_risiko'                => 'R-PR-001',
                'sumber_risiko'              => 'baru',
                'risiko'                     => 'Ketidakcocokan format payload API dari sistem OPD lama saat cutover.',
                'penyebab'                   => 'Standar metadata belum seragam di semua OPD.',
                'level_kemungkinan'          => 3,
                'level_dampak'               => 3,
                'perencanaan_keberlangsungan' => 'Menyediakan adapter kompatibilitas dan masa transisi dual-input selama 1 bulan.',
                'created_by'                 => $operator->id,
            ]);

            MprAnalisisRisiko::create([
                'mpr_perubahan_id'           => $perubahan->id,
                'layanan_id'                 => $layanan->id,
                'kode_risiko'                => 'R-PR-002',
                'sumber_risiko'              => 'dari_mr',
                'mr_risiko_id'               => $risiko->id,
                'risiko'                     => $risiko->peristiwa_risiko,
                'penyebab'                   => $risiko->penyebab,
                'level_kemungkinan'          => $risiko->level_kemungkinan,
                'level_dampak'               => $risiko->level_dampak,
                'perencanaan_keberlangsungan' => 'Deployment blue-green di luar jam kerja dengan replikasi database aktif.',
                'created_by'                 => $operator->id,
            ]);

            // F2B: Analisis Organisasi
            $analisisOrg = $perubahan->analisisOrganisasi()->create([]);
            $ukuranSedang = RefUkuranKompleksitas::where('nama', 'Sedang')->first();
            foreach (RefAreaDampakOrg::with('indikator')->orderBy('urutan')->get() as $area) {
                $orgArea = $analisisOrg->areas()->create([
                    'ref_area_dampak_org_id'    => $area->id,
                    'ref_ukuran_kompleksitas_id' => $ukuranSedang?->id,
                ]);
                $indPertama = $area->indikator->first();
                if ($indPertama) {
                    $orgArea->indikator()->sync([$indPertama->id]);
                }
            }
            app(MprKesimpulanOrganisasi::class)->terapkan($analisisOrg);

            // Persetujuan
            foreach (['analisis_teknis', 'analisis_organisasi', 'pelaksanaan'] as $tahap) {
                $perubahan->persetujuan()->create([
                    'tahap'         => $tahap,
                    'status'        => 'Disetujui',
                    'pic_penyetuju' => 'Kepala Dinas Komunikasi dan Informatika',
                    'tanggal'       => '2025-03-10',
                    'catatan'       => 'Disetujui untuk dilaksanakan sesuai jadwal.',
                ]);
            }

            // F3: Perencanaan
            $perubahan->implementasi()->create([
                'tanggal_mulai'    => '2025-04-01',
                'tanggal_selesai'  => '2025-06-30',
                'jangka_waktu'     => '3 Bulan',
                'pic_implementasi' => 'Kabid E-Government',
            ]);

            $perubahan->strategi()->create([
                'ref_strategi_it_id'         => RefStrategiIt::where('nama', 'Blue - Green')->value('id'),
                'deskripsi_strategi_it'      => 'Menyiapkan environment v2 berdampingan dengan v1 sebelum pengalihan trafik.',
                'rollback_plan'              => 'Mengembalikan routing load balancer ke cluster v1 bila error rate > 1%.',
                'ref_strategi_organisasi_id' => RefStrategiOrganisasi::where('nama', 'Pendekatan Empiris-Rasional')->value('id'),
                'detail_strategi_organisasi' => 'Pendampingan teknis dan uji coba bersama walidata OPD.',
            ]);

            $perubahan->sumberDaya()->create([
                'jenis'            => 'TIK',
                'deskripsi'        => 'Penambahan kapasitas node API Gateway dan penyimpanan cadangan',
                'alokasi_anggaran' => 45000000,
                'skema_pembiayaan' => 'APBD Diskominfo 2025',
                'pic'              => 'Subbag Perencanaan & Keuangan',
                'urutan'           => 0,
            ]);

            $perubahan->indikatorKeberhasilan()->create([
                'indikator' => 'Persentase OPD yang terhubung melalui API otomatis',
                'satuan'    => '%',
                'target'    => 90,
                'realisasi' => 95,
                'urutan'    => 0,
            ]);

            $perubahan->stakeholder()->create([
                'nama_stakeholder'            => 'Walidata & Produsen Data OPD',
                'ref_kategori_stakeholder_id' => RefKategoriStakeholder::where('nama', 'Pemangku kepentingan utama')->value('id'),
                'ref_jenis_resistensi_id'     => RefJenisResistensi::where('nama', 'Penolakan secara pasif')->value('id'),
                'ref_tingkat_resistensi_id'   => RefTingkatResistensi::where('nama', 'Floating Voter')->value('id'),
            ]);

            $perubahan->komunikasi()->create([
                'informasi'          => 'Sosialisasi spesifikasi teknis API dan jadwal migrasi Portal Satu Data v2',
                'pengirim'           => 'Diskominfo',
                'target_audiens'     => 'Pengelola Data Seluruh OPD',
                'media_komunikasi'   => 'Surat Edaran & Forum Walidata',
                'periode_komunikasi' => 'Minggu ke-1 April 2025',
            ]);

            $perubahan->pelatihan()->create([
                'nama_pelatihan'      => 'Bimtek Integrasi API Portal Satu Data v2',
                'target_peserta'      => 'Admin Teknis OPD',
                'target_jumlah'       => 38,
                'metode_pelatihan'    => 'Workshop Tatap Muka',
                'tanggal_pelaksanaan' => '2025-04-15',
            ]);

            // F4: Logbook Pelaksanaan
            $perubahan->logbook()->create([
                'unit_pelaksana'   => 'Tim Infrastruktur & Integrasi Diskominfo',
                'pic_pelaksana'    => 'Ketua Tim Integrasi Aplikasi',
                'tanggal_mulai'    => '2025-04-01',
                'tanggal_selesai'  => '2025-06-25',
                'catatan'          => 'Migrasi selesai 5 hari lebih cepat dari jadwal tanpa downtime.',
                'bukti_url'        => 'https://satudata.diskominfo.test/rilis-v2',
                'status_perubahan' => 'Berhasil',
            ]);

            // F5: Evaluasi
            $perubahan->evaluasi()->create([
                'hasil'              => 'Berhasil',
                'lesson_learned'     => 'Penyediaan sandbox pengujian sejak bulan pertama mempercepat kesiapan teknis OPD.',
                'rekomendasi_solusi' => 'Standar API ini dapat direplikasi untuk integrasi layanan kepegawaian dan perencanaan.',
            ]);

            $this->command->info('Demo data MprKonteks & MprPerubahan created.');
        }

        // 6. Create Konteks & Seluruh Formulir MKB (Manajemen Keberlangsungan Bisnis — BCP/DRP)
        $mrLayananDigital = MrLayananDigital::updateOrCreate(
            ['mr_risiko_id' => $risiko->id],
            [
                'perlu_mkb'               => true,
                'pic'                     => 'Kabid E-Government & Infrastruktur TIK',
                'target_waktu_penyusunan' => 'Semester I 2025',
            ]
        );

        // Formulir 1: Penetapan Ruang Lingkup & Konteks MKB
        $mkbKonteks = MkbKonteks::create([
            'layanan_id'                  => $layanan->id,
            'mr_layanan_digital_id'       => $mrLayananDigital->id,
            'tahun_penilaian'             => 2025,
            'nama_instansi'               => $operator->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
            'id_layanan_prioritas'        => 'LDP-DISKOMINFO-001',
            'nama_layanan_prioritas'      => $layanan->nama_layanan,
            'deskripsi_layanan'           => 'Layanan terpadu penyediaan, validasi, dan publikasi data sektoral daerah serta layanan perizinan digital lintas perangkat daerah.',
            'ruang_lingkup_layanan'       => 'Mencakup portal web utama, API Gateway integrasi OPD, layanan Tanda Tangan Elektronik (TTE), database utama, dan infrastruktur DRC.',
            'jenis_layanan'               => 'Publik',
            'kategori_layanan'            => 'Sangat Kritis',
            'pengguna_utama'              => 'Masyarakat Umum',
            'jumlah_pengguna'             => '15.000 pengguna aktif/bulan dan 38 OPD produsen data',
            'target_ola'                  => 'Uptime layanan >= 99,5%, waktu respon insiden <= 15 menit, RTO <= 4 jam, RPO <= 1 jam.',
            'keterkaitan_ekosistem_pemdi' => 'Ya',
            'ekosistem_pemdi'             => 'Ekosistem Satu Data Indonesia & Pelayanan Publik Digital Daerah',
            'deskripsi_ekosistem_pemdi'   => 'Terhubung dengan SPLP Nasional, BSrE BSSN untuk TTE, serta sistem informasi sektoral seluruh OPD.',
            'created_by'                  => $operator->id,
        ]);

        // Formulir 2, 3, 4, 5: Struktur Tim & Pelaksana MKB
        $timRows = [
            // Formulir 2: Struktur Tim MKB
            [
                'jenis_tim'              => MkbTim::JENIS_TIM_MKB,
                'urutan'                 => 1,
                'nama'                   => 'Sekretaris Daerah',
                'jabatan_tanggung_jawab' => 'Penanggung Jawab Utama MKB Pemerintah Daerah',
                'wewenang'               => 'Sekretaris Daerah',
                'uraian_tugas'           => 'Menetapkan kebijakan keberlangsungan layanan dan memberikan otorisasi deklarasi kondisi bencana/krisis.',
            ],
            [
                'jenis_tim'              => MkbTim::JENIS_TIM_MKB,
                'urutan'                 => 2,
                'nama'                   => 'Kepala Dinas Komunikasi dan Informatika',
                'jabatan_tanggung_jawab' => 'Koordinator MKB & Pengelola Layanan Digital',
                'wewenang'               => 'Fungsi Teknologi, Informasi dan Komunikasi',
                'uraian_tugas'           => 'Mengoordinasikan pelaksanaan BCP/DRP, kesiapan infrastruktur Pusat Data/DRC, serta komunikasi krisis TIK.',
            ],
            // Formulir 3: Pelaksana Tanggap Insiden
            [
                'jenis_tim'              => MkbTim::JENIS_TANGGAP_INSIDEN,
                'urutan'                 => 1,
                'nama'                   => 'Ketua Tim CSIRT / Keamanan Informasi',
                'jabatan_tanggung_jawab' => 'Koordinator Tanggap Insiden Siber & Gangguan Layanan',
                'wewenang'               => 'Melakukan triase insiden, isolasi sistem terdampak, dan eskalasi pengaktifan BCP/DRP',
                'uraian_tugas'           => 'Menerima laporan gangguan, menganalisis tingkat keparahan insiden dalam 15 menit pertama, dan mengaktifkan tim pemulihan.',
            ],
            // Formulir 4: Pelaksana Pemulihan Layanan Digital
            [
                'jenis_tim'              => MkbTim::JENIS_PEMULIHAN_LAYANAN,
                'urutan'                 => 1,
                'nama'                   => 'Koordinator Infrastruktur & Database',
                'jabatan_tanggung_jawab' => 'Ketua Tim Pemulihan Teknis (DRP)',
                'wewenang'               => 'Mengeksekusi failover ke DRC, restorasi backup database, dan konfigurasi ulang jaringan/DNS',
                'uraian_tugas'           => 'Memastikan sistem aplikasi dan database pulih sesuai target RTO dan RPO serta memvalidasi integritas data.',
            ],
            // Formulir 5: Pelaksana Operasional
            [
                'jenis_tim'              => MkbTim::JENIS_OPERASIONAL,
                'urutan'                 => 1,
                'nama'                   => 'Koordinator Layanan Operasional & Helpdesk',
                'jabatan_tanggung_jawab' => 'Ketua Tim Operasional Layanan Sementara (BCP)',
                'wewenang'               => 'Mengaktifkan prosedur kerja alternatif (workaround) dan layanan penerimaan permohonan sementara',
                'uraian_tugas'           => 'Menjalankan operasional layanan minimum (MBCO) selama sistem utama dalam proses pemulihan dan melakukan rekapitulasi transaksi darurat.',
            ],
        ];
        foreach ($timRows as $row) {
            $mkbKonteks->tim()->create($row);
        }

        // Formulir 6: Rencana Komunikasi
        $mkbKonteks->rencanaKomunikasi()->createMany([
            [
                'urutan'                => 1,
                'informasi_disampaikan' => 'Laporan awal terdeteksinya gangguan kritis dan status investigasi awal',
                'kategori_komunikasi'   => 'Internal',
                'pengirim'              => 'Ketua Tim Tanggap Insiden',
                'penerima'              => 'Kepala Dinas Kominfo & Pemilik Layanan',
                'media_komunikasi'      => 'WhatsApp Group Krisis & Telepon Langsung',
                'waktu_frekuensi'       => 'Maksimal 15 menit setelah insiden terdeteksi',
                'aktivitas'             => 'Eskalasi insiden dan permohonan otorisasi aktivasi BCP/DRP',
                'tujuan'                => 'Memperoleh keputusan cepat pengaktifan prosedur keberlangsungan layanan',
            ],
            [
                'urutan'                => 2,
                'informasi_disampaikan' => 'Pengumuman pemeliharaan darurat, saluran layanan alternatif (BCP), dan estimasi waktu pulih',
                'kategori_komunikasi'   => 'Publik',
                'pengirim'              => 'Pejabat Pengelola Informasi dan Dokumentasi (PPID)',
                'penerima'              => 'Masyarakat Pengguna Layanan & OPD Terkait',
                'media_komunikasi'      => 'Website Resmi, Media Sosial Pemda, dan Helpdesk',
                'waktu_frekuensi'       => 'Maksimal 30 menit setelah deklarasi BCP/DRP, diperbarui tiap 2 jam',
                'aktivitas'             => 'Publikasi pemberitahuan gangguan dan panduan layanan sementara',
                'tujuan'                => 'Menjaga kepercayaan publik dan mengarahkan pengguna ke kanal alternatif',
            ],
        ]);

        // Formulir 7: Daftar Kontak Internal dan Eksternal
        $mkbKonteks->kontak()->createMany([
            [
                'jenis_kontak' => MkbKontak::JENIS_INTERNAL,
                'urutan'       => 1,
                'nama'         => 'Budi Santoso, S.Kom., M.T.',
                'jabatan'      => 'Kabid Aplikasi Informatika & Ketua Tim Pemulihan',
                'organisasi'   => 'Dinas Komunikasi dan Informatika',
                'alamat'       => 'Jl. Pemuda No. 1, Gedung Pusat Pemerintahan Lt. 3',
                'telepon'      => '0812-3456-7890',
                'email'        => 'kabid.aptika@diskominfo.test',
            ],
            [
                'jenis_kontak' => MkbKontak::JENIS_EKSTERNAL,
                'urutan'       => 2,
                'nama'         => 'NOC Layanan Enterprise ISP & Cloud DRC',
                'jabatan'      => 'Tim Dukungan Teknis 24/7',
                'organisasi'   => 'PT Telekomunikasi Cloud Nusantara',
                'alamat'       => 'Data Center Tier-III, Kawasan Industri Teknologi',
                'telepon'      => '1500-999 / 0811-9988-7766',
                'email'        => 'noc-enterprise@cloudprovider.test',
            ],
        ]);

        // Formulir 8.1, 8.2, 8.3, 8.5: Sumber Daya MKB
        $mkbKonteks->sumberDaya()->createMany([
            [
                'kategori'          => MkbSumberDaya::KATEGORI_SDM,
                'urutan'            => 1,
                'nama_sumber_daya'  => 'Database Administrator (DBA) & System Engineer',
                'kuantitas'         => '2 orang utama, 2 orang cadangan',
                'sumber_penyedia'   => 'Internal Dinas Kominfo',
                'strategi_mitigasi' => 'Penerapan sistem shift piket on-call 24/7 dan dokumentasi runbook pemulihan terstandar.',
            ],
            [
                'kategori'          => MkbSumberDaya::KATEGORI_FASILITAS_OPERASIONAL,
                'urutan'            => 1,
                'nama_sumber_daya'  => 'Ruang Command Center Darurat & Genset Backup',
                'kuantitas'         => '1 Ruang Operasional (10 workstation) + 1 Unit Genset 100 kVA',
                'sumber_penyedia'   => 'Sekretariat Daerah & Dinas Kominfo',
                'strategi_mitigasi' => 'Pengujian fungsi genset dan ketersediaan bahan bakar cadangan secara berkala setiap bulan.',
            ],
            [
                'kategori'          => MkbSumberDaya::KATEGORI_TIK,
                'urutan'            => 1,
                'nama_sumber_daya'  => 'Cluster Server Produksi & Server Replikasi DRC',
                'kuantitas'         => '1 Cluster Utama (DC) dan 1 Cluster Standby (DRC)',
                'sumber_penyedia'   => 'Pusat Data Daerah & Cloud DRC',
                'strategi_mitigasi' => 'Replikasi database asinkron otomatis dan snapshot harian terenkripsi ke lokasi terpisah.',
            ],
            [
                'kategori'          => MkbSumberDaya::KATEGORI_EKSTERNAL_TI,
                'urutan'            => 1,
                'nama_sumber_daya'  => 'Koneksi Internet Dedicated Multi-Homing & Layanan TTE BSrE',
                'kuantitas'         => '2 Link ISP Berbeda (Active-Active)',
                'sumber_penyedia'   => 'Provider ISP Utama, ISP Backup & BSrE BSSN',
                'strategi_mitigasi' => 'Kontrak SLA 99,9% dengan jalur fiber optik berbeda dan mekanisme BGP auto-failover.',
            ],
        ]);

        // Formulir 8.4: Keperluan Akses ke Sistem TIK
        $mkbKonteks->aksesTik()->createMany([
            [
                'urutan'     => 1,
                'sistem_tik' => 'Database Cluster PostgreSQL/MySQL & Backup Storage',
                'tipe_akses' => 'Database Administrator (Superuser / Replication Control)',
                'komentar'   => 'Diperlukan untuk mempromosikan replica database di DRC menjadi primary saat failover.',
            ],
            [
                'urutan'     => 2,
                'sistem_tik' => 'DNS Management, Load Balancer & WAF',
                'tipe_akses' => 'Network & Security Administrator',
                'komentar'   => 'Diperlukan untuk mengalihkan trafik domain utama ke IP publik DRC dan memitigasi serangan DDoS.',
            ],
        ]);

        // Formulir 9: Kriteria Kritikalitas Layanan (BIA 1.0) — sesuai Simulasi DRP (101.20 / 144 = 70.28% -> DRP)
        $kritikalitas = MkbKritikalitas::create([
            'mkb_konteks_id'    => $mkbKonteks->id,
            'nama_layanan_tik'  => $layanan->nama_layanan,
            'instansi'          => $mkbKonteks->nama_instansi,
            'layanan_pendukung' => 'API Gateway SPLP, Database Sektoral, Layanan TTE BSrE',
        ]);

        // Jawaban 30 kriteria sesuai sheet Simulasi DRP (sheet6.xml)
        $pilihanSimulasiDrp = [
            1  => ['pilihan' => 't ≤ 3',  'skor' => 100],
            2  => ['pilihan' => 't ≤ 3',  'skor' => 100],
            3  => ['pilihan' => '16<t≤24', 'skor' => 40],
            4  => ['pilihan' => 't ≤ 3',  'skor' => 100],
            5  => ['pilihan' => 't ≤ 3',  'skor' => 100],
            6  => ['pilihan' => '16<t≤24', 'skor' => 40],
            7  => ['pilihan' => '16<t≤24', 'skor' => 40],
            8  => ['pilihan' => '16<t≤24', 'skor' => 40],
            9  => ['pilihan' => '16<t≤24', 'skor' => 40],
            10 => ['pilihan' => '16<t≤24', 'skor' => 40],
            11 => ['pilihan' => '16<t≤24', 'skor' => 40],
            12 => ['pilihan' => 't ≤ 3',  'skor' => 100],
            13 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            14 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            15 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            16 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            17 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            18 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            19 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            20 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            21 => ['pilihan' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            22 => ['pilihan' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            23 => ['pilihan' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            24 => ['pilihan' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            25 => ['pilihan' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            26 => ['pilihan' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            27 => ['pilihan' => 'Sedang', 'skor' => 60],
            28 => ['pilihan' => 'Sedang', 'skor' => 60],
            29 => ['pilihan' => 'Sedang', 'skor' => 60],
            30 => ['pilihan' => 'Rendah', 'skor' => 20],
        ];

        $calculator = app(MkbKritikalitasCalculator::class);
        foreach (RefKriteriaBia::orderBy('urutan_global')->get() as $ref) {
            $opsi = $pilihanSimulasiDrp[$ref->urutan_global] ?? ['pilihan' => 'Sedang', 'skor' => 60];
            MkbKritikalitasDetail::create([
                'mkb_kritikalitas_id' => $kritikalitas->id,
                'ref_kriteria_bia_id' => $ref->id,
                'pilihan'             => $opsi['pilihan'],
                'skor_pilihan'        => $opsi['skor'],
                'bobot'               => $ref->bobot,
                'nilai_tertimbang'    => $calculator->hitungNilaiTertimbang($ref->bobot, $opsi['skor']),
            ]);
        }
        $calculator->sinkronkanHeader($kritikalitas);

        // Formulir 10 (BIA 1.1), Formulir 11 (BCS), Formulir 12 (Uji Coba) & Formulir 13 (Evaluasi)
        $skenarioData = [
            [
                'urutan'                  => 1,
                'potensi_insiden'         => 'Gangguan layanan pengajuan/verifikasi online akibat lonjakan trafik atau error modul aplikasi utama',
                'modul_terkait'           => 'Modul Portal Pengajuan & Verifikasi Layanan',
                'mtpd'                    => '24 Jam',
                'rto'                     => '4 Jam',
                'rpo'                     => '2 Jam',
                'mbco'                    => 'Minimal 70% permohonan prioritas tetap dapat diterima dan diverifikasi',
                'kategori_dampak'         => 'Tinggi',
                'prioritas_pemulihan'     => 2,
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1'              => 'Mengaktifkan penerimaan permohonan melalui formulir terstandar/helpdesk terkelola dan pencatatan antrean terkontrol.',
                'skenario_2'              => 'Menjalankan instance aplikasi cadangan dan membatasi fitur non-esensial (throttling).',
                'skenario_3'              => 'Sinkronisasi dan input ulang transaksi sementara ke sistem utama setelah modul pulih.',
                'jenis_kejadian'          => 'Gangguan Operasional Modul Pengajuan & Verifikasi',
                'metode_pemulihan'        => 'Pengalihan Prosedur Layanan Alternatif Terkontrol (Workaround BCP)',
                'langkah_pemulihan'       => "Skenario 1:\n1. Pengumuman pengalihan kanal pengajuan sementara.\n2. Penerimaan berkas via kanal resmi terstandar.\nSkenario 2:\n1. Verifikasi manual berbasis checklist oleh petugas operasional.\nSkenario 3:\n1. Rekonsiliasi dan unggah data transaksi darurat ke sistem utama.",
                'kode_uji'                => 'UCB-BCP-01',
                'judul_uji'               => 'Simulasi Pengalihan Operasional Penerimaan & Verifikasi Layanan (BCP)',
                'jenis_uji'               => 'Simulasi Operasional BCP',
                'tanggal_uji'             => '2025-05-12',
                'hasil_ringkasan'         => 'Prosedur penerimaan alternatif berjalan dalam 25 menit, namun rekapitulasi berkas ke sistem utama membutuhkan template baku.',
                'pembelajaran'            => 'Diperlukan format spreadsheet standar yang siap diimpor langsung (bulk import) saat sistem utama kembali normal.',
                'kendala'                 => 'Sebagian petugas loket belum terbiasa dengan penomoran registrasi darurat.',
                'rekomendasi'             => 'Menyediakan fitur bulk-import CSV pada aplikasi dan panduan cepat (quick guide) 1 halaman bagi petugas.',
                'status_evaluasi'         => 'Selesai',
            ],
            [
                'urutan'                  => 2,
                'potensi_insiden'         => 'Gangguan layanan Tanda Tangan Elektronik (TTE) eksternal sehingga dokumen output tidak dapat ditandatangani secara elektronik',
                'modul_terkait'           => 'Modul Penandatanganan & Penerbitan Dokumen Output',
                'mtpd'                    => '24 Jam',
                'rto'                     => '6 Jam',
                'rpo'                     => '1 Jam',
                'mbco'                    => 'Dokumen mendesak tetap dapat diterbitkan melalui mekanisme antrean TTE / otorisasi kontinjensi resmi',
                'kategori_dampak'         => 'Tinggi',
                'prioritas_pemulihan'     => 3,
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1'              => 'Mengaktifkan antrean penandatanganan otomatis (signing queue) dan notifikasi status kepada pemohon.',
                'skenario_2'              => 'Menggunakan mekanisme pengesahan kontinjensi resmi sesuai SOP bagi dokumen berbatas waktu hukum.',
                'skenario_3'              => 'Memproses batch signing otomatis segera setelah koneksi API TTE kembali normal.',
                'jenis_kejadian'          => 'Kegagalan Integrasi Layanan TTE Pihak Ketiga',
                'metode_pemulihan'        => 'Mekanisme Antrean TTE (Deferred Signing Queue) & Prosedur Pengesahan Kontinjensi',
                'langkah_pemulihan'       => "Skenario 1:\n1. Pengalihan status dokumen ke antrean tunggu TTE.\nSkenario 2:\n1. Penerbitan surat keterangan sementara ber-QR validasi untuk layanan kritis.\nSkenario 3:\n1. Eksekusi batch TTE otomatis saat endpoint BSrE pulih.",
                'kode_uji'                => 'UCB-BCP-02',
                'judul_uji'               => 'Simulasi Kontinjensi Gangguan Layanan TTE & Batch Re-Signing (BCP)',
                'jenis_uji'               => 'Tabletop & Simulasi Operasional BCP',
                'tanggal_uji'             => '2025-05-19',
                'hasil_ringkasan'         => 'Antrean dokumen berfungsi baik dan proses batch signing berhasil memproses seluruh dokumen tertunda tanpa gagal.',
                'pembelajaran'            => 'Pemberitahuan otomatis kepada pengguna sangat membantu mengurangi tiket keluhan di helpdesk.',
                'kendala'                 => 'Timeout default koneksi API TTE terlalu lama (60 detik) sehingga memperlambat respon halaman.',
                'rekomendasi'             => 'Menurunkan timeout API TTE menjadi 10 detik disertai circuit-breaker otomatis ke mode antrean.',
                'status_evaluasi'         => 'Selesai',
            ],
            [
                'urutan'                  => 3,
                'potensi_insiden'         => 'Kegagalan total server aplikasi utama di Pusat Data akibat kerusakan perangkat keras atau gangguan kelistrikan',
                'modul_terkait'           => 'Seluruh Modul Aplikasi & API Gateway',
                'mtpd'                    => '12 Jam',
                'rto'                     => '2 Jam',
                'rpo'                     => '1 Jam',
                'mbco'                    => '100% layanan inti dapat diakses kembali melalui infrastruktur cadangan (DRC)',
                'kategori_dampak'         => 'Sangat Tinggi',
                'prioritas_pemulihan'     => 1,
                'kategori_keberlangsungan' => 'DRP',
                'skenario_1'              => 'Menayangkan halaman status pemeliharaan darurat dan mengaktifkan tim pemulihan DRP.',
                'skenario_2'              => 'Melakukan failover trafik DNS/Load Balancer ke cluster aplikasi pada Disaster Recovery Center (DRC).',
                'skenario_3'              => 'Melakukan failback terencana ke Pusat Data utama di luar jam sibuk setelah perangkat utama selesai diperbaiki.',
                'jenis_kejadian'          => 'Kegagalan Infrastruktur Server Aplikasi Utama (Data Center Outage)',
                'metode_pemulihan'        => 'Failover Infrastruktur Aplikasi ke Disaster Recovery Center (DRC)',
                'langkah_pemulihan'       => "Skenario 1:\n1. Verifikasi kegagalan server utama oleh NOC.\nSkenario 2:\n1. Aktivasi container/VM aplikasi di DRC.\n2. Pengalihan routing DNS/Load Balancer ke DRC.\n3. Smoke test seluruh endpoint utama.\nSkenario 3:\n1. Sinkronisasi data dan failback ke DC utama.",
                'kode_uji'                => 'UCB-DRP-01',
                'judul_uji'               => 'Uji Coba Failover Server Aplikasi Utama ke Environment DRC (DRP)',
                'jenis_uji'               => 'Simulasi Teknis Failover DRP',
                'tanggal_uji'             => '2025-06-02',
                'hasil_ringkasan'         => 'Failover aplikasi ke DRC berhasil diselesaikan dalam waktu 85 menit (di bawah target RTO 2 jam).',
                'pembelajaran'            => 'Otomatisasi deployment melalui script Ansible/Docker mempercepat pengaktifan worker di sisi DRC.',
                'kendala'                 => 'Terdapat 1 environment variable sertifikat SSL yang belum tersinkron otomatis di node DRC.',
                'rekomendasi'             => 'Menyimpan konfigurasi rahasia pada manajemen secret terpusat yang tersinkronisasi antara DC dan DRC.',
                'status_evaluasi'         => 'Dalam Proses',
            ],
        ];

        foreach ($skenarioData as $item) {
            $dampak = MkbAnalisisDampak::create([
                'mkb_konteks_id'          => $mkbKonteks->id,
                'urutan'                  => $item['urutan'],
                'potensi_insiden'         => $item['potensi_insiden'],
                'modul_terkait'           => $item['modul_terkait'],
                'mtpd'                    => $item['mtpd'],
                'rto'                     => $item['rto'],
                'rpo'                     => $item['rpo'],
                'mbco'                    => $item['mbco'],
                'kategori_dampak'         => $item['kategori_dampak'],
                'prioritas_pemulihan'     => $item['prioritas_pemulihan'],
                'dep_manusia'             => 'Tim Teknis Diskominfo, Administrator Sistem, dan Petugas Operasional Layanan',
                'dep_informasi_data'      => 'Database utama, repositori dokumen digital, dan log transaksi',
                'dep_bangunan_lingkungan' => 'Ruang Server Pusat Data Daerah & Ruang Operasional Pelayanan',
                'dep_fasilitas_peralatan' => 'Perangkat server, jaringan, UPS, genset, dan perangkat kerja operator',
                'dep_sistem_tik'          => 'Cluster Aplikasi, Database Server, API Gateway, dan Jaringan Internet',
                'dep_transportasi'        => 'Mobilitas personel teknis menuju lokasi Data Center / DRC',
                'dep_pembiayaan_anggaran' => 'Anggaran operasional dan pemeliharaan infrastruktur TIK',
                'dep_mitra_pemasok'       => 'Penyedia layanan Cloud/DRC, ISP, dan BSrE BSSN',
                'kategori_keberlangsungan' => $item['kategori_keberlangsungan'],
                'skenario_1'              => $item['skenario_1'],
                'skenario_2'              => $item['skenario_2'],
                'skenario_3'              => $item['skenario_3'],
            ]);

            $strategi = MkbStrategiPemulihan::create([
                'mkb_analisis_dampak_id' => $dampak->id,
                'urutan'                 => $item['urutan'],
                'jenis_kejadian'         => $item['jenis_kejadian'],
                // kategori_pemulihan otomatis mengikuti $dampak->kategori_keberlangsungan via model hook
                'metode_pemulihan'       => $item['metode_pemulihan'],
                'langkah_pemulihan'      => $item['langkah_pemulihan'],
            ]);

            $ujiCoba = MkbUjiCoba::create([
                'mkb_konteks_id'            => $mkbKonteks->id,
                'mkb_strategi_pemulihan_id' => $strategi->id,
                'kode_referensi'            => $item['kode_uji'],
                'judul_skenario'            => $item['judul_uji'],
                'daftar_insiden'            => $dampak->potensi_insiden,
                'jenis_kejadian'            => $strategi->jenis_kejadian,
                'tujuan_uji'                => 'Menguji kesiapan prosedur, personel, dan pencapaian target RTO (' . $dampak->rto . ') serta RPO (' . $dampak->rpo . ').',
                'jenis_uji'                 => $item['jenis_uji'],
                'tanggal_uji'               => $item['tanggal_uji'],
                'target_rto'                => $dampak->rto,
                'kriteria_keberhasilan'     => 'Pemulihan layanan berhasil dieksekusi sesuai langkah skenario dalam batas waktu RTO ' . $dampak->rto . '.',
            ]);

            $ujiCoba->langkah()->createMany([
                [
                    'urutan'            => 1,
                    'tujuan_langkah'    => 'Validasi deteksi insiden, komunikasi awal, dan deklarasi pengaktifan skenario pemulihan',
                    'waktu_target'      => '15 Menit',
                    'aktivitas'         => 'Triase Insiden & Deklarasi Aktivasi',
                    'aksi_detail'       => 'Ketua Tim Tanggap Insiden memverifikasi gangguan dan mengirimkan instruksi pengaktifan skenario kepada tim pelaksana.',
                    'pic'               => 'Ketua Tim Tanggap Insiden',
                    'output_diharapkan' => 'Status insiden terkonfirmasi dan tim pemulihan mulai mengeksekusi prosedur',
                    'waktu_aktual'      => '12 Menit',
                    'kondisi_aktual'    => 'Berjalan sesuai target waktu',
                ],
                [
                    'urutan'            => 2,
                    'tujuan_langkah'    => 'Eksekusi langkah pemulihan utama dan verifikasi fungsi layanan',
                    'waktu_target'      => $dampak->rto,
                    'aktivitas'         => 'Pelaksanaan Pemulihan & Pengujian Fungsi',
                    'aksi_detail'       => 'Tim pelaksana menjalankan prosedur ' . $strategi->metode_pemulihan . ' serta memeriksa aksesibilitas dan integritas data.',
                    'pic'               => 'Tim Pemulihan Layanan Digital & Operasional',
                    'output_diharapkan' => 'Layanan kembali beroperasi memenuhi target MBCO dan RTO',
                    'waktu_aktual'      => 'Sesuai target RTO (' . $dampak->rto . ')',
                    'kondisi_aktual'    => 'Berhasil diverifikasi dan layanan dinyatakan pulih',
                ],
            ]);

            $ujiCoba->evaluasi()->create([
                'urutan'                => $item['urutan'],
                'kode_referensi_uji'    => $ujiCoba->kode_referensi,
                'hasil_uji_ringkasan'   => $item['hasil_ringkasan'],
                'pembelajaran'          => $item['pembelajaran'],
                'kendala_hambatan'      => $item['kendala'],
                'rekomendasi_perbaikan' => $item['rekomendasi'],
                'jenis_perbaikan'       => 'Penyempurnaan Teknis & Pemutakhiran SOP MKB',
                'penanggung_jawab'      => 'Kabid E-Government & Infrastruktur TIK',
                'target_waktu'          => 'Semester II 2025',
                'status_tindak_lanjut'  => $item['status_evaluasi'],
                'catatan'               => 'Hasil evaluasi digunakan sebagai masukan Continual Improvement pada siklus MKB berikutnya.',
            ]);
        }

        $this->command->info('Demo data MkbKonteks (Formulir 1 s/d 13) created.');

        // 7. Create Konteks & Seluruh Formulir MRP (Manajemen Relasi Pengguna: Form 2, 3a, 3b, 3c)
        $mrpKonteks = MrpKonteks::create([
            'layanan_id'      => $layanan->id,
            'tahun_penilaian' => 2026,
            'created_by'      => $operator->id,
        ]);

        // Form 2: Permintaan Layanan (SR-2026-001 s/d SR-2026-004 sesuai contoh Excel)
        $permintaanData = [
            [
                'id_request'              => 'SR-2026-001',
                'id_pengguna'             => '3517xxxxxxxx0001',
                'waktu_masuk'             => '2026-01-05 09:15:00',
                'cakupan_layanan'         => 'Pengajuan Kartu Keluarga (KK)',
                'email'                   => 'budi@email.com',
                'no_hp'                   => '0812-3456-7890',
                'kanal_masuk'             => 'Website',
                'url_persyaratan'         => 'https://drive.contoh/kk001',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Andi (Operator Disdukcapil)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Verifikasi berkas dan penerbitan KK baru',
                'waktu_update'            => '2026-01-05 14:00:00',
                'catatan'                 => 'Berkas lengkap, KK terbit dan dikirim digital',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '45 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 3 hari kerja',
                'realisasi_penyelesaian'  => '2 hari kerja',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'created_by'              => null,
                'updated_by'              => $operator->id,
            ],
            [
                'id_request'              => 'SR-2026-002',
                'id_pengguna'             => 'NIP-19850712',
                'waktu_masuk'             => '2026-01-06 08:40:00',
                'cakupan_layanan'         => 'Pengajuan Cuti',
                'email'                   => 'sari@asn.go.id',
                'no_hp'                   => '0813-1111-2222',
                'kanal_masuk'             => 'Aplikasi Mobile',
                'url_persyaratan'         => 'https://drive.contoh/cuti002',
                'status'                  => MrpPermintaanLayanan::STATUS_SELESAI,
                'pic'                     => 'Sari (Verifikator BKD)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_RENDAH,
                'tindakan'                => 'Verifikasi dan persetujuan cuti tahunan',
                'waktu_update'            => '2026-01-06 10:00:00',
                'catatan'                 => 'Cuti disetujui atasan langsung',
                'sla_respon'              => '≤ 30 menit',
                'realisasi_respon'        => '20 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 2 hari kerja',
                'realisasi_penyelesaian'  => '1 hari kerja',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'created_by'              => $operator->id,
                'updated_by'              => $operator->id,
            ],
            [
                'id_request'              => 'SR-2026-003',
                'id_pengguna'             => '3517xxxxxxxx0045',
                'waktu_masuk'             => '2026-01-07 10:25:00',
                'cakupan_layanan'         => 'Pengajuan KTP-el',
                'email'                   => 'rina@email.com',
                'no_hp'                   => '0852-9999-1234',
                'kanal_masuk'             => 'Loket MPP',
                'url_persyaratan'         => 'https://drive.contoh/ktp003',
                'status'                  => MrpPermintaanLayanan::STATUS_DIPROSES,
                'pic'                     => 'Andi (Operator Disdukcapil)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_TINGGI,
                'tindakan'                => 'Verifikasi data, menunggu ketersediaan blangko KTP-el',
                'waktu_update'            => '2026-01-08 09:00:00',
                'catatan'                 => 'Stok blangko terbatas, estimasi selesai 2 hari',
                'sla_respon'              => '≤ 1 jam',
                'realisasi_respon'        => '50 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 5 hari kerja',
                'realisasi_penyelesaian'  => 'Dalam proses',
                'pencapaian_penyelesaian' => MrpPermintaanLayanan::PENCAPAIAN_BELUM_TERCAPAI,
                'created_by'              => $operator->id,
                'updated_by'              => $operator->id,
            ],
            [
                'id_request'              => 'SR-2026-004',
                'id_pengguna'             => 'NIP-19900203',
                'waktu_masuk'             => '2026-01-07 13:05:00',
                'cakupan_layanan'         => 'Koreksi Presensi',
                'email'                   => 'dewa@asn.go.id',
                'no_hp'                   => '0857-3333-4444',
                'kanal_masuk'             => 'Aplikasi Mobile',
                'url_persyaratan'         => null,
                'status'                  => MrpPermintaanLayanan::STATUS_DIKEMBALIKAN,
                'pic'                     => 'Sari (Verifikator BKD)',
                'urgensi'                 => MrpPermintaanLayanan::URGENSI_SEDANG,
                'tindakan'                => 'Permintaan dikembalikan, meminta bukti dukung (surat tugas)',
                'waktu_update'            => '2026-01-07 13:40:00',
                'catatan'                 => 'Bukti dukung belum dilampirkan pemohon',
                'sla_respon'              => '≤ 30 menit',
                'realisasi_respon'        => '25 menit',
                'pencapaian_respon'       => MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI,
                'sla_penyelesaian'        => '≤ 1 hari kerja',
                'realisasi_penyelesaian'  => null,
                'pencapaian_penyelesaian' => null,
                'created_by'              => $operator->id,
                'updated_by'              => $operator->id,
            ],
        ];

        foreach ($permintaanData as $row) {
            $mrpKonteks->permintaanLayanan()->create($row);
        }

        // Form 3c: Manajemen Masalah (PRB-2026-001 & PRB-2026-002 sesuai contoh Excel)
        $prb1 = MrpMasalah::create([
            'mrp_konteks_id'              => $mrpKonteks->id,
            'id_masalah'                  => 'PRB-2026-001',
            'diagnosa_akar_masalah'       => 'Kapasitas server presensi tidak mampu menampung lonjakan akses serentak pada jam masuk.',
            'deskripsi_akar_masalah'      => 'Arsitektur aplikasi presensi belum menerapkan penskalaan otomatis (auto-scaling) dan load balancing, sehingga gangguan berulang pada jam puncak (INC-2026-001 dan INC-2026-003).',
            'prioritas'                   => MrpMasalah::PRIORITAS_TINGGI,
            'solusi_sementara'            => 'Penambahan kapasitas server manual dan perpanjangan jendela presensi saat jam sibuk.',
            'solusi_permanen'             => 'Implementasi auto-scaling, load balancer, optimasi basis data, serta pengaturan distribusi jam presensi.',
            'target_waktu_selesai'        => '2026-01-25',
            'status'                      => MrpMasalah::STATUS_DALAM_ANALISIS,
            'apakah_memerlukan_perubahan' => true,
            'deskripsi_perubahan'         => 'Perubahan konfigurasi infrastruktur server presensi (auto-scaling dan load balancing).',
            'created_by'                  => $operator->id,
            'updated_by'                  => $operator->id,
        ]);

        $prb2 = MrpMasalah::create([
            'mrp_konteks_id'              => $mrpKonteks->id,
            'id_masalah'                  => 'PRB-2026-002',
            'diagnosa_akar_masalah'       => 'Kapasitas dan ketersediaan server web Layanan Kependudukan Online tidak memadai saat beban tinggi.',
            'deskripsi_akar_masalah'      => 'Server web layanan kependudukan belum memiliki redundansi/penyeimbang beban, sehingga terjadi kegagalan unggah berkas (INC-2026-002) dan situs tidak dapat diakses (INC-2026-004) saat lonjakan trafik.',
            'prioritas'                   => MrpMasalah::PRIORITAS_TINGGI,
            'solusi_sementara'            => 'Pembersihan storage, restart modul/server, dan pembatasan ukuran unggah sementara.',
            'solusi_permanen'             => 'Peningkatan kapasitas server dan storage, penerapan load balancer, monitoring ketersediaan, serta CDN untuk konten statis.',
            'target_waktu_selesai'        => '2026-01-31',
            'status'                      => MrpMasalah::STATUS_DALAM_ANALISIS,
            'apakah_memerlukan_perubahan' => true,
            'deskripsi_perubahan'         => 'Peningkatan kapasitas dan konfigurasi load balancing infrastruktur layanan kependudukan.',
            'created_by'                  => $operator->id,
            'updated_by'                  => $operator->id,
        ]);

        // Form 3b: Manajemen Insiden (INC-2026-001 s/d INC-2026-004 sesuai contoh Excel)
        $inc1 = MrpInsiden::create([
            'mrp_konteks_id'         => $mrpKonteks->id,
            'mrp_masalah_id'         => $prb1->id,
            'id_insiden'             => 'INC-2026-001',
            'waktu_terdeteksi'       => '2026-01-09 07:52:00',
            'deskripsi_insiden'      => 'Aplikasi presensi gagal memproses presensi masuk pada jam sibuk; dilaporkan oleh beberapa pegawai pada waktu yang sama.',
            'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
            'diagnosa_awal'          => 'Lonjakan beban server melebihi kapasitas pada jam masuk (07.00–08.00).',
            'eskalasi'               => 'Eskalasi ke Tim Infrastruktur Diskominfo',
            'tindakan'               => 'Restart layanan, penambahan kapasitas server sementara, dan pembukaan presensi susulan.',
            'target_waktu_selesai'   => '2026-01-09 12:00:00',
            'status'                 => MrpInsiden::STATUS_SELESAI,
            'waktu_selesai'          => '2026-01-09 11:30:00',
            'realisasi_penyelesaian' => '3 Jam 38 Menit',
            'apakah_berulang'        => true,
            'created_by'             => $operator->id,
            'updated_by'             => $operator->id,
        ]);

        $inc2 = MrpInsiden::create([
            'mrp_konteks_id'         => $mrpKonteks->id,
            'mrp_masalah_id'         => $prb2->id,
            'id_insiden'             => 'INC-2026-002',
            'waktu_terdeteksi'       => '2026-01-12 13:20:00',
            'deskripsi_insiden'      => 'Pemohon gagal mengunggah dokumen persyaratan; proses unggah timeout/ditolak sistem sejak siang hari.',
            'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
            'diagnosa_awal'          => 'Komponen/storage modul unggah berkas bermasalah saat beban tinggi.',
            'eskalasi'               => 'Eskalasi ke Tim IT Disdukcapil dan Diskominfo',
            'tindakan'               => 'Pembersihan storage sementara, restart modul unggah, dan verifikasi ulang berkas terdampak.',
            'target_waktu_selesai'   => '2026-01-12 17:00:00',
            'status'                 => MrpInsiden::STATUS_SELESAI,
            'waktu_selesai'          => '2026-01-12 16:00:00',
            'realisasi_penyelesaian' => '2 Jam 40 Menit',
            'apakah_berulang'        => true,
            'created_by'             => $operator->id,
            'updated_by'             => $operator->id,
        ]);

        $inc3 = MrpInsiden::create([
            'mrp_konteks_id'         => $mrpKonteks->id,
            'mrp_masalah_id'         => $prb1->id,
            'id_insiden'             => 'INC-2026-003',
            'waktu_terdeteksi'       => '2026-01-15 07:50:00',
            'deskripsi_insiden'      => 'Gangguan presensi pada jam masuk terulang kembali, serupa dengan INC-2026-001.',
            'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
            'diagnosa_awal'          => 'Akar masalah kapasitas presensi belum tertangani permanen; auto-scaling belum aktif.',
            'eskalasi'               => 'Eskalasi ke Manajemen Masalah',
            'tindakan'               => 'Mitigasi sementara: presensi manual dan perpanjangan jendela presensi jam masuk.',
            'target_waktu_selesai'   => '2026-01-15 11:00:00',
            'status'                 => MrpInsiden::STATUS_SELESAI,
            'waktu_selesai'          => '2026-01-15 10:30:00',
            'realisasi_penyelesaian' => '2 Jam 40 Menit',
            'apakah_berulang'        => true,
            'created_by'             => $operator->id,
            'updated_by'             => $operator->id,
        ]);

        $inc4 = MrpInsiden::create([
            'mrp_konteks_id'         => $mrpKonteks->id,
            'mrp_masalah_id'         => $prb2->id,
            'id_insiden'             => 'INC-2026-004',
            'waktu_terdeteksi'       => '2026-01-17 10:30:00',
            'deskripsi_insiden'      => 'Situs Layanan Kependudukan Online tidak dapat diakses (error 503) oleh banyak pengguna pada waktu bersamaan.',
            'prioritas'              => MrpInsiden::PRIORITAS_TINGGI,
            'diagnosa_awal'          => 'Server web layanan kependudukan kelebihan beban dan belum memiliki redundansi.',
            'eskalasi'               => 'Eskalasi ke Manajemen Masalah',
            'tindakan'               => 'Restart server web, pengalihan trafik sementara, dan pemantauan ketersediaan situs.',
            'target_waktu_selesai'   => '2026-01-17 13:00:00',
            'status'                 => MrpInsiden::STATUS_SELESAI,
            'waktu_selesai'          => '2026-01-17 12:30:00',
            'realisasi_penyelesaian' => '2 Jam 00 Menit',
            'apakah_berulang'        => true,
            'created_by'             => $operator->id,
            'updated_by'             => $operator->id,
        ]);

        // Form 3a: Kueri (Q-2026-001 s/d Q-2026-013 sesuai contoh Excel)
        $kueriData = [
            [
                'id_kueri'               => 'Q-2026-001',
                'waktu_masuk'            => '2026-01-05 09:10:00',
                'cakupan_layanan'        => 'Pengajuan KTP-el',
                'id_pengguna'            => '3517xxxxxxxx0045',
                'email'                  => 'rina@email.com',
                'no_hp'                  => '0852-9999-1234',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Pertanyaan status pengajuan KTP-el',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Pemohon menanyakan estimasi waktu penyelesaian KTP-el yang diajukan daring.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Service Desk Disdukcapil',
                'respon'                 => 'Dijelaskan estimasi 3–5 hari kerja sesuai SLA dan cara memeriksa status permohonan.',
                'waktu_update'           => '2026-01-05 17:10:00',
                'waktu_selesai'          => '2026-01-05 17:10:00',
                'realisasi_penyelesaian' => '8 Jam 00 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2026-002',
                'waktu_masuk'            => '2026-01-09 07:52:00',
                'cakupan_layanan'        => 'Presensi Masuk dan Pulang',
                'id_pengguna'            => 'NIP-19850712',
                'email'                  => 'sari@asn.go.id',
                'no_hp'                  => '0813-1111-2222',
                'kanal_masuk'            => 'Aplikasi Mobile',
                'judul'                  => 'Tidak bisa presensi masuk pagi ini',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Aplikasi gagal memproses presensi masuk; muncul pesan error saat menekan tombol presensi.',
                'bukti_tambahan'         => 'Tangkapan layar error',
                'url_bukti'              => 'https://drive.contoh/err-presensi-a',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT BKD',
                'respon'                 => 'Dikonfirmasi gangguan server jam sibuk; ditindaklanjuti sebagai insiden INC-2026-001.',
                'waktu_update'           => '2026-01-09 08:05:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc1->id,
            ],
            [
                'id_kueri'               => 'Q-2026-003',
                'waktu_masuk'            => '2026-01-09 07:58:00',
                'cakupan_layanan'        => 'Presensi Masuk dan Pulang',
                'id_pengguna'            => 'NIP-19900203',
                'email'                  => 'dewa@asn.go.id',
                'no_hp'                  => '0857-3333-4444',
                'kanal_masuk'            => 'Aplikasi Mobile',
                'judul'                  => 'Aplikasi presensi error saat jam masuk',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Melaporkan beberapa rekan satu unit juga gagal presensi pada waktu yang bersamaan.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.contoh/err-presensi-b',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT BKD',
                'respon'                 => 'Dikaitkan dengan gangguan yang sama; digabung ke insiden INC-2026-001.',
                'waktu_update'           => '2026-01-09 08:05:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc1->id,
            ],
            [
                'id_kueri'               => 'Q-2026-004',
                'waktu_masuk'            => '2026-01-10 09:00:00',
                'cakupan_layanan'        => 'Layanan Pindah Datang',
                'id_pengguna'            => '3517xxxxxxxx0102',
                'email'                  => 'agus@email.com',
                'no_hp'                  => '0811-5555-6677',
                'kanal_masuk'            => 'WhatsApp',
                'judul'                  => 'Saran notifikasi WhatsApp status permohonan',
                'jenis'                  => MrpKueri::JENIS_MASUKAN,
                'deskripsi'              => 'Usulan agar status permohonan dikirim otomatis melalui WhatsApp.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Pemilik Layanan (Service Owner)',
                'respon'                 => 'Masukan dicatat sebagai bahan evaluasi pengembangan fitur layanan.',
                'waktu_update'           => '2026-01-11 09:30:00',
                'waktu_selesai'          => '2026-01-11 09:30:00',
                'realisasi_penyelesaian' => '24 Jam 30 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2026-005',
                'waktu_masuk'            => '2026-01-10 10:15:00',
                'cakupan_layanan'        => 'Penerbitan Akta Kelahiran',
                'id_pengguna'            => '3517xxxxxxxx0210',
                'email'                  => 'maya@email.com',
                'no_hp'                  => '0813-7777-8888',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Persyaratan pengajuan akta kelahiran',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Menanyakan dokumen apa saja yang perlu diunggah untuk pengajuan akta kelahiran.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Service Desk Disdukcapil',
                'respon'                 => 'Diberikan daftar persyaratan dan tautan panduan unggah berkas.',
                'waktu_update'           => '2026-01-11 10:00:00',
                'waktu_selesai'          => '2026-01-11 10:00:00',
                'realisasi_penyelesaian' => '23 Jam 45 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2026-006',
                'waktu_masuk'            => '2026-01-12 13:20:00',
                'cakupan_layanan'        => 'Pengajuan Kartu Keluarga (KK)',
                'id_pengguna'            => '3517xxxxxxxx0311',
                'email'                  => 'hadi@email.com',
                'no_hp'                  => '0812-2222-3333',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Gagal mengunggah berkas KK',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Proses unggah dokumen selalu gagal/timeout sejak siang hari.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.contoh/err-upload-a',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT Disdukcapil',
                'respon'                 => 'Terkonfirmasi kendala unggah berkas; ditindaklanjuti sebagai insiden INC-2026-002.',
                'waktu_update'           => '2026-01-12 13:45:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc2->id,
            ],
            [
                'id_kueri'               => 'Q-2026-007',
                'waktu_masuk'            => '2026-01-12 14:05:00',
                'cakupan_layanan'        => 'Penerbitan Akta Kematian',
                'id_pengguna'            => '3517xxxxxxxx0356',
                'email'                  => 'yuni@email.com',
                'no_hp'                  => '0852-4444-5555',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Dokumen tidak bisa diunggah',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Melaporkan unggahan berkas akta tidak berhasil; sistem menolak file.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.contoh/err-upload-b',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT Disdukcapil',
                'respon'                 => 'Dikaitkan dengan gangguan unggah yang sama; digabung ke INC-2026-002.',
                'waktu_update'           => '2026-01-12 14:20:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc2->id,
            ],
            [
                'id_kueri'               => 'Q-2026-008',
                'waktu_masuk'            => '2026-01-15 07:50:00',
                'cakupan_layanan'        => 'Presensi Masuk dan Pulang',
                'id_pengguna'            => 'NIP-19880506',
                'email'                  => 'tono@asn.go.id',
                'no_hp'                  => '0857-6666-7777',
                'kanal_masuk'            => 'Aplikasi Mobile',
                'judul'                  => 'Presensi kembali gagal saat jam masuk',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Gangguan presensi terulang lagi pada jam masuk, sama seperti pekan sebelumnya.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.contoh/err-presensi-c',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT BKD',
                'respon'                 => 'Dikonfirmasi insiden berulang; ditindaklanjuti sebagai INC-2026-003.',
                'waktu_update'           => '2026-01-15 08:00:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc3->id,
            ],
            [
                'id_kueri'               => 'Q-2026-009',
                'waktu_masuk'            => '2026-01-15 07:55:00',
                'cakupan_layanan'        => 'Presensi Masuk dan Pulang',
                'id_pengguna'            => 'NIP-19920811',
                'email'                  => 'wati@asn.go.id',
                'no_hp'                  => '0813-8888-9999',
                'kanal_masuk'            => 'Aplikasi Mobile',
                'judul'                  => 'Tidak bisa absen masuk',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Melaporkan gagal presensi pada jam yang sama dengan rekan lain.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.contoh/err-presensi-d',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT BKD',
                'respon'                 => 'Digabung ke insiden berulang INC-2026-003.',
                'waktu_update'           => '2026-01-15 08:00:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc3->id,
            ],
            [
                'id_kueri'               => 'Q-2026-010',
                'waktu_masuk'            => '2026-01-16 11:00:00',
                'cakupan_layanan'        => 'Presensi Masuk dan Pulang',
                'id_pengguna'            => 'NIP-19870923',
                'email'                  => 'bayu@asn.go.id',
                'no_hp'                  => '0811-1010-2020',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Usulan presensi pengenalan wajah',
                'jenis'                  => MrpKueri::JENIS_MASUKAN,
                'deskripsi'              => 'Mengusulkan penambahan metode presensi face recognition untuk mempercepat proses.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Pemilik Layanan (Service Owner)',
                'respon'                 => 'Usulan dicatat untuk kajian pengembangan fitur.',
                'waktu_update'           => '2026-01-17 09:00:00',
                'waktu_selesai'          => '2026-01-17 09:00:00',
                'realisasi_penyelesaian' => '22 Jam 00 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
            [
                'id_kueri'               => 'Q-2026-011',
                'waktu_masuk'            => '2026-01-17 10:30:00',
                'cakupan_layanan'        => 'Pengajuan KTP-el',
                'id_pengguna'            => '3517xxxxxxxx0410',
                'email'                  => 'sinta@email.com',
                'no_hp'                  => '0852-1212-3434',
                'kanal_masuk'            => 'Website',
                'judul'                  => 'Website kependudukan tidak bisa diakses',
                'jenis'                  => MrpKueri::JENIS_KELUHAN,
                'deskripsi'              => 'Saat akan mengajukan KTP-el, situs layanan kependudukan menampilkan error dan tidak dapat dibuka.',
                'bukti_tambahan'         => 'Tangkapan layar error 503',
                'url_bukti'              => 'https://drive.contoh/err-web-a',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT Disdukcapil',
                'respon'                 => 'Terkonfirmasi gangguan akses situs; ditindaklanjuti sebagai INC-2026-004.',
                'waktu_update'           => '2026-01-17 11:00:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc4->id,
            ],
            [
                'id_kueri'               => 'Q-2026-012',
                'waktu_masuk'            => '2026-01-17 10:45:00',
                'cakupan_layanan'        => 'Pengajuan KTP-el',
                'id_pengguna'            => '3517xxxxxxxx0455',
                'email'                  => 'eka@email.com',
                'no_hp'                  => '0813-5656-7878',
                'kanal_masuk'            => 'WhatsApp',
                'judul'                  => 'Layanan kependudukan error saat diakses',
                'jenis'                  => MrpKueri::JENIS_PELAPORAN,
                'deskripsi'              => 'Melaporkan banyak warga tidak dapat membuka situs layanan kependudukan pada waktu bersamaan.',
                'bukti_tambahan'         => 'Tangkapan layar',
                'url_bukti'              => 'https://drive.contoh/err-web-b',
                'urgensi'                => MrpKueri::URGENSI_TINGGI,
                'status'                 => MrpKueri::STATUS_DIPROSES,
                'pic'                    => 'Tim IT Disdukcapil',
                'respon'                 => 'Digabung ke insiden gangguan akses INC-2026-004.',
                'waktu_update'           => '2026-01-17 11:00:00',
                'waktu_selesai'          => null,
                'realisasi_penyelesaian' => null,
                'apakah_insiden'         => true,
                'mrp_insiden_id'         => $inc4->id,
            ],
            [
                'id_kueri'               => 'Q-2026-013',
                'waktu_masuk'            => '2026-01-18 09:20:00',
                'cakupan_layanan'        => 'Koreksi Presensi',
                'id_pengguna'            => 'NIP-19910304',
                'email'                  => 'lina@asn.go.id',
                'no_hp'                  => '0857-2323-4545',
                'kanal_masuk'            => 'Aplikasi Mobile',
                'judul'                  => 'Cara koreksi presensi yang salah',
                'jenis'                  => MrpKueri::JENIS_PERTANYAAN,
                'deskripsi'              => 'Menanyakan prosedur mengajukan koreksi presensi yang terlanjur salah tercatat.',
                'bukti_tambahan'         => 'Tidak ada',
                'url_bukti'              => null,
                'urgensi'                => MrpKueri::URGENSI_RENDAH,
                'status'                 => MrpKueri::STATUS_SELESAI,
                'pic'                    => 'Service Desk BKD',
                'respon'                 => 'Diberikan panduan langkah koreksi presensi dan bukti yang diperlukan.',
                'waktu_update'           => '2026-01-18 13:40:00',
                'waktu_selesai'          => '2026-01-18 13:40:00',
                'realisasi_penyelesaian' => '4 Jam 20 Menit',
                'apakah_insiden'         => false,
                'mrp_insiden_id'         => null,
            ],
        ];

        foreach ($kueriData as $row) {
            $mrpKonteks->kueri()->create(array_merge($row, [
                'updated_by' => $operator->id,
            ]));
        }

        $this->command->info('Demo data MrpKonteks (Form 2, 3a, 3b, 3c) created.');
    }
}
