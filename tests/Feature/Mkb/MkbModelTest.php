<?php

namespace Tests\Feature\Mkb;

use App\Contracts\HasLayananContext;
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
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MkbModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_strategi_pemulihan_mewarisi_kategori_otomatis_dari_analisis_dampak_saat_kosong(): void
    {
        $dampak = MkbAnalisisDampak::factory()->drp()->create();

        $strategi = MkbStrategiPemulihan::factory()->create([
            'mkb_analisis_dampak_id' => $dampak->id,
            'kategori_pemulihan' => null,
        ]);

        $this->assertSame('DRP', $strategi->kategori_pemulihan);
        $this->assertTrue($strategi->analisisDampak->is($dampak));
    }

    public function test_strategi_pemulihan_mempertahankan_kategori_eksplisit_jika_diisi(): void
    {
        $dampak = MkbAnalisisDampak::factory()->bcp()->create();

        $strategi = MkbStrategiPemulihan::factory()->create([
            'mkb_analisis_dampak_id' => $dampak->id,
            'kategori_pemulihan' => 'Hybrid',
        ]);

        $this->assertSame('Hybrid', $strategi->kategori_pemulihan);
    }

    public function test_factory_dan_relasi_eloquent_13_model_mkb_terhubung_lengkap(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);

        $user = User::factory()->operator()->create();
        $layanan = Layanan::factory()->create(['created_by' => $user->id]);
        $konteks = MkbKonteks::factory()->ownedBy($user, $layanan)->create();

        $tim1 = MkbTim::factory()->timMkb()->create(['mkb_konteks_id' => $konteks->id]);
        MkbTim::factory()->tanggapInsiden()->create(['mkb_konteks_id' => $konteks->id]);
        MkbTim::factory()->pemulihanLayanan()->create(['mkb_konteks_id' => $konteks->id]);
        MkbTim::factory()->operasional()->create(['mkb_konteks_id' => $konteks->id]);

        $kom = MkbRencanaKomunikasi::factory()->create(['mkb_konteks_id' => $konteks->id]);
        $kontakInt = MkbKontak::factory()->internal()->create(['mkb_konteks_id' => $konteks->id]);
        MkbKontak::factory()->eksternal()->create(['mkb_konteks_id' => $konteks->id]);

        $sdm = MkbSumberDaya::factory()->sdm()->create(['mkb_konteks_id' => $konteks->id]);
        MkbSumberDaya::factory()->fasilitasOperasional()->create(['mkb_konteks_id' => $konteks->id]);
        MkbSumberDaya::factory()->tik()->create(['mkb_konteks_id' => $konteks->id]);
        MkbSumberDaya::factory()->eksternalTi()->create(['mkb_konteks_id' => $konteks->id]);

        $akses = MkbAksesTik::factory()->create(['mkb_konteks_id' => $konteks->id]);

        $kritikalitas = MkbKritikalitas::factory()->drp()->create(['mkb_konteks_id' => $konteks->id]);
        $refPertama = RefKriteriaBia::where('urutan_global', 1)->firstOrFail();
        $detail = MkbKritikalitasDetail::factory()->create([
            'mkb_kritikalitas_id' => $kritikalitas->id,
            'ref_kriteria_bia_id' => $refPertama->id,
        ]);

        $dampak = MkbAnalisisDampak::factory()->drp()->create(['mkb_konteks_id' => $konteks->id]);
        $strategi = MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampak->id]);
        $ujiCoba = MkbUjiCoba::factory()->forStrategi($strategi)->create();
        $langkah = MkbUjiCobaLangkah::factory()->create(['mkb_uji_coba_id' => $ujiCoba->id]);
        $evaluasi = MkbEvaluasi::factory()->create(['mkb_uji_coba_id' => $ujiCoba->id]);

        $this->assertCount(4, $konteks->tim);
        $this->assertCount(1, $konteks->timMkb);
        $this->assertCount(1, $konteks->timTanggapInsiden);
        $this->assertCount(1, $konteks->timPemulihanLayanan);
        $this->assertCount(1, $konteks->timOperasional);
        $this->assertCount(1, $konteks->rencanaKomunikasi);
        $this->assertCount(2, $konteks->kontak);
        $this->assertCount(4, $konteks->sumberDaya);
        $this->assertCount(1, $konteks->sumberDayaSdm);
        $this->assertCount(1, $konteks->sumberDayaFasilitas);
        $this->assertCount(1, $konteks->sumberDayaTik);
        $this->assertCount(1, $konteks->sumberDayaEksternalTi);
        $this->assertCount(1, $konteks->aksesTik);
        $this->assertNotNull($konteks->kritikalitas);
        $this->assertCount(1, $konteks->analisisDampak);
        $this->assertCount(1, $konteks->strategiPemulihan);
        $this->assertCount(1, $konteks->ujiCoba);
        $this->assertCount(1, $konteks->evaluasi);

        // Relasi balik (belongsTo)
        $this->assertTrue($tim1->konteks->is($konteks));
        $this->assertTrue($kom->konteks->is($konteks));
        $this->assertTrue($kontakInt->konteks->is($konteks));
        $this->assertTrue($sdm->konteks->is($konteks));
        $this->assertTrue($akses->konteks->is($konteks));
        $this->assertTrue($kritikalitas->konteks->is($konteks));
        $this->assertTrue($detail->kritikalitas->is($kritikalitas));
        $this->assertTrue($detail->kriteriaBia->is($refPertama));
        $this->assertCount(1, $refPertama->kritikalitasDetails);
        $this->assertTrue($dampak->konteks->is($konteks));
        $this->assertTrue($ujiCoba->konteks->is($konteks));
        $this->assertTrue($ujiCoba->strategiPemulihan->is($strategi));
        $this->assertCount(1, $strategi->ujiCoba);
        $this->assertTrue($langkah->ujiCoba->is($ujiCoba));
        $this->assertTrue($evaluasi->ujiCoba->is($ujiCoba));
    }

    public function test_konteks_implementasi_has_layanan_context_dan_editable_by_operator(): void
    {
        $user = User::factory()->operator()->create();
        $layanan = Layanan::factory()->create(['created_by' => $user->id]);
        $konteks = MkbKonteks::factory()->ownedBy($user, $layanan)->create();

        $this->assertInstanceOf(HasLayananContext::class, $konteks);
        $this->assertTrue($konteks->isEditableByOperator());
        $this->assertTrue($konteks->creator->is($user));
        $this->assertTrue($konteks->layanan->is($layanan));
    }

    public function test_soft_delete_mencatat_deleted_by_dan_force_delete_melewati_hook(): void
    {
        $user = User::factory()->operator()->create();
        $layanan = Layanan::factory()->create(['created_by' => $user->id]);
        $konteks = MkbKonteks::factory()->ownedBy($user, $layanan)->create();
        $dampak = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $konteks->id]);
        $ujiCoba = MkbUjiCoba::factory()->create(['mkb_konteks_id' => $konteks->id]);

        $this->actingAs($user);
        $dampak->delete();
        $ujiCoba->delete();

        $this->assertTrue($dampak->fresh()->deletedBy->is($user));
        $this->assertTrue($ujiCoba->fresh()->deletedBy->is($user));

        $ujiCoba->forceDelete();
        $this->assertDatabaseMissing('mkb_uji_coba', ['id' => $ujiCoba->id]);
    }
}
