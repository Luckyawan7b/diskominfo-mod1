<?php

namespace Tests\Feature\Mkb;

use App\Models\MkbKonteks;
use App\Models\RefKriteriaBia;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MkbSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_ref_kriteria_bia_seeder_idempoten_dijalankan_dua_kali(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $pertama = RefKriteriaBia::count();

        $this->seed(RefKriteriaBiaSeeder::class);
        $kedua = RefKriteriaBia::count();

        $this->assertSame(30, $pertama);
        $this->assertSame($pertama, $kedua);
    }

    public function test_jumlah_30_kriteria_dan_total_bobot_144_terbagi_4_kategori(): void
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

    public function test_struktur_opsi_pilihan_dan_urutan_global_kriteria_bia_valid(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $kriteria = RefKriteriaBia::orderBy('urutan_global')->get();
        $this->assertSame(range(1, 30), $kriteria->pluck('urutan_global')->all());

        foreach ($kriteria as $item) {
            $this->assertIsArray($item->opsi_pilihan);
            $this->assertNotEmpty($item->opsi_pilihan);
            $this->assertArrayHasKey('label', $item->opsi_pilihan[0]);
            $this->assertArrayHasKey('skor', $item->opsi_pilihan[0]);
        }
    }

    public function test_demo_data_seeder_membuat_data_mkb_lengkap_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('ref_kriteria_bia', 30);

        $konteksDrp = MkbKonteks::where('id_layanan_prioritas', 'LDP-DISKOMINFO-001')
            ->where('tahun_penilaian', 2025)
            ->firstOrFail();

        $this->assertNotNull($konteksDrp->kritikalitas);
        $this->assertEquals(101.20, (float) $konteksDrp->kritikalitas->total_nilai);
        $this->assertEquals(70.28, (float) $konteksDrp->kritikalitas->persentase_nilai);
        $this->assertSame('DRP', $konteksDrp->kritikalitas->kesimpulan);
        $this->assertSame(30, $konteksDrp->kritikalitas->details()->count());
        $this->assertSame(3, $konteksDrp->analisisDampak()->count());
        $this->assertSame(3, $konteksDrp->strategiPemulihan()->count());
        $this->assertSame(3, $konteksDrp->ujiCoba()->count());
        $this->assertSame(6, $konteksDrp->ujiCoba->sum(fn ($u) => $u->langkah()->count()));
        $this->assertSame(3, $konteksDrp->evaluasi()->count());

        $konteksBcp = MkbKonteks::where('id_layanan_prioritas', 'LDP-BAPPEDA-001')
            ->where('tahun_penilaian', 2025)
            ->firstOrFail();

        $this->assertSame('BCP', $konteksBcp->kritikalitas?->kesimpulan);
        $this->assertSame(30, $konteksBcp->kritikalitas?->details()->count());
        $this->assertSame(2, $konteksBcp->analisisDampak()->count());
        $this->assertSame(2, $konteksBcp->strategiPemulihan()->count());
        $this->assertSame(2, $konteksBcp->ujiCoba()->count());
        $this->assertSame(2, $konteksBcp->evaluasi()->count());

        $konteksSebagian = MkbKonteks::where('id_layanan_prioritas', 'LDP-DINKES-001')
            ->where('tahun_penilaian', 2025)
            ->firstOrFail();

        $this->assertNull($konteksSebagian->kritikalitas);
        $this->assertSame(0, $konteksSebagian->analisisDampak()->count());
    }
}
