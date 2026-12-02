<?php

namespace Tests\Feature\System;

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
use App\Models\MpnAlihPengetahuan;
use App\Models\MpnEvaluasiIndikator;
use App\Models\MpnIndikatorCapaian;
use App\Models\MpnKonteks;
use App\Models\MpnPemanfaatan;
use App\Models\MpnPengetahuan;
use App\Models\MpnPengumpulan;
use App\Models\MpnRencanaDokumentasi;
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
use App\Models\MrIndikatorKinerja;
use App\Models\MrKolomTambahan;
use App\Models\MrKonteks;
use App\Models\MrLampiran;
use App\Models\MrLayananDigital;
use App\Models\MrPemantauanRisiko;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\MrRisiko;
use App\Models\MrRisikoPerlakuan;
use App\Models\MrRisikoResidual;
use App\Models\MrSasaranUpr;
use App\Models\MrStrukturPelaksana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_55_model_transaksional_dapat_dibuat_via_factory_secara_mandiri(): void
    {
        $models = [
            // Core (2)
            User::class,
            Layanan::class,

            // MR (11)
            MrKonteks::class,
            MrStrukturPelaksana::class,
            MrSasaranUpr::class,
            MrIndikatorKinerja::class,
            MrRisiko::class,
            MrRisikoPerlakuan::class,
            MrRisikoResidual::class,
            MrKolomTambahan::class,
            MrLayananDigital::class,
            MrPemantauanRisiko::class,
            MrLampiran::class,

            // MPN (8)
            MpnKonteks::class,
            MpnIndikatorCapaian::class,
            MpnEvaluasiIndikator::class,
            MpnPengetahuan::class,
            MpnRencanaDokumentasi::class,
            MpnPengumpulan::class,
            MpnPemanfaatan::class,
            MpnAlihPengetahuan::class,

            // MPR (16)
            MprKonteks::class,
            MprAnalisisPrioritas::class,
            MprPerubahan::class,
            MprAnalisisRisiko::class,
            MprAnalisisOrganisasi::class,
            MprOrgArea::class,
            MprPersetujuan::class,
            MprImplementasi::class,
            MprStrategi::class,
            MprSumberDaya::class,
            MprIndikatorKeberhasilan::class,
            MprStakeholder::class,
            MprKomunikasi::class,
            MprPelatihan::class,
            MprLogbook::class,
            MprEvaluasi::class,

            // MKB (13)
            MkbKonteks::class,
            MkbTim::class,
            MkbRencanaKomunikasi::class,
            MkbKontak::class,
            MkbSumberDaya::class,
            MkbAksesTik::class,
            MkbKritikalitas::class,
            MkbKritikalitasDetail::class,
            MkbAnalisisDampak::class,
            MkbStrategiPemulihan::class,
            MkbUjiCoba::class,
            MkbUjiCobaLangkah::class,
            MkbEvaluasi::class,

            // MRP (5)
            MrpKonteks::class,
            MrpPermintaanLayanan::class,
            MrpMasalah::class,
            MrpInsiden::class,
            MrpKueri::class,
        ];

        $this->assertCount(55, $models);

        foreach ($models as $modelClass) {
            $instance = $modelClass::factory()->create();
            $this->assertNotNull($instance->getKey(), "Gagal membuat instance via factory untuk {$modelClass}");
        }
    }

    public function test_state_tahun_2025_dan_observer_otomatis_berfungsi_pada_factory(): void
    {
        $operator = User::factory()->operator()->opd('Dinas Uji', 'UJI')->create();
        $layanan = Layanan::factory()->ownedBy($operator)->prioritas()->berjalan()->lengkap()->create();

        // MR Observer: besaran_risiko & auto-create MrLayananDigital
        $mrKonteks = MrKonteks::factory()->ownedBy($operator, $layanan)->tahun(2025)->create();
        $this->assertSame(2025, $mrKonteks->tahun_penilaian);

        $mrRisiko = MrRisiko::factory()->inKonteks($mrKonteks)->withLevels(4, 5)->create(['created_by' => $operator->id]);
        $this->assertSame(20, $mrRisiko->fresh()->besaran_risiko);
        $this->assertSame(1, $mrRisiko->fresh()->prioritas_risiko);

        MrKolomTambahan::factory()->prioritas()->create(['mr_risiko_id' => $mrRisiko->id]);
        $this->assertNotNull($mrRisiko->fresh()->layananDigital);

        // MPN Observer: auto-create MpnRencanaDokumentasi & rating_pengetahuan
        $mpnKonteks = MpnKonteks::factory()->ownedBy($operator, $layanan)->tahun(2025)->create();
        $this->assertSame(2025, $mpnKonteks->tahun_penilaian);

        $pengetahuanBelum = MpnPengetahuan::factory()->belumTerdokumentasi()->create([
            'mpn_konteks_id' => $mpnKonteks->id,
            'created_by'     => $operator->id,
        ]);
        $this->assertNotNull($pengetahuanBelum->fresh()->rencanaDokumentasi);

        $pengumpulan = MpnPengumpulan::factory()->dipublikasikan()->tahun(2025)->create([
            'mpn_pengetahuan_id' => $pengetahuanBelum->id,
        ]);
        MpnPemanfaatan::factory()->tahun(2025)->create(['mpn_pengumpulan_id' => $pengumpulan->id, 'rating' => 5]);
        MpnPemanfaatan::factory()->tahun(2025)->create(['mpn_pengumpulan_id' => $pengumpulan->id, 'rating' => 3]);
        $this->assertEquals(4.00, (float) $pengumpulan->fresh()->rating_pengetahuan);

        // MPR Observer: layanan_id sync & besaran_risiko
        $mprKonteks = MprKonteks::factory()->ownedBy($operator, $layanan)->tahun(2025)->create();
        $this->assertSame(2025, $mprKonteks->tahun_penilaian);

        $perubahan = MprPerubahan::factory()->tahun(2025)->create([
            'mpr_konteks_id' => $mprKonteks->id,
            'created_by'     => $operator->id,
        ]);
        $analisisRisiko = MprAnalisisRisiko::factory()->dariMr($mrRisiko)->create([
            'mpr_perubahan_id' => $perubahan->id,
            'created_by'       => $operator->id,
        ]);
        $this->assertSame($layanan->id, $analisisRisiko->fresh()->layanan_id);
        $this->assertSame(20, $analisisRisiko->fresh()->besaran_risiko);

        // MKB & MRP state tahun(2025)
        $mkbKonteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->tahun(2025)->create();
        $this->assertSame(2025, $mkbKonteks->tahun_penilaian);

        $mrpKonteks = MrpKonteks::factory()->ownedBy($operator, $layanan)->tahun(2025)->create();
        $this->assertSame(2025, $mrpKonteks->tahun_penilaian);

        $permintaan = MrpPermintaanLayanan::factory()->selesai()->tahun(2025)->create(['mrp_konteks_id' => $mrpKonteks->id]);
        $this->assertStringStartsWith('SR-2025-', $permintaan->id_request);

        $kueri = MrpKueri::factory()->selesai()->tahun(2025)->create(['mrp_konteks_id' => $mrpKonteks->id]);
        $this->assertStringStartsWith('Q-2025-', $kueri->id_kueri);
        $this->assertNotNull($kueri->realisasi_penyelesaian);

        $insiden = MrpInsiden::factory()->tahun(2025)->create(['mrp_konteks_id' => $mrpKonteks->id]);
        $this->assertStringStartsWith('INC-2025-', $insiden->id_insiden);
    }
}
