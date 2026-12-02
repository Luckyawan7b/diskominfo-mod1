<?php

namespace Tests\Feature;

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
use App\Models\RefKriteriaBia;
use App\Models\User;
use App\Services\MkbKritikalitasCalculator;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MkbBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_ref_kriteria_bia_seeder_populates_30_criteria_with_total_weight_144(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $kriteria = RefKriteriaBia::all();

        $this->assertCount(30, $kriteria);
        $this->assertSame(144, (int) $kriteria->sum('bobot'));
        $this->assertSame(56, (int) $kriteria->where('kategori', RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL)->sum('bobot'));
        $this->assertSame(40, (int) $kriteria->where('kategori', RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA)->sum('bobot'));
        $this->assertSame(24, (int) $kriteria->where('kategori', RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF)->sum('bobot'));
        $this->assertSame(24, (int) $kriteria->where('kategori', RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM)->sum('bobot'));
    }

    public function test_mkb_kritikalitas_calculator_matches_excel_simulasi_bcp_and_drp(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $calculator = app(MkbKritikalitasCalculator::class);
        $refs = RefKriteriaBia::orderBy('urutan_global')->get()->keyBy('urutan_global');

        // 1. Simulasi BCP (Sheet 5: 40.4 + 30.4 + 8.0 + 4.8 = 83.6 / 144 = 58.06% -> BCP)
        $skorBcp = [
            1 => 100, 2 => 100, 3 => 40, 4 => 100, 5 => 100, 6 => 40,
            7 => 40,  8 => 40,  9 => 40, 10 => 40, 11 => 40, 12 => 100,
            13 => 60, 14 => 100, 15 => 100, 16 => 60, 17 => 60, 18 => 100, 19 => 60, 20 => 60,
            21 => 20, 22 => 20,  23 => 20,  24 => 20, 25 => 60, 26 => 60,
            27 => 20, 28 => 20,  29 => 20,  30 => 20,
        ];

        $itemsBcp = [];
        foreach ($skorBcp as $urutan => $skor) {
            $ref = $refs[$urutan];
            $itemsBcp[] = [
                'kategori' => $ref->kategori,
                'bobot' => $ref->bobot,
                'skor_pilihan' => $skor,
            ];
        }

        $rekapBcp = $calculator->hitungRekap($itemsBcp);
        $this->assertEquals(40.40, $rekapBcp['skor_dampak_operasional']);
        $this->assertEquals(30.40, $rekapBcp['skor_ketergantungan_pengguna']);
        $this->assertEquals(8.00, $rekapBcp['skor_solusi_alternatif']);
        $this->assertEquals(4.80, $rekapBcp['skor_ketergantungan_sistem']);
        $this->assertEquals(83.60, $rekapBcp['total_nilai']);
        $this->assertEquals(58.06, $rekapBcp['persentase_nilai']);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_BCP, $rekapBcp['kesimpulan']);

        // 2. Simulasi DRP (Sheet 6: 40.4 + 34.4 + 14.4 + 12.0 = 101.2 / 144 = 70.28% -> DRP)
        $skorDrp = [
            1 => 100, 2 => 100, 3 => 40, 4 => 100, 5 => 100, 6 => 40,
            7 => 40,  8 => 40,  9 => 40, 10 => 40, 11 => 40, 12 => 100,
            13 => 100, 14 => 100, 15 => 100, 16 => 100, 17 => 60, 18 => 100, 19 => 60, 20 => 60,
            21 => 60,  22 => 60,  23 => 60,  24 => 60,  25 => 60, 26 => 60,
            27 => 60,  28 => 60,  29 => 60,  30 => 20,
        ];

        $itemsDrp = [];
        foreach ($skorDrp as $urutan => $skor) {
            $ref = $refs[$urutan];
            $itemsDrp[] = [
                'kategori' => $ref->kategori,
                'bobot' => $ref->bobot,
                'skor_pilihan' => $skor,
            ];
        }

        $rekapDrp = $calculator->hitungRekap($itemsDrp);
        $this->assertEquals(40.40, $rekapDrp['skor_dampak_operasional']);
        $this->assertEquals(34.40, $rekapDrp['skor_ketergantungan_pengguna']);
        $this->assertEquals(14.40, $rekapDrp['skor_solusi_alternatif']);
        $this->assertEquals(12.00, $rekapDrp['skor_ketergantungan_sistem']);
        $this->assertEquals(101.20, $rekapDrp['total_nilai']);
        $this->assertEquals(70.28, $rekapDrp['persentase_nilai']);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_DRP, $rekapDrp['kesimpulan']);
    }

    public function test_all_13_factories_and_eloquent_relationships_work_end_to_end(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $user = User::factory()->operator()->create();
        $layanan = Layanan::factory()->create(['created_by' => $user->id]);

        $konteks = MkbKonteks::factory()->ownedBy($user, $layanan)->create();

        // Tahap 1: Form 2..8.5
        MkbTim::factory()->timMkb()->create(['mkb_konteks_id' => $konteks->id]);
        MkbTim::factory()->tanggapInsiden()->create(['mkb_konteks_id' => $konteks->id]);
        MkbTim::factory()->pemulihanLayanan()->create(['mkb_konteks_id' => $konteks->id]);
        MkbTim::factory()->operasional()->create(['mkb_konteks_id' => $konteks->id]);

        MkbRencanaKomunikasi::factory()->create(['mkb_konteks_id' => $konteks->id]);
        MkbKontak::factory()->internal()->create(['mkb_konteks_id' => $konteks->id]);
        MkbKontak::factory()->eksternal()->create(['mkb_konteks_id' => $konteks->id]);

        MkbSumberDaya::factory()->sdm()->create(['mkb_konteks_id' => $konteks->id]);
        MkbSumberDaya::factory()->fasilitasOperasional()->create(['mkb_konteks_id' => $konteks->id]);
        MkbSumberDaya::factory()->tik()->create(['mkb_konteks_id' => $konteks->id]);
        MkbSumberDaya::factory()->eksternalTi()->create(['mkb_konteks_id' => $konteks->id]);

        MkbAksesTik::factory()->create(['mkb_konteks_id' => $konteks->id]);

        // Tahap 2: Form 9 & 10
        $kritikalitas = MkbKritikalitas::factory()->drp()->create(['mkb_konteks_id' => $konteks->id]);
        $refPertama = RefKriteriaBia::where('urutan_global', 1)->firstOrFail();
        MkbKritikalitasDetail::factory()->create([
            'mkb_kritikalitas_id' => $kritikalitas->id,
            'ref_kriteria_bia_id' => $refPertama->id,
        ]);

        $dampak = MkbAnalisisDampak::factory()->drp()->create(['mkb_konteks_id' => $konteks->id]);

        // Tahap 3: Form 11 (mewarisi kategori_keberlangsungan 'DRP' dari Form 10 secara otomatis)
        $strategi = MkbStrategiPemulihan::factory()->create([
            'mkb_analisis_dampak_id' => $dampak->id,
            'kategori_pemulihan' => null,
        ]);
        $this->assertSame('DRP', $strategi->kategori_pemulihan);

        // Tahap 4: Form 12 & 13
        $ujiCoba = MkbUjiCoba::factory()->forStrategi($strategi)->create();
        MkbUjiCobaLangkah::factory()->create(['mkb_uji_coba_id' => $ujiCoba->id]);
        MkbEvaluasi::factory()->create(['mkb_uji_coba_id' => $ujiCoba->id]);

        // Verifikasi Relasi dari MkbKonteks
        $this->assertCount(4, $konteks->tim);
        $this->assertCount(1, $konteks->timMkb);
        $this->assertCount(1, $konteks->timTanggapInsiden);
        $this->assertCount(1, $konteks->timPemulihanLayanan);
        $this->assertCount(1, $konteks->timOperasional);
        $this->assertCount(1, $konteks->rencanaKomunikasi);
        $this->assertCount(2, $konteks->kontak);
        $this->assertCount(4, $konteks->sumberDaya);
        $this->assertCount(1, $konteks->aksesTik);
        $this->assertNotNull($konteks->kritikalitas);
        $this->assertCount(1, $konteks->analisisDampak);
        $this->assertCount(1, $konteks->strategiPemulihan);
        $this->assertCount(1, $konteks->ujiCoba);
        $this->assertCount(1, $konteks->evaluasi);

        // Verifikasi SoftDeletes + deleted_by
        $this->actingAs($user);
        $ujiCoba->delete();
        $this->assertSoftDeleted('mkb_uji_coba', [
            'id' => $ujiCoba->id,
            'deleted_by' => $user->id,
        ]);
    }

    public function test_database_seeder_and_demo_data_seeder_run_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('ref_kriteria_bia', 30);

        $konteks = MkbKonteks::where('id_layanan_prioritas', 'LDP-DISKOMINFO-001')
            ->where('tahun_penilaian', 2025)
            ->firstOrFail();

        $this->assertNotNull($konteks->kritikalitas);
        $this->assertEquals(101.20, (float) $konteks->kritikalitas->total_nilai);
        $this->assertEquals(70.28, (float) $konteks->kritikalitas->persentase_nilai);
        $this->assertSame('DRP', $konteks->kritikalitas->kesimpulan);
        $this->assertSame(30, $konteks->kritikalitas->details()->count());
        $this->assertSame(3, $konteks->analisisDampak()->count());
        $this->assertSame(3, $konteks->strategiPemulihan()->count());
        $this->assertSame(3, $konteks->ujiCoba()->count());
        $this->assertSame(6, $konteks->ujiCoba->sum(fn ($u) => $u->langkah()->count()));
        $this->assertSame(3, $konteks->evaluasi()->count());
    }
}
