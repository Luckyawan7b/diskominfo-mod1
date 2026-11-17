<?php

namespace Tests\Feature\Mkb;

use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\RefKriteriaBia;
use App\Services\MkbKritikalitasCalculator;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MkbKritikalitasCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public static function kombinasiBobotDanSkor(): array
    {
        return [
            'bobot_0_skor_100' => [0, 100, 0.0],
            'bobot_2_skor_20' => [2, 20, 0.4],
            'bobot_4_skor_40' => [4, 40, 1.6],
            'bobot_6_skor_60' => [6, 60, 3.6],
            'bobot_8_skor_80' => [8, 80, 6.4],
            'bobot_10_skor_100' => [10, 100, 10.0],
        ];
    }

    #[DataProvider('kombinasiBobotDanSkor')]
    public function test_hitung_nilai_tertimbang_dengan_berbagai_bobot_dan_skor(int $bobot, int $skor, float $ekspektasi): void
    {
        $calculator = app(MkbKritikalitasCalculator::class);

        $this->assertSame($ekspektasi, $calculator->hitungNilaiTertimbang($bobot, $skor));
    }

    public static function batasKesimpulanKritikalitas(): array
    {
        return [
            'persentase_0_non_bcp_drp' => [0.0, MkbKritikalitas::KESIMPULAN_NON_BCP_DRP],
            'persentase_39_99_batas_atas_non_bcp_drp' => [39.99, MkbKritikalitas::KESIMPULAN_NON_BCP_DRP],
            'persentase_40_00_batas_bawah_bcp' => [40.00, MkbKritikalitas::KESIMPULAN_BCP],
            'persentase_69_99_batas_atas_bcp' => [69.99, MkbKritikalitas::KESIMPULAN_BCP],
            'persentase_70_00_batas_bawah_drp' => [70.00, MkbKritikalitas::KESIMPULAN_DRP],
            'persentase_100_00_drp_maksimal' => [100.00, MkbKritikalitas::KESIMPULAN_DRP],
        ];
    }

    #[DataProvider('batasKesimpulanKritikalitas')]
    public function test_tentukan_kesimpulan_boundary_value_analysis(float $persentase, string $ekspektasi): void
    {
        $calculator = app(MkbKritikalitasCalculator::class);

        $this->assertSame($ekspektasi, $calculator->tentukanKesimpulan($persentase));
    }

    public function test_hitung_rekap_simulasi_bcp_sesuai_rumus_excel(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $calculator = app(MkbKritikalitasCalculator::class);
        $refs = RefKriteriaBia::orderBy('urutan_global')->get()->keyBy('urutan_global');

        $skorBcp = [
            1 => 100, 2 => 100, 3 => 40, 4 => 100, 5 => 100, 6 => 40,
            7 => 40,  8 => 40,  9 => 40, 10 => 40, 11 => 40, 12 => 100,
            13 => 60, 14 => 100, 15 => 100, 16 => 60, 17 => 60, 18 => 100, 19 => 60, 20 => 60,
            21 => 20, 22 => 20,  23 => 20,  24 => 20, 25 => 60, 26 => 60,
            27 => 20, 28 => 20,  29 => 20,  30 => 20,
        ];

        $items = [];
        foreach ($skorBcp as $urutan => $skor) {
            $ref = $refs[$urutan];
            $items[] = [
                'kategori' => $ref->kategori,
                'bobot' => $ref->bobot,
                'skor_pilihan' => $skor,
            ];
        }

        $rekap = $calculator->hitungRekap($items);

        $this->assertEquals(40.40, $rekap['skor_dampak_operasional']);
        $this->assertEquals(30.40, $rekap['skor_ketergantungan_pengguna']);
        $this->assertEquals(8.00, $rekap['skor_solusi_alternatif']);
        $this->assertEquals(4.80, $rekap['skor_ketergantungan_sistem']);
        $this->assertEquals(83.60, $rekap['total_nilai']);
        $this->assertEquals(58.06, $rekap['persentase_nilai']);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_BCP, $rekap['kesimpulan']);
    }

    public function test_hitung_rekap_simulasi_drp_sesuai_rumus_excel(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $calculator = app(MkbKritikalitasCalculator::class);
        $refs = RefKriteriaBia::orderBy('urutan_global')->get()->keyBy('urutan_global');

        $skorDrp = [
            1 => 100, 2 => 100, 3 => 40, 4 => 100, 5 => 100, 6 => 40,
            7 => 40,  8 => 40,  9 => 40, 10 => 40, 11 => 40, 12 => 100,
            13 => 100, 14 => 100, 15 => 100, 16 => 100, 17 => 60, 18 => 100, 19 => 60, 20 => 60,
            21 => 60,  22 => 60,  23 => 60,  24 => 60,  25 => 60, 26 => 60,
            27 => 60,  28 => 60,  29 => 60,  30 => 20,
        ];

        $items = [];
        foreach ($skorDrp as $urutan => $skor) {
            $ref = $refs[$urutan];
            $items[] = [
                'kategori' => $ref->kategori,
                'bobot' => $ref->bobot,
                'skor_pilihan' => $skor,
            ];
        }

        $rekap = $calculator->hitungRekap($items);

        $this->assertEquals(40.40, $rekap['skor_dampak_operasional']);
        $this->assertEquals(34.40, $rekap['skor_ketergantungan_pengguna']);
        $this->assertEquals(14.40, $rekap['skor_solusi_alternatif']);
        $this->assertEquals(12.00, $rekap['skor_ketergantungan_sistem']);
        $this->assertEquals(101.20, $rekap['total_nilai']);
        $this->assertEquals(70.28, $rekap['persentase_nilai']);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_DRP, $rekap['kesimpulan']);
    }

    public function test_hitung_rekap_item_kosong_dan_kategori_tidak_dikenal_diabaikan(): void
    {
        $calculator = app(MkbKritikalitasCalculator::class);

        $rekap = $calculator->hitungRekap([
            ['kategori' => null, 'bobot' => 10, 'skor_pilihan' => 100],
            ['kategori' => 'kategori_asing', 'bobot' => 10, 'skor_pilihan' => 100],
        ]);

        $this->assertEquals(0.0, $rekap['total_nilai']);
        $this->assertEquals(0.0, $rekap['persentase_nilai']);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_NON_BCP_DRP, $rekap['kesimpulan']);
    }

    public function test_hitung_rekap_mendukung_input_objek_dan_nilai_tertimbang_langsung(): void
    {
        $calculator = app(MkbKritikalitasCalculator::class);

        $rekap = $calculator->hitungRekap([
            (object) [
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'nilai_tertimbang' => 45.0,
            ],
            (object) [
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'nilai_tertimbang' => 27.0,
            ],
        ]);

        $this->assertEquals(45.0, $rekap['skor_dampak_operasional']);
        $this->assertEquals(27.0, $rekap['skor_ketergantungan_pengguna']);
        $this->assertEquals(72.0, $rekap['total_nilai']);
        $this->assertEquals(50.0, $rekap['persentase_nilai']);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_BCP, $rekap['kesimpulan']);
    }

    public function test_sinkronkan_header_menghitung_ulang_dan_menyimpan_ke_database(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $konteks = MkbKonteks::factory()->create();
        $kritikalitas = MkbKritikalitas::factory()->create([
            'mkb_konteks_id' => $konteks->id,
            'total_nilai' => 0,
            'persentase_nilai' => 0,
            'kesimpulan' => MkbKritikalitas::KESIMPULAN_NON_BCP_DRP,
        ]);

        foreach (RefKriteriaBia::all() as $ref) {
            MkbKritikalitasDetail::create([
                'mkb_kritikalitas_id' => $kritikalitas->id,
                'ref_kriteria_bia_id' => $ref->id,
                'pilihan' => 'Tinggi',
                'skor_pilihan' => 100,
                'bobot' => $ref->bobot,
                'nilai_tertimbang' => ($ref->bobot / 100) * 100,
            ]);
        }

        $calculator = app(MkbKritikalitasCalculator::class);
        $updated = $calculator->sinkronkanHeader($kritikalitas);

        $this->assertEquals(144.0, (float) $updated->total_nilai);
        $this->assertEquals(100.0, (float) $updated->persentase_nilai);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_DRP, $updated->kesimpulan);
    }
}
