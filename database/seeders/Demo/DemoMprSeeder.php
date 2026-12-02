<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\MprAnalisisOrganisasi;
use App\Models\MprAnalisisPrioritas;
use App\Models\MprAnalisisRisiko;
use App\Models\MprEvaluasi;
use App\Models\MprImplementasi;
use App\Models\MprIndikatorKeberhasilan;
use App\Models\MprKomunikasi;
use App\Models\MprKonteks;
use App\Models\MprLogbook;
use App\Models\MprOrgArea;
use App\Models\MprPelatihan;
use App\Models\MprPersetujuan;
use App\Models\MprPerubahan;
use App\Models\MprStakeholder;
use App\Models\MprStrategi;
use App\Models\MprSumberDaya;
use App\Models\MrKonteks;
use App\Models\MrRisiko;
use App\Models\RefAreaDampakOrg;
use App\Models\RefAspekPemdi;
use App\Models\RefJenisResistensi;
use App\Models\RefKategoriStakeholder;
use App\Models\RefKlasifikasiPerubahan;
use App\Models\RefLingkupPerubahan;
use App\Models\RefStrategiIt;
use App\Models\RefStrategiOrganisasi;
use App\Models\RefTingkatResistensi;
use App\Models\RefUkuranKompleksitas;
use App\Models\User;
use App\Services\MprKesimpulanOrganisasi;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

class DemoMprSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = DemoDataSeeder::TAHUN_DEMO;

        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opBappeda = User::where('email', DemoDataSeeder::EMAIL_BAPPEDA)->firstOrFail();

        $l1 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA)->firstOrFail();
        $l2 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_EOFFICE)->firstOrFail();
        $l3 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING)->firstOrFail();

        $klasNormal = RefKlasifikasiPerubahan::where('nama', 'Normal')->firstOrFail();
        $klasStandard = RefKlasifikasiPerubahan::where('nama', 'Standard')->firstOrFail();
        $klasEmergency = RefKlasifikasiPerubahan::where('nama', 'Emergency')->firstOrFail();

        $lingkupTeknis = RefLingkupPerubahan::where('nama', 'Teknis')->firstOrFail();
        $lingkupOrg = RefLingkupPerubahan::where('nama', 'Organisasi')->firstOrFail();
        $lingkupTno = RefLingkupPerubahan::where('nama', 'Teknis & Organisasi')->firstOrFail();

        $aspekPertama = RefAspekPemdi::with('indikatorPemdi')->first();
        $aspekTataKelola = RefAspekPemdi::with('indikatorPemdi')->where('nama', 'Tata Kelola dan Manajemen')->first() ?? $aspekPertama;

        $risikoSd1 = MrRisiko::whereHas('konteks', fn ($q) => $q->where('layanan_id', $l1->id)->where('tahun_penilaian', $tahun))
            ->where('kode_risiko', 'RSK-SD-001')
            ->first();

        $risikoEo1 = MrRisiko::whereHas('konteks', fn ($q) => $q->where('layanan_id', $l2->id)->where('tahun_penilaian', $tahun))
            ->where('kode_risiko', 'RSK-EO-001')
            ->first();

        // ── L1: Portal Satu Data Daerah (3/3 Lengkap: Normal T&O + Standard Teknis) ──
        $mprKonteksL1 = MprKonteks::updateOrCreate(
            ['layanan_id' => $l1->id, 'tahun_penilaian' => $tahun],
            [
                'nama_instansi'       => $opDiskominfo->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
                'nama_opd_terkait'    => 'Bappeda, Disdukcapil, 38 OPD Produsen Data',
                'periode_perencanaan' => "Jan–Des {$tahun}",
                'created_by'          => $opDiskominfo->id,
            ]
        );

        $prioL1_1 = MprAnalisisPrioritas::updateOrCreate(
            ['mpr_konteks_id' => $mprKonteksL1->id, 'urutan' => 0],
            [
                'nama_layanan_prioritas' => $l1->nama_layanan,
                'kondisi_perlu_berubah'  => 'Sinkronisasi data sektoral antar OPD masih dilakukan manual lewat unggah berkas bulanan.',
                'as_is'                  => 'Unggah spreadsheet manual setiap akhir bulan.',
                'to_be'                  => 'Integrasi API otomatis real-time antar sistem OPD dengan Portal Satu Data.',
                'prioritas'              => 1,
            ]
        );
        if ($aspekPertama) {
            $prioL1_1->aspek()->sync([$aspekPertama->id]);
            $indIds = $aspekPertama->indikatorPemdi->take(2)->pluck('id')->all();
            if ($indIds !== []) {
                $prioL1_1->indikator()->sync($indIds);
            }
        }

        $prioL1_2 = MprAnalisisPrioritas::updateOrCreate(
            ['mpr_konteks_id' => $mprKonteksL1->id, 'urutan' => 1],
            [
                'nama_layanan_prioritas' => $l1->nama_layanan,
                'kondisi_perlu_berubah'  => 'Pembaruan rutin sertifikat TLS, pustaka API, dan optimasi indeks query portal dataset.',
                'as_is'                  => 'Pembaruan konfigurasi dilakukan ad-hoc tanpa jadwal rilis terstandar.',
                'to_be'                  => 'Pembaruan rutin terstandar tiap triwulan dengan otomasi CI/CD.',
                'prioritas'              => 2,
            ]
        );
        if ($aspekTataKelola) {
            $prioL1_2->aspek()->sync([$aspekTataKelola->id]);
            $indIds = $aspekTataKelola->indikatorPemdi->take(1)->pluck('id')->all();
            if ($indIds !== []) {
                $prioL1_2->indikator()->sync($indIds);
            }
        }

        // Perubahan 1 (L1): Normal + Teknis & Organisasi (MPR-DISKOMINFO-2025-001)
        $perubahan1 = MprPerubahan::updateOrCreate(
            ['id_perubahan' => 'MPR-DISKOMINFO-2025-001'],
            [
                'mpr_konteks_id'               => $mprKonteksL1->id,
                'mpr_analisis_prioritas_id'    => $prioL1_1->id,
                'nama_layanan_digital'         => 'Portal Satu Data Daerah v2 (Integrasi API)',
                'is_layanan_prioritas'         => true,
                'detail_perubahan'             => 'Pembaruan arsitektur Portal Satu Data untuk mendukung pipeline API otomatis dari seluruh OPD.',
                'unit_pemohon'                 => 'Bidang E-Government',
                'ref_klasifikasi_perubahan_id' => $klasNormal->id,
                'ref_lingkup_perubahan_id'     => $lingkupTno->id,
                'created_by'                   => $opDiskominfo->id,
            ]
        );

        MprAnalisisRisiko::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan1->id, 'kode_risiko' => 'R-PR-001'],
            [
                'layanan_id'                  => $l1->id,
                'sumber_risiko'               => 'baru',
                'mr_risiko_id'                => null,
                'risiko'                      => 'Ketidakcocokan format payload API dari sistem OPD lama saat cutover.',
                'penyebab'                    => 'Standar metadata belum seragam di semua OPD.',
                'level_kemungkinan'           => 3,
                'level_dampak'                => 3,
                'perencanaan_keberlangsungan' => 'Menyediakan adapter kompatibilitas dan masa transisi dual-input selama 1 bulan.',
                'created_by'                  => $opDiskominfo->id,
            ]
        );

        MprAnalisisRisiko::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan1->id, 'kode_risiko' => 'R-PR-002'],
            [
                'layanan_id'                  => $l1->id,
                'sumber_risiko'               => $risikoSd1 ? 'dari_mr' : 'baru',
                'mr_risiko_id'                => $risikoSd1?->id,
                'risiko'                      => $risikoSd1?->peristiwa_risiko ?? 'Downtime layanan saat proses migrasi database Portal Satu Data.',
                'penyebab'                    => $risikoSd1?->penyebab ?? 'Pemeliharaan server tidak terjadwal.',
                'level_kemungkinan'           => $risikoSd1?->level_kemungkinan ?? 3,
                'level_dampak'                => $risikoSd1?->level_dampak ?? 4,
                'perencanaan_keberlangsungan' => 'Deployment blue-green di luar jam kerja dengan replikasi database aktif.',
                'created_by'                  => $opDiskominfo->id,
            ]
        );

        $this->isiAnalisisOrganisasi($perubahan1, 'Sedang');

        foreach (['analisis_teknis', 'analisis_organisasi', 'pelaksanaan'] as $tahap) {
            MprPersetujuan::updateOrCreate(
                ['mpr_perubahan_id' => $perubahan1->id, 'tahap' => $tahap],
                [
                    'status'        => 'Disetujui',
                    'pic_penyetuju' => 'Kepala Dinas Komunikasi dan Informatika',
                    'tanggal'       => '2025-03-10',
                    'catatan'       => 'Disetujui untuk dilaksanakan sesuai jadwal.',
                ]
            );
        }

        $this->isiPerencanaanLogbookEvaluasi($perubahan1, [
            'tanggal_mulai'         => '2025-04-01',
            'tanggal_selesai'       => '2025-06-30',
            'jangka_waktu'          => '3 Bulan',
            'pic_implementasi'      => 'Kabid E-Government',
            'strategi_it'           => 'Blue - Green',
            'deskripsi_strategi_it' => 'Menyiapkan environment v2 berdampingan dengan v1 sebelum pengalihan trafik.',
            'rollback_plan'         => 'Mengembalikan routing load balancer ke cluster v1 bila error rate > 1%.',
            'strategi_org'          => 'Pendekatan Empiris-Rasional',
            'detail_strategi_org'   => 'Pendampingan teknis dan uji coba bersama walidata OPD.',
            'sumber_daya'           => [
                'jenis'            => 'TIK',
                'deskripsi'        => 'Penambahan kapasitas node API Gateway dan penyimpanan cadangan',
                'alokasi_anggaran' => 45000000,
                'skema_pembiayaan' => 'APBD Diskominfo 2025',
                'pic'              => 'Subbag Perencanaan & Keuangan',
            ],
            'indikator'             => [
                'indikator' => 'Persentase OPD yang terhubung melalui API otomatis',
                'satuan'    => '%',
                'target'    => 90,
                'realisasi' => 95,
            ],
            'stakeholder'           => [
                'nama_stakeholder' => 'Walidata & Produsen Data OPD',
                'kategori'         => 'Pemangku kepentingan utama',
                'jenis_resistensi' => 'Penolakan secara pasif',
                'tingkat'          => 'Floating Voter',
            ],
            'komunikasi'            => [
                'informasi'          => 'Sosialisasi spesifikasi teknis API dan jadwal migrasi Portal Satu Data v2',
                'pengirim'           => 'Diskominfo',
                'target_audiens'     => 'Pengelola Data Seluruh OPD',
                'media_komunikasi'   => 'Surat Edaran & Forum Walidata',
                'periode_komunikasi' => 'Minggu ke-1 April 2025',
            ],
            'pelatihan'             => [
                'nama_pelatihan'      => 'Bimtek Integrasi API Portal Satu Data v2',
                'target_peserta'      => 'Admin Teknis OPD',
                'target_jumlah'       => 38,
                'metode_pelatihan'    => 'Workshop Tatap Muka',
                'tanggal_pelaksanaan' => '2025-04-15',
            ],
            'logbook'               => [
                'unit_pelaksana'   => 'Tim Infrastruktur & Integrasi Diskominfo',
                'pic_pelaksana'    => 'Ketua Tim Integrasi Aplikasi',
                'tanggal_mulai'    => '2025-04-01',
                'tanggal_selesai'  => '2025-06-25',
                'catatan'          => 'Migrasi selesai 5 hari lebih cepat dari jadwal tanpa downtime.',
                'bukti_url'        => 'https://satudata.diskominfo.test/rilis-v2',
                'status_perubahan' => 'Berhasil',
            ],
            'evaluasi'              => [
                'hasil'              => 'Berhasil',
                'lesson_learned'     => 'Penyediaan sandbox pengujian sejak bulan pertama mempercepat kesiapan teknis OPD.',
                'rekomendasi_solusi' => 'Standar API ini dapat direplikasi untuk integrasi layanan kepegawaian dan perencanaan.',
            ],
        ]);

        // Perubahan 2 (L1): Standard + Teknis (MPR-DISKOMINFO-2025-002) — tanpa F2A/F2B/Persetujuan wajib
        $perubahan2 = MprPerubahan::updateOrCreate(
            ['id_perubahan' => 'MPR-DISKOMINFO-2025-002'],
            [
                'mpr_konteks_id'               => $mprKonteksL1->id,
                'mpr_analisis_prioritas_id'    => $prioL1_2->id,
                'nama_layanan_digital'         => 'Portal Satu Data Daerah (Optimasi Cache & Pembaruan TLS)',
                'is_layanan_prioritas'         => false,
                'detail_perubahan'             => 'Pembaruan rutin sertifikat SSL wildcard dan optimasi Redis caching untuk endpoint katalog dataset.',
                'unit_pemohon'                 => 'Tim Infrastruktur & DevOps',
                'ref_klasifikasi_perubahan_id' => $klasStandard->id,
                'ref_lingkup_perubahan_id'     => $lingkupTeknis->id,
                'created_by'                   => $opDiskominfo->id,
            ]
        );

        $this->isiPerencanaanLogbookEvaluasi($perubahan2, [
            'tanggal_mulai'         => '2025-08-05',
            'tanggal_selesai'       => '2025-08-12',
            'jangka_waktu'          => '1 Minggu',
            'pic_implementasi'      => 'Ketua Tim Infrastruktur Server',
            'strategi_it'           => 'Rolling',
            'deskripsi_strategi_it' => 'Pembaruan bertahap pada node web dan cache tanpa memutus sesi aktif.',
            'rollback_plan'         => 'Mengembalikan file konfigurasi NGINX dan sertifikat cadangan dalam 5 menit.',
            'strategi_org'          => 'Pendekatan Empiris-Rasional',
            'detail_strategi_org'   => 'Pemberitahuan pemeliharaan rutin kepada operator internal sebelum window pemeliharaan.',
            'sumber_daya'           => [
                'jenis'            => 'TIK',
                'deskripsi'        => 'Jam kerja tim DevOps dan infrastruktur server eksisting',
                'alokasi_anggaran' => 0,
                'skema_pembiayaan' => 'Operasional Rutin Diskominfo 2025',
                'pic'              => 'Tim Infrastruktur Diskominfo',
            ],
            'indikator'             => [
                'indikator' => 'Penurunan rata-rata waktu respon katalog dataset',
                'satuan'    => 'ms',
                'target'    => 250,
                'realisasi' => 180,
            ],
            'stakeholder'           => [
                'nama_stakeholder' => 'Tim Operasional & NOC Diskominfo',
                'kategori'         => 'Pemangku kepentingan internal',
                'jenis_resistensi' => 'Penolakan individual',
                'tingkat'          => 'Champion',
            ],
            'komunikasi'            => [
                'informasi'          => 'Pemberitahuan maintenance rutin pembaruan sertifikat & cache malam hari',
                'pengirim'           => 'Tim DevOps Diskominfo',
                'target_audiens'     => 'Admin Walidata & Helpdesk',
                'media_komunikasi'   => 'Grup Koordinasi Internal',
                'periode_komunikasi' => 'H-2 Pelaksanaan (Agustus 2025)',
            ],
            'pelatihan'             => [
                'nama_pelatihan'      => 'Briefing SOP Rotasi Sertifikat TLS Otomatis',
                'target_peserta'      => 'Administrator Server & Jaringan',
                'target_jumlah'       => 6,
                'metode_pelatihan'    => 'Knowledge Sharing Internal',
                'tanggal_pelaksanaan' => '2025-08-04',
            ],
            'logbook'               => [
                'unit_pelaksana'   => 'Tim Infrastruktur & DevOps',
                'pic_pelaksana'    => 'Koordinator Infrastruktur',
                'tanggal_mulai'    => '2025-08-05',
                'tanggal_selesai'  => '2025-08-10',
                'catatan'          => 'Rolling update selesai dalam 40 menit di luar jam kerja dengan nol downtime.',
                'bukti_url'        => 'https://satudata.diskominfo.test/changelog-cache-2025',
                'status_perubahan' => 'Berhasil',
            ],
            'evaluasi'              => [
                'hasil'              => 'Berhasil',
                'lesson_learned'     => 'Otomatisasi renewal certbot menghilangkan intervensi manual yang rawan terlewat.',
                'rekomendasi_solusi' => 'Terapkan pipeline otomasi serupa untuk seluruh subdomain layanan pemda.',
            ],
        ]);

        // ── L2: e-Office & TTE (3/3 Lengkap: Emergency + Teknis) ─────────────────
        $mprKonteksL2 = MprKonteks::updateOrCreate(
            ['layanan_id' => $l2->id, 'tahun_penilaian' => $tahun],
            [
                'nama_instansi'       => $opDiskominfo->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
                'nama_opd_terkait'    => 'BSrE BSSN, Sekretariat Daerah, Seluruh OPD',
                'periode_perencanaan' => "Jan–Des {$tahun}",
                'created_by'          => $opDiskominfo->id,
            ]
        );

        $prioL2 = MprAnalisisPrioritas::updateOrCreate(
            ['mpr_konteks_id' => $mprKonteksL2->id, 'urutan' => 0],
            [
                'nama_layanan_prioritas' => $l2->nama_layanan,
                'kondisi_perlu_berubah'  => 'Ditemukan kerentanan TLS dan timeout pada modul konektor TTE BSrE yang berpotensi menggagalkan penandatanganan naskah dinas.',
                'as_is'                  => 'Koneksi API BSrE sinkron tanpa circuit-breaker dan menggunakan protokol TLS versi lama.',
                'to_be'                  => 'Patch keamanan TLS 1.3 dengan antrean ulang otomatis dan fallback notifikasi cepat.',
                'prioritas'              => 1,
            ]
        );
        if ($aspekPertama) {
            $prioL2->aspek()->sync([$aspekPertama->id]);
        }

        $perubahanL2 = MprPerubahan::updateOrCreate(
            ['id_perubahan' => 'MPR-DISKOMINFO-2025-003'],
            [
                'mpr_konteks_id'               => $mprKonteksL2->id,
                'mpr_analisis_prioritas_id'    => $prioL2->id,
                'nama_layanan_digital'         => 'Konektor TTE e-Office (Patch Keamanan Darurat)',
                'is_layanan_prioritas'         => true,
                'detail_perubahan'             => 'Penerapan patch keamanan darurat TLS 1.3 dan mekanisme circuit-breaker pada layanan penandatanganan elektronik.',
                'unit_pemohon'                 => 'Bidang Persandian & Keamanan Informasi',
                'ref_klasifikasi_perubahan_id' => $klasEmergency->id,
                'ref_lingkup_perubahan_id'     => $lingkupTeknis->id,
                'created_by'                   => $opDiskominfo->id,
            ]
        );

        MprAnalisisRisiko::updateOrCreate(
            ['mpr_perubahan_id' => $perubahanL2->id, 'kode_risiko' => 'R-PR-EO-001'],
            [
                'layanan_id'                  => $l2->id,
                'sumber_risiko'               => $risikoEo1 ? 'dari_mr' : 'baru',
                'mr_risiko_id'                => $risikoEo1?->id,
                'risiko'                      => $risikoEo1?->peristiwa_risiko ?? 'Kegagalan transaksi penandatanganan elektronik saat masa penerapan patch.',
                'penyebab'                    => $risikoEo1?->penyebab ?? 'Perubahan konfigurasi sertifikat mutual TLS dengan BSrE.',
                'level_kemungkinan'           => 3,
                'level_dampak'                => 4,
                'perencanaan_keberlangsungan' => 'Uji coba handshake ke sandbox BSrE sebelum switch produksi dan fallback antrean deferred signing.',
                'created_by'                  => $opDiskominfo->id,
            ]
        );

        foreach (['analisis_teknis', 'pelaksanaan'] as $tahap) {
            MprPersetujuan::updateOrCreate(
                ['mpr_perubahan_id' => $perubahanL2->id, 'tahap' => $tahap],
                [
                    'status'        => 'Disetujui',
                    'pic_penyetuju' => 'Kepala Dinas Kominfo (Otorisasi Darurat CAB)',
                    'tanggal'       => '2025-05-03',
                    'catatan'       => 'Disetujui jalur darurat dengan rollback snapshot VM siap pakai.',
                ]
            );
        }

        $this->isiPerencanaanLogbookEvaluasi($perubahanL2, [
            'tanggal_mulai'         => '2025-05-03',
            'tanggal_selesai'       => '2025-05-05',
            'jangka_waktu'          => '3 Hari (Emergency)',
            'pic_implementasi'      => 'Ketua Tim CSIRT & Persandian',
            'strategi_it'           => 'Canary',
            'deskripsi_strategi_it' => 'Uji transaksi TTE pada 1 OPD pilot sebelum diterapkan menyeluruh.',
            'rollback_plan'         => 'Restore snapshot container konektor TTE versi sebelumnya dalam 3 menit.',
            'strategi_org'          => 'Pendekatan Kekuasaan-Koersif',
            'detail_strategi_org'   => 'Instruksi resmi pemeliharaan darurat malam hari dan verifikasi ulang sertifikat admin.',
            'sumber_daya'           => [
                'jenis'            => 'SDM & TIK',
                'deskripsi'        => 'Tim CSIRT, Admin Persandian, dan Environment Staging BSrE',
                'alokasi_anggaran' => 12500000,
                'skema_pembiayaan' => 'Belanja Pemeliharaan Sistem Keamanan 2025',
                'pic'              => 'Kabid Persandian & Keamanan Informasi',
            ],
            'indikator'             => [
                'indikator' => 'Tingkat keberhasilan transaksi tanda tangan elektronik pasca patch',
                'satuan'    => '%',
                'target'    => 99,
                'realisasi' => 99.6,
            ],
            'stakeholder'           => [
                'nama_stakeholder' => 'Pejabat Penandatangan & Admin Surat OPD',
                'kategori'         => 'Pemangku kepentingan utama',
                'jenis_resistensi' => 'Penolakan individual',
                'tingkat'          => 'Champion',
            ],
            'komunikasi'            => [
                'informasi'          => 'Pemberitahuan pembaruan keamanan darurat konektor TTE pada jendela waktu malam',
                'pengirim'           => 'CSIRT Diskominfo',
                'target_audiens'     => 'Sekretaris OPD & Admin Persuratan',
                'media_komunikasi'   => 'Broadcast WhatsApp Resmi & Banner e-Office',
                'periode_komunikasi' => '3 Mei 2025 Pukul 17.00 WIB',
            ],
            'pelatihan'             => [
                'nama_pelatihan'      => 'Sosialisasi Pemantauan Status Antrean TTE untuk Helpdesk',
                'target_peserta'      => 'Petugas Helpdesk e-Office',
                'target_jumlah'       => 12,
                'metode_pelatihan'    => 'Briefing Daring Cepat',
                'tanggal_pelaksanaan' => '2025-05-04',
            ],
            'logbook'               => [
                'unit_pelaksana'   => 'Tim CSIRT & Pengembang e-Office',
                'pic_pelaksana'    => 'Ketua Tim Persandian',
                'tanggal_mulai'    => '2025-05-03',
                'tanggal_selesai'  => '2025-05-05',
                'catatan'          => 'Patch TLS 1.3 dan retry queue berhasil diaktifkan dan terverifikasi dengan endpoint BSrE.',
                'bukti_url'        => 'https://eoffice.diskominfo.test/security-patch-2025',
                'status_perubahan' => 'Berhasil',
            ],
            'evaluasi'              => [
                'hasil'              => 'Berhasil',
                'lesson_learned'     => 'Adanya sandbox BSrE dan snapshot otomatis sangat menekan risiko kegagalan perubahan darurat.',
                'rekomendasi_solusi' => 'Pertahankan jadwal audit kerentanan triwulanan pada seluruh layanan terintegrasi TTE.',
            ],
        ]);

        // ── L3: e-Planning & Musrenbang (Bappeda — 3/3 Lengkap: Normal + Organisasi) ──
        $mprKonteksL3 = MprKonteks::updateOrCreate(
            ['layanan_id' => $l3->id, 'tahun_penilaian' => $tahun],
            [
                'nama_instansi'       => $opBappeda->nama_dinas ?? 'Badan Perencanaan Pembangunan Daerah',
                'nama_opd_terkait'    => '24 Kecamatan, Seluruh OPD, BPKAD',
                'periode_perencanaan' => "Jan–Des {$tahun}",
                'created_by'          => $opBappeda->id,
            ]
        );

        $prioL3 = MprAnalisisPrioritas::updateOrCreate(
            ['mpr_konteks_id' => $mprKonteksL3->id, 'urutan' => 0],
            [
                'nama_layanan_prioritas' => $l3->nama_layanan,
                'kondisi_perlu_berubah'  => 'Alur verifikasi usulan Musrenbang antara kecamatan dan tim bidang Bappeda belum memiliki pembagian kewenangan berjenjang yang jelas.',
                'as_is'                  => 'Verifikasi usulan dilakukan terpusat oleh admin kabupaten sehingga menumpuk menjelang Forum OPD.',
                'to_be'                  => 'Pendelegasian verifikasi berlapis dari Kecamatan → Tim Fungsional Bidang Bappeda → Forum OPD.',
                'prioritas'              => 1,
            ]
        );
        if ($aspekTataKelola) {
            $prioL3->aspek()->sync([$aspekTataKelola->id]);
        }

        $perubahanL3 = MprPerubahan::updateOrCreate(
            ['id_perubahan' => 'MPR-BAPPEDA-2025-001'],
            [
                'mpr_konteks_id'               => $mprKonteksL3->id,
                'mpr_analisis_prioritas_id'    => $prioL3->id,
                'nama_layanan_digital'         => 'e-Planning Daerah (Restrukturisasi Alur Verifikasi Berlapis)',
                'is_layanan_prioritas'         => true,
                'detail_perubahan'             => 'Penyesuaian SOP, pembagian peran verifikator kecamatan dan bidang Bappeda, serta tata kelola Forum OPD digital.',
                'unit_pemohon'                 => 'Bidang Perencanaan, Pengendalian dan Evaluasi Pembangunan',
                'ref_klasifikasi_perubahan_id' => $klasNormal->id,
                'ref_lingkup_perubahan_id'     => $lingkupOrg->id,
                'created_by'                   => $opBappeda->id,
            ]
        );

        $this->isiAnalisisOrganisasi($perubahanL3, 'Tinggi');

        foreach (['analisis_organisasi', 'pelaksanaan'] as $tahap) {
            MprPersetujuan::updateOrCreate(
                ['mpr_perubahan_id' => $perubahanL3->id, 'tahap' => $tahap],
                [
                    'status'        => 'Disetujui',
                    'pic_penyetuju' => 'Kepala Bappeda',
                    'tanggal'       => '2025-03-18',
                    'catatan'       => 'Disetujui sesuai kesiapan tim perencana dan surat edaran pedoman Musrenbang 2025.',
                ]
            );
        }

        $this->isiPerencanaanLogbookEvaluasi($perubahanL3, [
            'tanggal_mulai'         => '2025-04-01',
            'tanggal_selesai'       => '2025-05-31',
            'jangka_waktu'          => '2 Bulan',
            'pic_implementasi'      => 'Sekretaris Bappeda & Kabid PPEP',
            'strategi_it'           => 'Recreate',
            'deskripsi_strategi_it' => 'Aktivasi role verifikator berlapis baru bersamaan dengan pembukaan fase Forum OPD.',
            'rollback_plan'         => 'Mengaktifkan kembali kewenangan verifikasi terpusat sementara jika terjadi keterlambatan di kecamatan.',
            'strategi_org'          => 'Pendekatan Reedukasi-Normatif',
            'detail_strategi_org'   => 'Lokakarya lintas bidang dan pendampingan budaya kerja kolaboratif antara kecamatan dan perencana Bappeda.',
            'sumber_daya'           => [
                'jenis'            => 'SDM & Tata Kelola',
                'deskripsi'        => 'Tim Fungsional Perencana, 24 Operator Kecamatan, dan fasilitasi Forum OPD',
                'alokasi_anggaran' => 28000000,
                'skema_pembiayaan' => 'APBD Bappeda 2025',
                'pic'              => 'Subbag Umum & Kepegawaian Bappeda',
            ],
            'indikator'             => [
                'indikator' => 'Persentase usulan Musrenbang yang diverifikasi tepat waktu sebelum Forum OPD',
                'satuan'    => '%',
                'target'    => 95,
                'realisasi' => 97,
            ],
            'stakeholder'           => [
                'nama_stakeholder' => 'Camat, Operator Kecamatan, dan Kasubbag Perencanaan OPD',
                'kategori'         => 'Pemangku kepentingan utama',
                'jenis_resistensi' => 'Penolakan kolektif',
                'tingkat'          => 'Floating Voter',
            ],
            'komunikasi'            => [
                'informasi'          => 'Surat Edaran Pedoman Pembagian Kewenangan Verifikasi Musrenbang Berjenjang 2025',
                'pengirim'           => 'Kepala Bappeda',
                'target_audiens'     => 'Seluruh Camat & Kepala OPD',
                'media_komunikasi'   => 'Rapat Koordinasi Daerah & e-Office',
                'periode_komunikasi' => 'Minggu ke-4 Maret 2025',
            ],
            'pelatihan'             => [
                'nama_pelatihan'      => 'Workshop Tata Kelola Verifikasi Berlapis e-Planning bagi Operator Kecamatan',
                'target_peserta'      => 'Operator Kecamatan & Tim Bidang Bappeda',
                'target_jumlah'       => 48,
                'metode_pelatihan'    => 'Workshop & Simulasi Kasus',
                'tanggal_pelaksanaan' => '2025-04-05',
            ],
            'logbook'               => [
                'unit_pelaksana'   => 'Bidang PPEP Bappeda',
                'pic_pelaksana'    => 'Kabid PPEP Bappeda',
                'tanggal_mulai'    => '2025-04-01',
                'tanggal_selesai'  => '2025-05-28',
                'catatan'          => 'Seluruh 24 kecamatan berhasil menjalankan verifikasi berjenjang sebelum penutupan Forum OPD.',
                'bukti_url'        => 'https://eplanning.bappeda.test/ba-verifikasi-2025',
                'status_perubahan' => 'Berhasil',
            ],
            'evaluasi'              => [
                'hasil'              => 'Berhasil',
                'lesson_learned'     => 'Pendampingan awal di tingkat kecamatan menghilangkan beban penumpukan verifikasi di akhir jadwal.',
                'rekomendasi_solusi' => 'Pertahankan mekanisme desk verifikasi wilayah pada siklus Musrenbang tahun 2026.',
            ],
        ]);

        $this->command?->info('DemoMprSeeder: MPR tahun 2025 untuk L1 (Normal T&O + Standard Teknis), L2 (Emergency Teknis), L3 (Normal Org) selesai.');
    }

    private function isiAnalisisOrganisasi(MprPerubahan $perubahan, string $namaUkuran): void
    {
        $analisisOrg = MprAnalisisOrganisasi::firstOrCreate(['mpr_perubahan_id' => $perubahan->id]);
        $ukuran = RefUkuranKompleksitas::where('nama', $namaUkuran)->first()
            ?? RefUkuranKompleksitas::where('nama', 'Sedang')->first();

        foreach (RefAreaDampakOrg::with('indikator')->orderBy('urutan')->get() as $area) {
            $orgArea = MprOrgArea::updateOrCreate(
                [
                    'mpr_analisis_organisasi_id' => $analisisOrg->id,
                    'ref_area_dampak_org_id'     => $area->id,
                ],
                [
                    'ref_ukuran_kompleksitas_id' => $ukuran?->id,
                ]
            );
            $indPertama = $area->indikator->first();
            if ($indPertama) {
                $orgArea->indikator()->sync([$indPertama->id]);
            }
        }

        app(MprKesimpulanOrganisasi::class)->terapkan($analisisOrg);
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function isiPerencanaanLogbookEvaluasi(MprPerubahan $perubahan, array $cfg): void
    {
        MprImplementasi::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id],
            [
                'tanggal_mulai'    => $cfg['tanggal_mulai'],
                'tanggal_selesai'  => $cfg['tanggal_selesai'],
                'jangka_waktu'     => $cfg['jangka_waktu'],
                'pic_implementasi' => $cfg['pic_implementasi'],
            ]
        );

        MprStrategi::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id],
            [
                'ref_strategi_it_id'         => RefStrategiIt::where('nama', $cfg['strategi_it'])->value('id') ?? RefStrategiIt::value('id'),
                'deskripsi_strategi_it'      => $cfg['deskripsi_strategi_it'],
                'rollback_plan'              => $cfg['rollback_plan'],
                'ref_strategi_organisasi_id' => RefStrategiOrganisasi::where('nama', $cfg['strategi_org'])->value('id') ?? RefStrategiOrganisasi::value('id'),
                'detail_strategi_organisasi' => $cfg['detail_strategi_org'],
            ]
        );

        MprSumberDaya::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id, 'urutan' => 0],
            $cfg['sumber_daya']
        );

        MprIndikatorKeberhasilan::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id, 'urutan' => 0],
            $cfg['indikator']
        );

        MprStakeholder::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id, 'nama_stakeholder' => $cfg['stakeholder']['nama_stakeholder']],
            [
                'ref_kategori_stakeholder_id' => RefKategoriStakeholder::where('nama', $cfg['stakeholder']['kategori'])->value('id'),
                'ref_jenis_resistensi_id'     => RefJenisResistensi::where('nama', $cfg['stakeholder']['jenis_resistensi'])->value('id'),
                'ref_tingkat_resistensi_id'   => RefTingkatResistensi::where('nama', $cfg['stakeholder']['tingkat'])->value('id'),
            ]
        );

        MprKomunikasi::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id, 'media_komunikasi' => $cfg['komunikasi']['media_komunikasi']],
            $cfg['komunikasi']
        );

        MprPelatihan::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id, 'nama_pelatihan' => $cfg['pelatihan']['nama_pelatihan']],
            $cfg['pelatihan']
        );

        MprLogbook::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id],
            $cfg['logbook']
        );

        MprEvaluasi::updateOrCreate(
            ['mpr_perubahan_id' => $perubahan->id],
            $cfg['evaluasi']
        );
    }
}
