<?php

namespace Tests\Feature\System;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MpnKonteks;
use App\Models\MprKonteks;
use App\Models\MrKonteks;
use App\Models\MrpKonteks;
use App\Models\User;
use App\Notifications\PengingatKelengkapanModul;
use App\Services\AdminTrashService;
use App\Services\Export\MkbExcelExporter;
use App\Services\Export\MpnExcelExporter;
use App\Services\Export\MprExcelExporter;
use App\Services\Export\MrExcelExporter;
use App\Services\Export\MrpExcelExporter;
use App\Services\LayananProgresService;
use App\Services\NotifikasiKelengkapanService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Demo2025CompletenessSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_idempoten_dijalankan_dua_kali_tanpa_duplikasi(): void
    {
        $this->seed(DatabaseSeeder::class);
        $snapshotPertama = $this->hitungBarisTabel();

        $this->seed(DatabaseSeeder::class);
        $snapshotKedua = $this->hitungBarisTabel();

        $this->assertSame($snapshotPertama, $snapshotKedua);
    }

    public function test_progres_layanan_kpi_admin_dan_fitur_admin_tahun_2025_sesuai_rencana(): void
    {
        $this->seed(DatabaseSeeder::class);

        $layanans = Layanan::with('creator')->get()->keyBy('nama_layanan');
        $this->assertCount(6, $layanans);

        $progresService = app(LayananProgresService::class);
        $progresMap = $progresService->untukBanyakLayanan($layanans->values(), 2025);

        $l1 = $layanans[DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA];
        $l2 = $layanans[DemoDataSeeder::LAYANAN_DISKOMINFO_EOFFICE];
        $l3 = $layanans[DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING];
        $l4 = $layanans[DemoDataSeeder::LAYANAN_BAPPEDA_STATISTIK];
        $l5 = $layanans[DemoDataSeeder::LAYANAN_DINKES_SIMPUS];
        $l6 = $layanans[DemoDataSeeder::LAYANAN_DINKES_PENGADUAN];

        // L1 (Diskominfo Satu Data) -> 100% lengkap 5/5
        $p1 = $progresMap[$l1->id];
        $this->assertTrue($p1['lengkap_semua']);
        $this->assertSame(100, $p1['persen_keseluruhan']);
        $this->assertSame(7, $p1['modul']['mr']['tahap_selesai']);
        $this->assertSame(4, $p1['modul']['mpn']['tahap_selesai']);
        $this->assertSame(3, $p1['modul']['mpr']['tahap_selesai']);
        $this->assertSame(8, $p1['modul']['mkb']['tahap_selesai']);
        $this->assertSame(2, $p1['modul']['mrp']['tahap_selesai']);

        // L2 (Diskominfo e-Office) -> Sebagian: MR 7/7, MPN 2/4, MPR 3/3, MKB 0/8, MRP 1/2
        $p2 = $progresMap[$l2->id];
        $this->assertFalse($p2['lengkap_semua']);
        $this->assertSame(LayananProgresService::STATUS_LENGKAP, $p2['modul']['mr']['status']);
        $this->assertSame(2, $p2['modul']['mpn']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $p2['modul']['mpn']['status']);
        $this->assertSame(LayananProgresService::STATUS_LENGKAP, $p2['modul']['mpr']['status']);
        $this->assertSame(LayananProgresService::STATUS_BELUM, $p2['modul']['mkb']['status']);
        $this->assertSame(1, $p2['modul']['mrp']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $p2['modul']['mrp']['status']);

        // L3 (Bappeda e-Planning) -> 100% lengkap 5/5
        $p3 = $progresMap[$l3->id];
        $this->assertTrue($p3['lengkap_semua']);
        $this->assertSame(100, $p3['persen_keseluruhan']);

        // L4 (Bappeda Statistik) -> direncanakan, belum mulai
        $p4 = $progresMap[$l4->id];
        $this->assertFalse($p4['wajib_notifikasi']);
        $this->assertSame(0, $p4['modul_dimulai']);

        // L5 (Dinkes SIMPUS) -> Sebagian: MR 4/7, MPN 4/4, MPR 0/3, MKB 4/8, MRP 2/2
        $p5 = $progresMap[$l5->id];
        $this->assertFalse($p5['lengkap_semua']);
        $this->assertSame(4, $p5['modul']['mr']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $p5['modul']['mr']['status']);
        $this->assertSame(LayananProgresService::STATUS_LENGKAP, $p5['modul']['mpn']['status']);
        $this->assertSame(LayananProgresService::STATUS_BELUM, $p5['modul']['mpr']['status']);
        $this->assertSame(4, $p5['modul']['mkb']['tahap_selesai']);
        $this->assertSame(LayananProgresService::STATUS_SEBAGIAN, $p5['modul']['mkb']['status']);
        $this->assertSame(LayananProgresService::STATUS_LENGKAP, $p5['modul']['mrp']['status']);

        // L6 (Dinkes Pengaduan) -> berjalan, belum mulai
        $p6 = $progresMap[$l6->id];
        $this->assertTrue($p6['wajib_notifikasi']);
        $this->assertSame(0, $p6['modul_dimulai']);

        // KPI Admin 2025
        $kpi = app(NotifikasiKelengkapanService::class)->ringkasanUntukAdmin(2025);
        $this->assertSame(5, $kpi['total_layanan_wajib']);
        $this->assertSame(2, $kpi['total_lengkap']);
        $this->assertSame(2, $kpi['total_sebagian']);
        $this->assertSame(1, $kpi['total_belum_mulai']);
        $this->assertSame(2, $kpi['opd_belum_lengkap_count']);

        // 2 Notifikasi Pengingat & 2 Item Sampah Admin
        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opDinkes = User::where('email', DemoDataSeeder::EMAIL_DINKES)->firstOrFail();
        $this->assertSame(1, $opDiskominfo->unreadNotifications()->where('type', PengingatKelengkapanModul::class)->count());
        $this->assertSame(1, $opDinkes->unreadNotifications()->where('type', PengingatKelengkapanModul::class)->count());
        $this->assertSame(2, app(AdminTrashService::class)->totalCount());
    }

    public function test_kelima_excel_exporter_dapat_membangun_spreadsheet_dari_data_demo_2025(): void
    {
        $this->seed(DatabaseSeeder::class);

        $layananList = Layanan::whereIn('nama_layanan', [
            DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA,
            DemoDataSeeder::LAYANAN_BAPPEDA_EPLANNING,
        ])->get();

        foreach ($layananList as $layanan) {
            $mr = MrKonteks::where('layanan_id', $layanan->id)->where('tahun_penilaian', 2025)->firstOrFail();
            $mpn = MpnKonteks::where('layanan_id', $layanan->id)->where('tahun_penilaian', 2025)->firstOrFail();
            $mpr = MprKonteks::where('layanan_id', $layanan->id)->where('tahun_penilaian', 2025)->firstOrFail();
            $mkb = MkbKonteks::where('layanan_id', $layanan->id)->where('tahun_penilaian', 2025)->firstOrFail();
            $mrp = MrpKonteks::where('layanan_id', $layanan->id)->where('tahun_penilaian', 2025)->firstOrFail();

            $this->assertGreaterThanOrEqual(1, (new MrExcelExporter($mr))->buildSpreadsheet()->getSheetCount());
            $this->assertGreaterThanOrEqual(1, (new MpnExcelExporter($mpn))->buildSpreadsheet()->getSheetCount());
            $this->assertGreaterThanOrEqual(1, (new MprExcelExporter($mpr))->buildSpreadsheet()->getSheetCount());
            $this->assertGreaterThanOrEqual(1, (new MkbExcelExporter($mkb))->buildSpreadsheet()->getSheetCount());
            $this->assertGreaterThanOrEqual(1, (new MrpExcelExporter($mrp))->buildSpreadsheet()->getSheetCount());
        }
    }

    /**
     * @return array<string, int>
     */
    private function hitungBarisTabel(): array
    {
        $tables = [
            'users',
            'layanans',
            'ref_sasaran_nasional',
            'mr_konteks',
            'mr_struktur_pelaksana',
            'mr_sasaran_upr',
            'mr_indikator_kinerja',
            'mr_risiko',
            'mr_risiko_perlakuan',
            'mr_risiko_residual',
            'mr_kolom_tambahan',
            'mr_layanan_digital',
            'mr_pemantauan_risiko',
            'mpn_konteks',
            'mpn_indikator_capaian',
            'mpn_evaluasi_indikator',
            'mpn_pengetahuan',
            'mpn_rencana_dokumentasi',
            'mpn_pengumpulan',
            'mpn_pemanfaatan',
            'mpn_alih_pengetahuan',
            'mpr_konteks',
            'mpr_analisis_prioritas',
            'mpr_perubahan',
            'mpr_analisis_risiko',
            'mpr_analisis_organisasi',
            'mpr_org_area',
            'mpr_persetujuan',
            'mpr_implementasi',
            'mpr_strategi',
            'mpr_sumber_daya',
            'mpr_indikator_keberhasilan',
            'mpr_stakeholder',
            'mpr_komunikasi',
            'mpr_pelatihan',
            'mpr_logbook',
            'mpr_evaluasi',
            'mkb_konteks',
            'mkb_tim',
            'mkb_rencana_komunikasi',
            'mkb_kontak',
            'mkb_sumber_daya',
            'mkb_akses_tik',
            'mkb_kritikalitas',
            'mkb_kritikalitas_detail',
            'mkb_analisis_dampak',
            'mkb_strategi_pemulihan',
            'mkb_uji_coba',
            'mkb_uji_coba_langkah',
            'mkb_evaluasi',
            'mrp_konteks',
            'mrp_permintaan_layanan',
            'mrp_masalah',
            'mrp_insiden',
            'mrp_kueri',
            'notifications',
        ];

        return collect($tables)
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }
}
