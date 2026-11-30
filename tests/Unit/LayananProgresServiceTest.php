<?php

namespace Tests\Unit;

use App\Models\Layanan;
use App\Models\MkbAnalisisDampak;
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
use App\Models\MkbEvaluasi;
use App\Models\MpnAlihPengetahuan;
use App\Models\MpnIndikatorCapaian;
use App\Models\MpnKonteks;
use App\Models\MpnPengetahuan;
use App\Models\MpnPengumpulan;
use App\Models\MprAnalisisOrganisasi;
use App\Models\MprAnalisisPrioritas;
use App\Models\MprAnalisisRisiko;
use App\Models\MprEvaluasi;
use App\Models\MprImplementasi;
use App\Models\MprIndikatorKeberhasilan;
use App\Models\MprKomunikasi;
use App\Models\MprKonteks;
use App\Models\MprLogbook;
use App\Models\MprPelatihan;
use App\Models\MprPersetujuan;
use App\Models\MprPerubahan;
use App\Models\MprStakeholder;
use App\Models\MprStrategi;
use App\Models\MprSumberDaya;
use App\Models\MrIndikatorKinerja;
use App\Models\MrKonteks;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\MrSasaranUpr;
use App\Models\MrStrukturPelaksana;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\RefAspekPemdi;
use App\Models\RefIndikatorPemdi;
use App\Models\RefJenisResistensi;
use App\Models\RefKategoriStakeholder;
use App\Models\RefKlasifikasiPerubahan;
use App\Models\RefKriteriaBia;
use App\Models\RefLingkupPerubahan;
use App\Models\RefStrategiIt;
use App\Models\RefStrategiOrganisasi;
use App\Models\RefTingkatResistensi;
use App\Models\User;
use App\Services\LayananProgresService;
use Database\Seeders\RefJenisResistensiSeeder;
use Database\Seeders\RefKategoriStakeholderSeeder;
use Database\Seeders\RefKlasifikasiPerubahanSeeder;
use Database\Seeders\RefKriteriaBiaSeeder;
use Database\Seeders\RefLingkupPerubahanSeeder;
use Database\Seeders\RefStrategiItSeeder;
use Database\Seeders\RefStrategiOrganisasiSeeder;
use Database\Seeders\RefTingkatResistensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayananProgresServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_layanan_kosong_mengembalikan_status_belum_diisi_pada_semua_modul(): void
    {
        $operator = User::factory()->operator()->create();
        $layanan = Layanan::factory()->ownedBy($operator)->create(['status_layanan' => 'berjalan']);
        $tahun = (int) date('Y');

        $progres = app(LayananProgresService::class)->untukLayanan($layanan, $tahun);

        $this->assertSame($tahun, $progres['tahun']);
        $this->assertSame(5, $progres['total_modul']);
        $this->assertSame(0, $progres['modul_lengkap']);
        $this->assertSame(0, $progres['modul_sebagian']);
        $this->assertSame(5, $progres['modul_belum']);
        $this->assertSame(0, $progres['persen_keseluruhan']);
        $this->assertTrue($progres['wajib_notifikasi']);
        $this->assertFalse($progres['lengkap_semua']);

        foreach (['mr', 'mpn', 'mpr', 'mkb', 'mrp'] as $key) {
            $this->assertSame(LayananProgresService::STATUS_BELUM, $progres['modul'][$key]['status']);
            $this->assertSame(0, $progres['modul'][$key]['tahap_selesai']);
            $this->assertSame(0, $progres['modul'][$key]['persen']);
            $this->assertNull($progres['modul'][$key]['konteks_id']);
        }
    }

    public function test_evaluasi_status_sebagian_dan_lengkap_untuk_kelima_modul(): void
    {
        $this->seed([
            RefKriteriaBiaSeeder::class,
            RefKlasifikasiPerubahanSeeder::class,
            RefLingkupPerubahanSeeder::class,
            RefStrategiItSeeder::class,
            RefStrategiOrganisasiSeeder::class,
            RefKategoriStakeholderSeeder::class,
            RefJenisResistensiSeeder::class,
            RefTingkatResistensiSeeder::class,
        ]);

        $operator = User::factory()->operator()->create(['nama_dinas' => 'Diskominfo']);
        $layanan = Layanan::factory()->ownedBy($operator)->create(['status_layanan' => 'berjalan']);
        $tahun = (int) date('Y');
        $service = app(LayananProgresService::class);

        // 1. Buat konteks kosong/sebagian untuk kelima modul -> semua harus berstatus SEBAGIAN
        $mrKonteks = MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'nama_upr' => 'Bidang Aptika',
            'tugas_upr' => 'Mengelola aplikasi',
            'fungsi_upr' => 'Operasional layanan',
            'tahun_penilaian' => $tahun,
            'tahun_pelaksanaan' => $tahun,
            'selera_risiko' => 12,
            'created_by' => $operator->id,
        ]);

        $mpnKonteks = MpnKonteks::create([
            'layanan_id' => $layanan->id,
            'tahun_penilaian' => $tahun,
            'tahun_pelaksanaan' => $tahun,
            'created_by' => $operator->id,
        ]);

        $mprKonteks = MprKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'tahun_penilaian' => $tahun,
            'created_by' => $operator->id,
        ]);

        $mkbKonteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => $tahun,
            'nama_layanan_prioritas' => $layanan->nama_layanan,
            'ruang_lingkup_layanan' => 'Layanan portal publik',
            'target_ola' => '99.5%',
        ]);

        $mrpKonteks = MrpKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => $tahun,
        ]);

        $kueri = MrpKueri::factory()->create([
            'mrp_konteks_id' => $mrpKonteks->id,
            'status' => MrpKueri::STATUS_DIPROSES,
            'created_by' => $operator->id,
        ]);

        $sebagian = $service->untukLayanan($layanan, $tahun);
        $this->assertSame(0, $sebagian['modul_lengkap']);
        $this->assertSame(5, $sebagian['modul_sebagian']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $sebagian['modul']['mr']['status']);
        $this->assertSame(1, $sebagian['modul']['mr']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $sebagian['modul']['mpn']['status']);
        $this->assertSame(0, $sebagian['modul']['mpn']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $sebagian['modul']['mpr']['status']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $sebagian['modul']['mkb']['status']);
        $this->assertSame(1, $sebagian['modul']['mkb']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $sebagian['modul']['mrp']['status']);
        $this->assertSame(1, $sebagian['modul']['mrp']['tahap_selesai']);

        // 2. Lengkapi seluruh tahapan di 5 modul -> semua harus berstatus LENGKAP (100%)
        // --- MR (7/7)
        $sasaran = MrSasaranUpr::create([
            'mr_konteks_id' => $mrKonteks->id,
            'sasaran_upr' => 'Terwujudnya layanan handal',
            'urutan' => 1,
        ]);
        MrIndikatorKinerja::create([
            'mr_sasaran_upr_id' => $sasaran->id,
            'indikator_kinerja' => 'Uptime layanan',
            'target_kinerja' => '99%',
            'urutan' => 1,
        ]);
        MrStrukturPelaksana::create([
            'mr_konteks_id' => $mrKonteks->id,
            'pemilik_risiko' => 'Kepala Dinas',
            'koordinator_risiko' => 'Sekretaris',
            'pengelola_risiko' => 'Tim TI',
        ]);
        $risiko = MrRisiko::create([
            'mr_konteks_id' => $mrKonteks->id,
            'kode_risiko' => 'R-01',
            'peristiwa_risiko' => 'Server down',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'besaran_risiko' => 12,
            'created_by' => $operator->id,
        ]);
        MrPemantauanRisiko::create([
            'mr_risiko_id' => $risiko->id,
            'periode' => 'semester_1',
            'tahun' => $tahun,
            'hasil_pelaksanaan' => 'Berjalan baik',
            'created_by' => $operator->id,
        ]);

        // --- MPN (4/4)
        MpnIndikatorCapaian::create([
            'mpn_konteks_id' => $mpnKonteks->id,
            'urutan' => 1,
            'indikator' => 'Jumlah SOP terdokumentasi',
            'kondisi_as_is' => 1,
            'kondisi_to_be' => 5,
        ]);
        $aspek = RefAspekPemdi::firstOrCreate(['nama' => 'Aspek Test']);
        $indPemdi = RefIndikatorPemdi::firstOrCreate([
            'ref_aspek_pemdi_id' => $aspek->id,
            'nama' => 'Indikator Test',
        ]);
        $pengetahuan = MpnPengetahuan::create([
            'mpn_konteks_id' => $mpnKonteks->id,
            'nama_sub_fitur' => 'Sub Fitur Backup',
            'layanan_prioritas' => true,
            'nama_pengetahuan' => 'SOP Pemulihan',
            'sudah_terdokumentasi' => 'Sudah',
            'ref_aspek_pemdi_id' => $aspek->id,
            'ref_indikator_pemdi_id' => $indPemdi->id,
            'apakah_terdokumentasi' => true,
            'created_by' => $operator->id,
        ]);
        $pengumpulan = MpnPengumpulan::create([
            'mpn_pengetahuan_id' => $pengetahuan->id,
            'id_pengetahuan' => 'MPN-' . $tahun . '-001',
            'nama_pengetahuan' => 'SOP Pemulihan',
            'tanggal_pengumpulan' => $tahun . '-05-01',
            'unit_pengumpulan' => 'Aptika',
            'status_publikasi_simpan' => 'Dipublikasikan',
            'tanggal_update_terakhir' => $tahun . '-05-01',
        ]);
        MpnAlihPengetahuan::create([
            'mpn_pengumpulan_id' => $pengumpulan->id,
            'tanggal_kegiatan' => $tahun . '-06-01',
            'metode_sosialisasi' => true,
            'penerima_pengetahuan' => 'Seluruh operator',
            'hasil_evaluasi' => 'Tersampaikan dengan baik',
        ]);

        // --- MPR (3/3)
        MprAnalisisPrioritas::create([
            'mpr_konteks_id' => $mprKonteks->id,
            'urutan' => 1,
            'nama_layanan_prioritas' => $layanan->nama_layanan,
            'kondisi_perlu_berubah' => 'Peningkatan keamanan API',
            'as_is' => 'Manual',
            'to_be' => 'Otomatis',
            'prioritas' => 1,
        ]);
        $klasifikasi = RefKlasifikasiPerubahan::firstOrFail();
        $lingkup = RefLingkupPerubahan::firstOrFail();
        $perubahan = MprPerubahan::factory()->create([
            'mpr_konteks_id' => $mprKonteks->id,
            'ref_klasifikasi_perubahan_id' => $klasifikasi->id,
            'ref_lingkup_perubahan_id' => $lingkup->id,
            'created_by' => $operator->id,
        ]);
        if ($lingkup->butuh_analisis_teknis && $klasifikasi->wajib_analisis_dampak) {
            MprAnalisisRisiko::factory()->create([
                'mpr_perubahan_id' => $perubahan->id,
                'layanan_id' => $layanan->id,
                'created_by' => $operator->id,
            ]);
        }
        if ($lingkup->butuh_analisis_organisasi && $klasifikasi->wajib_analisis_dampak) {
            MprAnalisisOrganisasi::create(['mpr_perubahan_id' => $perubahan->id]);
        }
        if ($klasifikasi->wajib_persetujuan) {
            MprPersetujuan::create([
                'mpr_perubahan_id' => $perubahan->id,
                'tahap' => 'pelaksanaan',
                'status' => 'Disetujui',
                'pic_penyetuju' => 'Kepala Dinas',
            ]);
        }
        MprImplementasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'tanggal_mulai' => $tahun . '-06-01',
            'tanggal_selesai' => $tahun . '-06-30',
            'jangka_waktu' => '1 bulan',
            'pic_implementasi' => 'Tim Teknis',
        ]);
        MprStrategi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'ref_strategi_it_id' => RefStrategiIt::firstOrFail()->id,
            'ref_strategi_organisasi_id' => RefStrategiOrganisasi::firstOrFail()->id,
        ]);
        MprSumberDaya::create([
            'mpr_perubahan_id' => $perubahan->id,
            'urutan' => 1,
            'jenis' => 'SDM',
            'deskripsi' => 'Developer & Infrastruktur',
            'pic' => 'Tim TI',
        ]);
        MprIndikatorKeberhasilan::create([
            'mpr_perubahan_id' => $perubahan->id,
            'urutan' => 1,
            'indikator' => 'Uptime layanan',
            'satuan' => '%',
            'target' => 100,
        ]);
        MprStakeholder::create([
            'mpr_perubahan_id' => $perubahan->id,
            'ref_kategori_stakeholder_id' => RefKategoriStakeholder::firstOrFail()->id,
            'nama_stakeholder' => 'Admin Layanan',
            'ref_jenis_resistensi_id' => RefJenisResistensi::firstOrFail()->id,
            'ref_tingkat_resistensi_id' => RefTingkatResistensi::firstOrFail()->id,
        ]);
        MprKomunikasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'informasi' => 'Sosialisasi pembaruan sistem',
            'pengirim' => 'Tim Aptika',
            'target_audiens' => 'Operator OPD',
            'media_komunikasi' => 'Rapat & Surat Edaran',
            'periode_komunikasi' => 'Mingguan',
        ]);
        MprPelatihan::create([
            'mpr_perubahan_id' => $perubahan->id,
            'nama_pelatihan' => 'Bimtek Operator',
            'target_peserta' => 'Operator',
            'target_jumlah' => 10,
        ]);
        MprLogbook::create([
            'mpr_perubahan_id' => $perubahan->id,
            'unit_pelaksana' => 'Aptika',
            'pic_pelaksana' => 'Budi',
            'status_perubahan' => 'Berhasil',
        ]);
        MprEvaluasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'hasil' => 'Berhasil',
            'lesson_learned' => 'Perlu simulasi awal',
            'rekomendasi_solusi' => 'Pertahankan jadwal rilis',
        ]);

        // --- MKB (8/8)
        MkbTim::factory()->create(['mkb_konteks_id' => $mkbKonteks->id]);
        MkbRencanaKomunikasi::factory()->create(['mkb_konteks_id' => $mkbKonteks->id]);
        MkbKontak::factory()->create(['mkb_konteks_id' => $mkbKonteks->id]);
        MkbSumberDaya::factory()->create(['mkb_konteks_id' => $mkbKonteks->id]);
        $krit = MkbKritikalitas::factory()->create(['mkb_konteks_id' => $mkbKonteks->id]);
        foreach (RefKriteriaBia::orderBy('urutan_global')->get() as $kriteria) {
            MkbKritikalitasDetail::create([
                'mkb_kritikalitas_id' => $krit->id,
                'ref_kriteria_bia_id' => $kriteria->id,
                'pilihan' => 'Sedang',
                'skor_pilihan' => 50,
                'bobot' => 1,
                'nilai_tertimbang' => 50,
            ]);
        }
        $dampak = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $mkbKonteks->id]);
        $strategi = MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampak->id]);
        $ujiCoba = MkbUjiCoba::factory()->forStrategi($strategi)->create(['mkb_konteks_id' => $mkbKonteks->id]);
        MkbUjiCobaLangkah::factory()->create(['mkb_uji_coba_id' => $ujiCoba->id]);
        MkbEvaluasi::factory()->create(['mkb_uji_coba_id' => $ujiCoba->id]);

        // --- MRP (2/2)
        $kueri->update(['status' => MrpKueri::STATUS_SELESAI]);

        $lengkap = $service->untukLayanan($layanan, $tahun);
        $this->assertSame(5, $lengkap['modul_lengkap']);
        $this->assertSame(0, $lengkap['modul_sebagian']);
        $this->assertSame(0, $lengkap['modul_belum']);
        $this->assertSame(100, $lengkap['persen_keseluruhan']);
        $this->assertTrue($lengkap['lengkap_semua']);

        foreach (['mr', 'mpn', 'mpr', 'mkb', 'mrp'] as $key) {
            $this->assertSame(LayananProgresService::STATUS_LENGKAP, $lengkap['modul'][$key]['status'], "Modul {$key} seharusnya lengkap");
            $this->assertSame(100, $lengkap['modul'][$key]['persen']);
            $this->assertNull($lengkap['modul'][$key]['tahap_berikutnya']);
        }
    }

    public function test_isolasi_progres_antar_tahun_penilaian_dan_konsistensi_batch(): void
    {
        $operator = User::factory()->operator()->create();
        $layananA = Layanan::factory()->ownedBy($operator)->create(['status_layanan' => 'berjalan']);
        $layananB = Layanan::factory()->ownedBy($operator)->create(['status_layanan' => 'direncanakan']);

        MpnKonteks::create([
            'layanan_id' => $layananA->id,
            'tahun_penilaian' => 2025,
            'tahun_pelaksanaan' => 2025,
            'created_by' => $operator->id,
        ]);

        MrpKonteks::factory()->ownedBy($operator, $layananA)->create([
            'tahun_penilaian' => 2026,
        ]);
        MrpInsiden::factory()->create([
            'mrp_konteks_id' => MrpKonteks::where('layanan_id', $layananA->id)->where('tahun_penilaian', 2026)->value('id'),
            'status' => MrpInsiden::STATUS_SELESAI,
            'created_by' => $operator->id,
        ]);

        $service = app(LayananProgresService::class);

        $progres2025 = $service->untukLayanan($layananA, 2025);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $progres2025['modul']['mpn']['status']);
        $this->assertSame(LayananProgresService::STATUS_BELUM, $progres2025['modul']['mrp']['status']);

        $progres2026 = $service->untukLayanan($layananA, 2026);
        $this->assertSame(LayananProgresService::STATUS_BELUM, $progres2026['modul']['mpn']['status']);
        $this->assertSame(LayananProgresService::STATUS_LENGKAP, $progres2026['modul']['mrp']['status']);

        // Batch vs Single parity
        $batch = $service->untukBanyakLayanan(collect([$layananA, $layananB]), 2026);
        $this->assertSame($progres2026, $batch[$layananA->id]);
        $this->assertFalse($batch[$layananB->id]['wajib_notifikasi']);

        $daftarTahun = $service->daftarTahunTersedia(collect([$layananA, $layananB]));
        $this->assertContains(2025, $daftarTahun);
        $this->assertContains(2026, $daftarTahun);
        $this->assertContains((int) date('Y'), $daftarTahun);
        $this->assertSame($daftarTahun, collect($daftarTahun)->sortDesc()->values()->all());
    }
}
