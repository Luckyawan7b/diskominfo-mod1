<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\MkbAksesTik;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbEvaluasi;
use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\MkbRencanaKomunikasi;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\MkbUjiCoba;
use App\Models\MkbUjiCobaLangkah;
use App\Models\MrLayananDigital;
use App\Models\RefKriteriaBia;
use App\Models\User;
use App\Services\MkbKritikalitasCalculator;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

class DemoMkbSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = DemoDataSeeder::TAHUN_DEMO;
        $calculator = app(MkbKritikalitasCalculator::class);

        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opBappeda = User::where('email', DemoDataSeeder::EMAIL_BAPPEDA)->firstOrFail();
        $opDinkes = User::where('email', DemoDataSeeder::EMAIL_DINKES)->firstOrFail();

        $l1 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA)->firstOrFail();
        $l3 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING)->firstOrFail();
        $l5 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DINKES_SIMPUS)->firstOrFail();

        $mrDigitalL1 = MrLayananDigital::whereHas('risiko', fn ($q) => $q->where('kode_risiko', 'RSK-SD-001'))->first();
        $mrDigitalL3 = MrLayananDigital::whereHas('risiko', fn ($q) => $q->where('kode_risiko', 'RSK-EP-001'))->first();

        // ── 1. L1: Portal Satu Data Daerah (8/8 Lengkap — Kesimpulan DRP 70.28%) ──
        $this->seedMkbL1Drp($calculator, $tahun, $l1, $opDiskominfo, $mrDigitalL1);

        // ── 2. L3: e-Planning & Musrenbang (8/8 Lengkap — Kesimpulan BCP ~55.56%) ──
        $this->seedMkbL3Bcp($calculator, $tahun, $l3, $opBappeda, $mrDigitalL3);

        // ── 3. L5: SIMPUS Dinkes (4/8 Sebagian: F1–F8 terisi, tanpa BIA/UjiCoba/Evaluasi) ──
        $this->seedMkbL5Sebagian($tahun, $l5, $opDinkes);

        $this->command?->info('DemoMkbSeeder: MKB tahun 2025 untuk L1 (8/8 DRP), L3 (8/8 BCP), L5 (4/8 Sebagian) selesai.');
    }

    private function seedMkbL1Drp(
        MkbKritikalitasCalculator $calculator,
        int $tahun,
        Layanan $layanan,
        User $owner,
        ?MrLayananDigital $mrLayananDigital
    ): void {
        $mkbKonteks = MkbKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            [
                'mr_layanan_digital_id'       => $mrLayananDigital?->id,
                'nama_instansi'               => $owner->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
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
                'created_by'                  => $owner->id,
            ]
        );

        $timRows = [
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
            [
                'jenis_tim'              => MkbTim::JENIS_TANGGAP_INSIDEN,
                'urutan'                 => 1,
                'nama'                   => 'Ketua Tim CSIRT / Keamanan Informasi',
                'jabatan_tanggung_jawab' => 'Koordinator Tanggap Insiden Siber & Gangguan Layanan',
                'wewenang'               => 'Melakukan triase insiden, isolasi sistem terdampak, dan eskalasi pengaktifan BCP/DRP',
                'uraian_tugas'           => 'Menerima laporan gangguan, menganalisis tingkat keparahan insiden dalam 15 menit pertama, dan mengaktifkan tim pemulihan.',
            ],
            [
                'jenis_tim'              => MkbTim::JENIS_PEMULIHAN_LAYANAN,
                'urutan'                 => 1,
                'nama'                   => 'Koordinator Infrastruktur & Database',
                'jabatan_tanggung_jawab' => 'Ketua Tim Pemulihan Teknis (DRP)',
                'wewenang'               => 'Mengeksekusi failover ke DRC, restorasi backup database, dan konfigurasi ulang jaringan/DNS',
                'uraian_tugas'           => 'Memastikan sistem aplikasi dan database pulih sesuai target RTO dan RPO serta memvalidasi integritas data.',
            ],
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
            MkbTim::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'jenis_tim' => $row['jenis_tim'], 'urutan' => $row['urutan']],
                $row
            );
        }

        $komRows = [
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
        ];
        foreach ($komRows as $row) {
            MkbRencanaKomunikasi::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => $row['urutan']],
                $row
            );
        }

        $kontakRows = [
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
        ];
        foreach ($kontakRows as $row) {
            MkbKontak::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'jenis_kontak' => $row['jenis_kontak'], 'urutan' => $row['urutan']],
                $row
            );
        }

        $sdRows = [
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
        ];
        foreach ($sdRows as $row) {
            MkbSumberDaya::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'kategori' => $row['kategori'], 'urutan' => $row['urutan']],
                $row
            );
        }

        $aksesRows = [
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
        ];
        foreach ($aksesRows as $row) {
            MkbAksesTik::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => $row['urutan']],
                $row
            );
        }

        // Formulir 9: BIA 1.0 (Simulasi DRP 101.20 / 144 = 70.28% -> DRP)
        $kritikalitas = MkbKritikalitas::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id],
            [
                'nama_layanan_tik'  => $layanan->nama_layanan,
                'instansi'          => $mkbKonteks->nama_instansi,
                'layanan_pendukung' => 'API Gateway SPLP, Database Sektoral, Layanan TTE BSrE',
            ]
        );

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

        $this->simpanDetailKritikalitas($calculator, $kritikalitas, $pilihanSimulasiDrp);

        $skenarioData = [
            [
                'urutan'                   => 1,
                'potensi_insiden'          => 'Gangguan layanan pengajuan/verifikasi online akibat lonjakan trafik atau error modul aplikasi utama',
                'modul_terkait'            => 'Modul Portal Pengajuan & Verifikasi Layanan',
                'mtpd'                     => '24 Jam',
                'rto'                      => '4 Jam',
                'rpo'                      => '2 Jam',
                'mbco'                     => 'Minimal 70% permohonan prioritas tetap dapat diterima dan diverifikasi',
                'kategori_dampak'          => 'Tinggi',
                'prioritas_pemulihan'      => 2,
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1'               => 'Mengaktifkan penerimaan permohonan melalui formulir terstandar/helpdesk terkelola dan pencatatan antrean terkontrol.',
                'skenario_2'               => 'Menjalankan instance aplikasi cadangan dan membatasi fitur non-esensial (throttling).',
                'skenario_3'               => 'Sinkronisasi dan input ulang transaksi sementara ke sistem utama setelah modul pulih.',
                'jenis_kejadian'           => 'Gangguan Operasional Modul Pengajuan & Verifikasi',
                'metode_pemulihan'         => 'Pengalihan Prosedur Layanan Alternatif Terkontrol (Workaround BCP)',
                'langkah_pemulihan'        => "Skenario 1:\n1. Pengumuman pengalihan kanal pengajuan sementara.\n2. Penerimaan berkas via kanal resmi terstandar.\nSkenario 2:\n1. Verifikasi manual berbasis checklist oleh petugas operasional.\nSkenario 3:\n1. Rekonsiliasi dan unggah data transaksi darurat ke sistem utama.",
                'kode_uji'                 => 'UCB-BCP-01',
                'judul_uji'                => 'Simulasi Pengalihan Operasional Penerimaan & Verifikasi Layanan (BCP)',
                'jenis_uji'                => 'Simulasi Operasional BCP',
                'tanggal_uji'              => '2025-05-12',
                'hasil_ringkasan'          => 'Prosedur penerimaan alternatif berjalan dalam 25 menit, namun rekapitulasi berkas ke sistem utama membutuhkan template baku.',
                'pembelajaran'             => 'Diperlukan format spreadsheet standar yang siap diimpor langsung (bulk import) saat sistem utama kembali normal.',
                'kendala'                  => 'Sebagian petugas loket belum terbiasa dengan penomoran registrasi darurat.',
                'rekomendasi'              => 'Menyediakan fitur bulk-import CSV pada aplikasi dan panduan cepat (quick guide) 1 halaman bagi petugas.',
                'status_evaluasi'          => 'Selesai',
            ],
            [
                'urutan'                   => 2,
                'potensi_insiden'          => 'Gangguan layanan Tanda Tangan Elektronik (TTE) eksternal sehingga dokumen output tidak dapat ditandatangani secara elektronik',
                'modul_terkait'            => 'Modul Penandatanganan & Penerbitan Dokumen Output',
                'mtpd'                     => '24 Jam',
                'rto'                      => '6 Jam',
                'rpo'                      => '1 Jam',
                'mbco'                     => 'Dokumen mendesak tetap dapat diterbitkan melalui mekanisme antrean TTE / otorisasi kontinjensi resmi',
                'kategori_dampak'          => 'Tinggi',
                'prioritas_pemulihan'      => 3,
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1'               => 'Mengaktifkan antrean penandatanganan otomatis (signing queue) dan notifikasi status kepada pemohon.',
                'skenario_2'               => 'Menggunakan mekanisme pengesahan kontinjensi resmi sesuai SOP bagi dokumen berbatas waktu hukum.',
                'skenario_3'               => 'Memproses batch signing otomatis segera setelah koneksi API TTE kembali normal.',
                'jenis_kejadian'           => 'Kegagalan Integrasi Layanan TTE Pihak Ketiga',
                'metode_pemulihan'         => 'Mekanisme Antrean TTE (Deferred Signing Queue) & Prosedur Pengesahan Kontinjensi',
                'langkah_pemulihan'        => "Skenario 1:\n1. Pengalihan status dokumen ke antrean tunggu TTE.\nSkenario 2:\n1. Penerbitan surat keterangan sementara ber-QR validasi untuk layanan kritis.\nSkenario 3:\n1. Eksekusi batch TTE otomatis saat endpoint BSrE pulih.",
                'kode_uji'                 => 'UCB-BCP-02',
                'judul_uji'                => 'Simulasi Kontinjensi Gangguan Layanan TTE & Batch Re-Signing (BCP)',
                'jenis_uji'                => 'Tabletop & Simulasi Operasional BCP',
                'tanggal_uji'              => '2025-05-19',
                'hasil_ringkasan'          => 'Antrean dokumen berfungsi baik dan proses batch signing berhasil memproses seluruh dokumen tertunda tanpa gagal.',
                'pembelajaran'             => 'Pemberitahuan otomatis kepada pengguna sangat membantu mengurangi tiket keluhan di helpdesk.',
                'kendala'                  => 'Timeout default koneksi API TTE terlalu lama (60 detik) sehingga memperlambat respon halaman.',
                'rekomendasi'              => 'Menurunkan timeout API TTE menjadi 10 detik disertai circuit-breaker otomatis ke mode antrean.',
                'status_evaluasi'          => 'Selesai',
            ],
            [
                'urutan'                   => 3,
                'potensi_insiden'          => 'Kegagalan total server aplikasi utama di Pusat Data akibat kerusakan perangkat keras atau gangguan kelistrikan',
                'modul_terkait'            => 'Seluruh Modul Aplikasi & API Gateway',
                'mtpd'                     => '12 Jam',
                'rto'                      => '2 Jam',
                'rpo'                      => '1 Jam',
                'mbco'                     => '100% layanan inti dapat diakses kembali melalui infrastruktur cadangan (DRC)',
                'kategori_dampak'          => 'Sangat Tinggi',
                'prioritas_pemulihan'      => 1,
                'kategori_keberlangsungan' => 'DRP',
                'skenario_1'               => 'Menayangkan halaman status pemeliharaan darurat dan mengaktifkan tim pemulihan DRP.',
                'skenario_2'               => 'Melakukan failover trafik DNS/Load Balancer ke cluster aplikasi pada Disaster Recovery Center (DRC).',
                'skenario_3'               => 'Melakukan failback terencana ke Pusat Data utama di luar jam sibuk setelah perangkat utama selesai diperbaiki.',
                'jenis_kejadian'           => 'Kegagalan Infrastruktur Server Aplikasi Utama (Data Center Outage)',
                'metode_pemulihan'         => 'Failover Infrastruktur Aplikasi ke Disaster Recovery Center (DRC)',
                'langkah_pemulihan'        => "Skenario 1:\n1. Verifikasi kegagalan server utama oleh NOC.\nSkenario 2:\n1. Aktivasi container/VM aplikasi di DRC.\n2. Pengalihan routing DNS/Load Balancer ke DRC.\n3. Smoke test seluruh endpoint utama.\nSkenario 3:\n1. Sinkronisasi data dan failback ke DC utama.",
                'kode_uji'                 => 'UCB-DRP-01',
                'judul_uji'                => 'Uji Coba Failover Server Aplikasi Utama ke Environment DRC (DRP)',
                'jenis_uji'                => 'Simulasi Teknis Failover DRP',
                'tanggal_uji'              => '2025-06-02',
                'hasil_ringkasan'          => 'Failover aplikasi ke DRC berhasil diselesaikan dalam waktu 85 menit (di bawah target RTO 2 jam).',
                'pembelajaran'             => 'Otomatisasi deployment melalui script Ansible/Docker mempercepat pengaktifan worker di sisi DRC.',
                'kendala'                  => 'Terdapat 1 environment variable sertifikat SSL yang belum tersinkron otomatis di node DRC.',
                'rekomendasi'              => 'Menyimpan konfigurasi rahasia pada manajemen secret terpusat yang tersinkronisasi antara DC dan DRC.',
                'status_evaluasi'          => 'Dalam Proses',
            ],
        ];

        $this->simpanSkenarioDampakUjiEvaluasi($mkbKonteks, $skenarioData, 'Kabid E-Government & Infrastruktur TIK');
    }

    private function seedMkbL3Bcp(
        MkbKritikalitasCalculator $calculator,
        int $tahun,
        Layanan $layanan,
        User $owner,
        ?MrLayananDigital $mrLayananDigital
    ): void {
        $mkbKonteks = MkbKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            [
                'mr_layanan_digital_id'       => $mrLayananDigital?->id,
                'nama_instansi'               => $owner->nama_dinas ?? 'Badan Perencanaan Pembangunan Daerah',
                'id_layanan_prioritas'        => 'LDP-BAPPEDA-001',
                'nama_layanan_prioritas'      => $layanan->nama_layanan,
                'deskripsi_layanan'           => 'Layanan penghimpunan usulan Musrenbang dari tingkat kecamatan hingga verifikasi RKPD lintas perangkat daerah.',
                'ruang_lingkup_layanan'       => 'Modul pengajuan usulan masyarakat, verifikasi berjenjang kecamatan/OPD, serta ekspor matriks usulan ke SIPD-RI.',
                'jenis_layanan'               => 'Administrasi Pemerintahan',
                'kategori_layanan'            => 'Kritis',
                'pengguna_utama'              => 'Internal Pemda / OPD Lain',
                'jumlah_pengguna'             => '24 Kecamatan, 38 OPD, dan masyarakat peserta Musrenbang',
                'target_ola'                  => 'Ketersediaan sistem >= 99% selama musim Musrenbang, RTO <= 8 jam, RPO <= 4 jam.',
                'keterkaitan_ekosistem_pemdi' => 'Ya',
                'ekosistem_pemdi'             => 'Ekosistem Perencanaan & Penganggaran Pemerintah Daerah (SIPD-RI)',
                'deskripsi_ekosistem_pemdi'   => 'Terhubung dengan SIPD-RI Kemendagri dan Portal Satu Data Daerah untuk referensi indikator pembangunan.',
                'created_by'                  => $owner->id,
            ]
        );

        $timRows = [
            [
                'jenis_tim'              => MkbTim::JENIS_TIM_MKB,
                'urutan'                 => 1,
                'nama'                   => 'Kepala Bappeda',
                'jabatan_tanggung_jawab' => 'Penanggung Jawab MKB Perencanaan Daerah',
                'wewenang'               => 'Menyetujui perpanjangan jadwal input dan prosedur kontinjensi Musrenbang',
                'uraian_tugas'           => 'Mengambil keputusan strategis jika terjadi gangguan sistem selama tahapan wajib RKPD.',
            ],
            [
                'jenis_tim'              => MkbTim::JENIS_TANGGAP_INSIDEN,
                'urutan'                 => 1,
                'nama'                   => 'Koordinator Data & Informasi Perencanaan',
                'jabatan_tanggung_jawab' => 'Ketua Tim Tanggap Insiden e-Planning',
                'wewenang'               => 'Melakukan triase keluhan massal operator kecamatan dan berkoordinasi dengan NOC Diskominfo',
                'uraian_tugas'           => 'Memastikan gangguan terdeteksi maksimal 30 menit dan menerbitkan pengumuman resmi.',
            ],
            [
                'jenis_tim'              => MkbTim::JENIS_PEMULIHAN_LAYANAN,
                'urutan'                 => 1,
                'nama'                   => 'Tim Teknis Pengembangan & Database Bappeda',
                'jabatan_tanggung_jawab' => 'Pelaksana Pemulihan Aplikasi e-Planning',
                'wewenang'               => 'Mengaktifkan instance cadangan dan melakukan rekonsiliasi usulan',
                'uraian_tugas'           => 'Memulihkan akses portal Musrenbang dalam batas RTO 8 jam.',
            ],
            [
                'jenis_tim'              => MkbTim::JENIS_OPERASIONAL,
                'urutan'                 => 1,
                'nama'                   => 'Tim Desk Verifikasi Kecamatan & Forum OPD',
                'jabatan_tanggung_jawab' => 'Pelaksana Operasional Workaround Musrenbang',
                'wewenang'               => 'Menerima berita acara usulan terstandar (format offline) saat gangguan puncak',
                'uraian_tugas'           => 'Mengumpulkan template excel usulan kecamatan dan mengunggah batch setelah aplikasi pulih.',
            ],
        ];
        foreach ($timRows as $row) {
            MkbTim::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'jenis_tim' => $row['jenis_tim'], 'urutan' => $row['urutan']],
                $row
            );
        }

        MkbRencanaKomunikasi::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => 1],
            [
                'informasi_disampaikan' => 'Pemberitahuan gangguan server Musrenbang dan tautan pengunggahan berkas cadangan',
                'kategori_komunikasi'   => 'Internal & Mitra',
                'pengirim'              => 'Sekretariat Bappeda',
                'penerima'              => 'Seluruh Camat, Operator Kecamatan, dan Kasubbag Perencanaan OPD',
                'media_komunikasi'      => 'e-Office & WhatsApp Group Forum Perencana',
                'waktu_frekuensi'       => 'Maksimal 30 menit setelah aktivasi BCP',
                'aktivitas'             => 'Distribusi template excel usulan darurat dan kanal unggah cadangan',
                'tujuan'                => 'Menjamin tidak ada usulan prioritas wilayah yang gugur akibat gangguan sistem',
            ]
        );

        MkbKontak::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'jenis_kontak' => MkbKontak::JENIS_INTERNAL, 'urutan' => 1],
            [
                'nama'       => 'Dewi Anggraini, S.E., M.M.',
                'jabatan'    => 'Kepala Bidang PPEP Bappeda',
                'organisasi' => 'Bappeda Daerah',
                'alamat'     => 'Jl. Pembangunan No. 4, Gedung Bappeda Lt. 2',
                'telepon'    => '0813-4567-8902',
                'email'      => 'kabid.ppep@bappeda.test',
            ]
        );

        MkbSumberDaya::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'kategori' => MkbSumberDaya::KATEGORI_TIK, 'urutan' => 1],
            [
                'nama_sumber_daya'  => 'Server Aplikasi e-Planning & Repositori Template Offline',
                'kuantitas'         => '1 Cluster Web + 1 Storage Cadangan',
                'sumber_penyedia'   => 'Pusat Data Diskominfo & Bappeda',
                'strategi_mitigasi' => 'Auto-scaling worker saat jadwal puncak Musrenbang dan backup database tiap 4 jam.',
            ]
        );

        MkbAksesTik::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => 1],
            [
                'sistem_tik' => 'Aplikasi e-Planning & Database Usulan Musrenbang',
                'tipe_akses' => 'Database & Bulk Import Administrator',
                'komentar'   => 'Digunakan untuk mengimpor rekapitulasi usulan offline dari kecamatan pasca pemulihan.',
            ]
        );

        // BIA 1.0 profil sedang -> 80.00 / 144 = 55.56% -> BCP
        $kritikalitas = MkbKritikalitas::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id],
            [
                'nama_layanan_tik'  => $layanan->nama_layanan,
                'instansi'          => $mkbKonteks->nama_instansi,
                'layanan_pendukung' => 'SIPD-RI Kemendagri, Portal Satu Data Daerah',
            ]
        );

        $pilihanBcp = [
            1  => ['pilihan' => '8<t≤16',  'skor' => 60],
            2  => ['pilihan' => '8<t≤16',  'skor' => 60],
            3  => ['pilihan' => '8<t≤16',  'skor' => 60],
            4  => ['pilihan' => '8<t≤16',  'skor' => 60],
            5  => ['pilihan' => '8<t≤16',  'skor' => 60],
            6  => ['pilihan' => '8<t≤16',  'skor' => 60],
            7  => ['pilihan' => '16<t≤24', 'skor' => 40],
            8  => ['pilihan' => '16<t≤24', 'skor' => 40],
            9  => ['pilihan' => '16<t≤24', 'skor' => 40],
            10 => ['pilihan' => '16<t≤24', 'skor' => 40],
            11 => ['pilihan' => '16<t≤24', 'skor' => 40],
            12 => ['pilihan' => '16<t≤24', 'skor' => 40],
            13 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            14 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            15 => ['pilihan' => 'Tinggi / Sering', 'skor' => 100],
            16 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            17 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            18 => ['pilihan' => 'Sedang / Kadang', 'skor' => 60],
            19 => ['pilihan' => 'Rendah / Jarang', 'skor' => 20],
            20 => ['pilihan' => 'Rendah / Jarang', 'skor' => 20],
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
        $this->simpanDetailKritikalitas($calculator, $kritikalitas, $pilihanBcp);

        $skenarioBappeda = [
            [
                'urutan'                   => 1,
                'potensi_insiden'          => 'Beban trafik puncak menjelang batas akhir Musrenbang menghambat pengunggahan usulan kecamatan',
                'modul_terkait'            => 'Modul Input & Verifikasi Usulan Musrenbang',
                'mtpd'                     => '48 Jam',
                'rto'                      => '8 Jam',
                'rpo'                      => '4 Jam',
                'mbco'                     => 'Seluruh berita acara dan usulan prioritas 24 kecamatan tetap tercatat sah sebelum Forum OPD',
                'kategori_dampak'          => 'Tinggi',
                'prioritas_pemulihan'      => 1,
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1'               => 'Membuka formulir pengumpulan usulan offline terstandar per kecamatan melalui kanal cadangan.',
                'skenario_2'               => 'Menjadwalkan ulang slot sinkronisasi per zona kecamatan untuk mengurangi beban bersamaan.',
                'skenario_3'               => 'Melakukan bulk import spreadsheet usulan tervalidasi ke database e-Planning.',
                'jenis_kejadian'           => 'Kepadatan Trafik Puncak Musrenbang',
                'metode_pemulihan'         => 'Penerimaan Berkas Terjadwal & Bulk Import Offline (BCP)',
                'langkah_pemulihan'        => "Skenario 1:\n1. Pengiriman template spreadsheet usulan baku ke 24 kecamatan.\nSkenario 2:\n1. Penjadwalan unggah bertahap per 6 kecamatan.\nSkenario 3:\n1. Verifikasi checksum dan bulk import ke tabel usulan RKPD.",
                'kode_uji'                 => 'UCB-BAPPEDA-01',
                'judul_uji'                => 'Simulasi Penerimaan Usulan Musrenbang Moda Alternatif (BCP)',
                'jenis_uji'                => 'Simulasi Operasional BCP',
                'tanggal_uji'              => '2025-07-10',
                'hasil_ringkasan'          => 'Pengumpulan format spreadsheet dari 24 kecamatan dan proses bulk import selesai dalam 3 jam.',
                'pembelajaran'             => 'Validasi kode rekening langsung di template Excel mengurangi error impor hingga 90%.',
                'kendala'                  => 'Terdapat 2 kecamatan yang masih memakai format kamus usulan tahun sebelumnya.',
                'rekomendasi'              => 'Menambahkan macro/validasi versi template pada header spreadsheet Musrenbang.',
                'status_evaluasi'          => 'Selesai',
            ],
            [
                'urutan'                   => 2,
                'potensi_insiden'          => 'Gangguan konektivitas API ke SIPD-RI saat jadwal finalisasi rancangan RKPD',
                'modul_terkait'            => 'Modul Ekspor & Sinkronisasi SIPD-RI',
                'mtpd'                     => '48 Jam',
                'rto'                      => '12 Jam',
                'rpo'                      => '4 Jam',
                'mbco'                     => 'Data matriks RKPD siap diekspor manual secara utuh tanpa kehilangan rincian anggaran',
                'kategori_dampak'          => 'Menengah',
                'prioritas_pemulihan'      => 2,
                'kategori_keberlangsungan' => 'Hybrid',
                'skenario_1'               => 'Menyimpan snapshot ekspor JSON/XLSX kompatibel format unggah manual SIPD-RI.',
                'skenario_2'               => 'Menjalankan ulang worker sinkronisasi API secara bertahap dengan exponential backoff.',
                'skenario_3'               => 'Melakukan rekonsiliasi nomor registrasi usulan antara e-Planning Daerah dan SIPD-RI.',
                'jenis_kejadian'           => 'Gangguan Integrasi API SIPD-RI',
                'metode_pemulihan'         => 'Ekspor Format Kompatibel SIPD & Sinkronisasi Antrean Ulang (Hybrid)',
                'langkah_pemulihan'        => "Skenario 1:\n1. Generate paket ekspor XLSX siap unggah.\nSkenario 2:\n1. Aktivasi worker antrean retry tiap 15 menit.\nSkenario 3:\n1. Rekonsiliasi status sinkronisasi seluruh sub-kegiatan.",
                'kode_uji'                 => 'UCB-BAPPEDA-02',
                'judul_uji'                => 'Uji Kontinjensi Sinkronisasi & Ekspor Matriks RKPD ke SIPD-RI',
                'jenis_uji'                => 'Tabletop & Uji Ekspor Hybrid',
                'tanggal_uji'              => '2025-08-06',
                'hasil_ringkasan'          => 'Paket ekspor XLSX tervalidasi berhasil diimpor pada lingkungan simulasi tanpa selisih pagu.',
                'pembelajaran'             => 'Checksum otomatis per OPD mempermudah verifikasi hasil ekspor.',
                'kendala'                  => 'Durasi generate file XLSX untuk seluruh OPD masih memakan waktu ~4 menit.',
                'rekomendasi'              => 'Memindahkan proses generate paket ekspor ke background queue job.',
                'status_evaluasi'          => 'Selesai',
            ],
        ];

        $this->simpanSkenarioDampakUjiEvaluasi($mkbKonteks, $skenarioBappeda, 'Kepala Bidang PPEP Bappeda');
    }

    private function seedMkbL5Sebagian(int $tahun, Layanan $layanan, User $owner): void
    {
        $mkbKonteks = MkbKonteks::updateOrCreate(
            ['layanan_id' => $layanan->id, 'tahun_penilaian' => $tahun],
            [
                'nama_instansi'               => $owner->nama_dinas ?? 'Dinas Kesehatan',
                'id_layanan_prioritas'        => 'LDP-DINKES-001',
                'nama_layanan_prioritas'      => $layanan->nama_layanan,
                'deskripsi_layanan'           => 'Sistem informasi manajemen pelayanan pasien Puskesmas, antrean online, dan rekam medis elektronik.',
                'ruang_lingkup_layanan'       => 'Modul pendaftaran antrean pasien, RME poli rawat jalan, farmasi, dan integrasi SATUSEHAT/BPJS.',
                'jenis_layanan'               => 'Publik',
                'kategori_layanan'            => 'Sangat Kritis',
                'pengguna_utama'              => 'Masyarakat Umum',
                'jumlah_pengguna'             => '28 Puskesmas dan ~45.000 kunjungan pasien/bulan',
                'target_ola'                  => 'Uptime SIMPUS >= 99,5%, waktu respon gangguan loket <= 15 menit, RTO <= 4 jam.',
                'keterkaitan_ekosistem_pemdi' => 'Ya',
                'ekosistem_pemdi'             => 'Ekosistem Layanan Kesehatan Digital Nasional (SATUSEHAT)',
                'deskripsi_ekosistem_pemdi'   => 'Terhubung dengan SATUSEHAT Kemenkes, P-Care BPJS, dan data kependudukan.',
                'created_by'                  => $owner->id,
            ]
        );

        MkbTim::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'jenis_tim' => MkbTim::JENIS_TIM_MKB, 'urutan' => 1],
            [
                'nama'                   => 'Kepala Dinas Kesehatan',
                'jabatan_tanggung_jawab' => 'Penanggung Jawab MKB Layanan Kesehatan Primer',
                'wewenang'               => 'Mengotorisasi aktivasi prosedur pelayanan luring di seluruh Puskesmas',
                'uraian_tugas'           => 'Memastikan pelayanan medis pasien tetap berjalan pada situasi darurat sistem.',
            ]
        );

        MkbRencanaKomunikasi::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => 1],
            [
                'informasi_disampaikan' => 'Instruksi pengalihan pencatatan ke mode luring / formulir pasien darurat',
                'kategori_komunikasi'   => 'Internal',
                'pengirim'              => 'Subbag Sistem Informasi Kesehatan Dinkes',
                'penerima'              => '28 Kepala Puskesmas & Koordinator Loket',
                'media_komunikasi'      => 'WhatsApp Group Puskesmas & Telepon',
                'waktu_frekuensi'       => 'Maksimal 15 menit setelah gangguan terdeteksi',
                'aktivitas'             => 'Koordinasi aktivasi antrean luring sementara',
                'tujuan'                => 'Mencegah penumpukan antrean pasien di Puskesmas',
            ]
        );

        MkbKontak::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'jenis_kontak' => MkbKontak::JENIS_INTERNAL, 'urutan' => 1],
            [
                'nama'       => 'dr. Bagus Setiawan, M.Kes.',
                'jabatan'    => 'Koordinator Sistem Informasi Kesehatan Dinkes',
                'organisasi' => 'Dinas Kesehatan',
                'alamat'     => 'Jl. Kesehatan No. 10',
                'telepon'    => '0852-5678-9003',
                'email'      => 'sik@dinkes.test',
            ]
        );

        MkbSumberDaya::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'kategori' => MkbSumberDaya::KATEGORI_SDM, 'urutan' => 1],
            [
                'nama_sumber_daya'  => 'Tim IT Helpdesk SIMPUS & Petugas Rekam Medis Puskesmas',
                'kuantitas'         => '4 orang tim Dinkes + 28 petugas lokal Puskesmas',
                'sumber_penyedia'   => 'Internal Dinkes & Puskesmas',
                'strategi_mitigasi' => 'Jadwal piket bergilir selama jam layanan Puskesmas (Senin–Sabtu).',
            ]
        );

        MkbAksesTik::updateOrCreate(
            ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => 1],
            [
                'sistem_tik' => 'Cluster Server SIMPUS & Database RME',
                'tipe_akses' => 'System Administrator & Database Backup Operator',
                'komentar'   => 'Untuk verifikasi sinkronisasi data antrean offline setelah koneksi pulih.',
            ]
        );
    }

    /**
     * @param  array<int, array{pilihan: string, skor: int}>  $pilihanMap
     */
    private function simpanDetailKritikalitas(
        MkbKritikalitasCalculator $calculator,
        MkbKritikalitas $kritikalitas,
        array $pilihanMap
    ): void {
        foreach (RefKriteriaBia::orderBy('urutan_global')->get() as $ref) {
            $opsi = $pilihanMap[$ref->urutan_global] ?? ['pilihan' => 'Sedang', 'skor' => 60];
            MkbKritikalitasDetail::updateOrCreate(
                [
                    'mkb_kritikalitas_id' => $kritikalitas->id,
                    'ref_kriteria_bia_id' => $ref->id,
                ],
                [
                    'pilihan'          => $opsi['pilihan'],
                    'skor_pilihan'     => $opsi['skor'],
                    'bobot'            => $ref->bobot,
                    'nilai_tertimbang' => $calculator->hitungNilaiTertimbang($ref->bobot, $opsi['skor']),
                ]
            );
        }

        $calculator->sinkronkanHeader($kritikalitas);
    }

    /**
     * @param  list<array<string, mixed>>  $skenarioData
     */
    private function simpanSkenarioDampakUjiEvaluasi(
        MkbKonteks $mkbKonteks,
        array $skenarioData,
        string $penanggungJawabEvaluasi
    ): void {
        foreach ($skenarioData as $item) {
            $dampak = MkbAnalisisDampak::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'urutan' => $item['urutan']],
                [
                    'potensi_insiden'          => $item['potensi_insiden'],
                    'modul_terkait'            => $item['modul_terkait'],
                    'mtpd'                     => $item['mtpd'],
                    'rto'                      => $item['rto'],
                    'rpo'                      => $item['rpo'],
                    'mbco'                     => $item['mbco'],
                    'kategori_dampak'          => $item['kategori_dampak'],
                    'prioritas_pemulihan'      => $item['prioritas_pemulihan'],
                    'dep_manusia'              => 'Tim Teknis OPD, Administrator Sistem, dan Petugas Operasional Layanan',
                    'dep_informasi_data'       => 'Database utama, repositori dokumen digital, dan log transaksi',
                    'dep_bangunan_lingkungan'  => 'Ruang Server Pusat Data Daerah & Ruang Operasional Pelayanan',
                    'dep_fasilitas_peralatan'  => 'Perangkat server, jaringan, UPS, genset, dan perangkat kerja operator',
                    'dep_sistem_tik'           => 'Cluster Aplikasi, Database Server, API Gateway, dan Jaringan Internet',
                    'dep_transportasi'         => 'Mobilitas personel teknis menuju lokasi Data Center / DRC',
                    'dep_pembiayaan_anggaran'  => 'Anggaran operasional dan pemeliharaan infrastruktur TIK',
                    'dep_mitra_pemasok'        => 'Penyedia layanan Cloud/DRC, ISP, dan instansi mitra integrasi',
                    'kategori_keberlangsungan' => $item['kategori_keberlangsungan'],
                    'skenario_1'               => $item['skenario_1'],
                    'skenario_2'               => $item['skenario_2'],
                    'skenario_3'               => $item['skenario_3'],
                ]
            );

            $strategi = MkbStrategiPemulihan::updateOrCreate(
                ['mkb_analisis_dampak_id' => $dampak->id],
                [
                    'urutan'             => $item['urutan'],
                    'jenis_kejadian'     => $item['jenis_kejadian'],
                    'kategori_pemulihan' => $dampak->kategori_keberlangsungan,
                    'metode_pemulihan'   => $item['metode_pemulihan'],
                    'langkah_pemulihan'  => $item['langkah_pemulihan'],
                ]
            );

            $ujiCoba = MkbUjiCoba::updateOrCreate(
                ['mkb_konteks_id' => $mkbKonteks->id, 'kode_referensi' => $item['kode_uji']],
                [
                    'mkb_strategi_pemulihan_id' => $strategi->id,
                    'judul_skenario'            => $item['judul_uji'],
                    'daftar_insiden'            => $dampak->potensi_insiden,
                    'jenis_kejadian'            => $strategi->jenis_kejadian,
                    'tujuan_uji'                => 'Menguji kesiapan prosedur, personel, dan pencapaian target RTO (' . $dampak->rto . ') serta RPO (' . $dampak->rpo . ').',
                    'jenis_uji'                 => $item['jenis_uji'],
                    'tanggal_uji'               => $item['tanggal_uji'],
                    'target_rto'                => $dampak->rto,
                    'kriteria_keberhasilan'     => 'Pemulihan layanan berhasil dieksekusi sesuai langkah skenario dalam batas waktu RTO ' . $dampak->rto . '.',
                ]
            );

            $langkahRows = [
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
            ];
            foreach ($langkahRows as $langkah) {
                MkbUjiCobaLangkah::updateOrCreate(
                    ['mkb_uji_coba_id' => $ujiCoba->id, 'urutan' => $langkah['urutan']],
                    $langkah
                );
            }

            MkbEvaluasi::updateOrCreate(
                ['mkb_uji_coba_id' => $ujiCoba->id, 'urutan' => $item['urutan']],
                [
                    'kode_referensi_uji'    => $ujiCoba->kode_referensi,
                    'hasil_uji_ringkasan'   => $item['hasil_ringkasan'],
                    'pembelajaran'          => $item['pembelajaran'],
                    'kendala_hambatan'      => $item['kendala'],
                    'rekomendasi_perbaikan' => $item['rekomendasi'],
                    'jenis_perbaikan'       => 'Penyempurnaan Teknis & Pemutakhiran SOP MKB',
                    'penanggung_jawab'      => $penanggungJawabEvaluasi,
                    'target_waktu'          => 'Semester II 2025',
                    'status_tindak_lanjut'  => $item['status_evaluasi'],
                    'catatan'               => 'Hasil evaluasi digunakan sebagai masukan Continual Improvement pada siklus MKB berikutnya.',
                ]
            );
        }
    }
}
