<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Admin\TrashIndex;
use App\Livewire\Mkb\Bia\AnalisisDampakForm;
use App\Livewire\Mkb\Bia\AnalisisDampakIndex;
use App\Livewire\Mkb\Bia\KritikalitasForm;
use App\Livewire\Mkb\Konteks\KonteksMkbHub;
use App\Livewire\Mkb\Konteks\KonteksMkbIndex;
use App\Livewire\Mkb\PenetapanKonteks\PenetapanKonteksForm;
use App\Livewire\Mkb\Strategi\StrategiPemulihanForm;
use App\Livewire\Mkb\UjiCoba\UjiCobaForm;
use App\Livewire\Mkb\UjiCoba\UjiCobaIndex;
use App\Models\Layanan;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\MkbUjiCoba;
use App\Models\RefKriteriaBia;
use App\Models\User;
use App\Services\LayananRingkasanData;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MkbLivewireTest extends TestCase
{
    use RefreshDatabase;

    private function createOperatorAndLayanan(): array
    {
        $operator = User::factory()->operator()->create([
            'nama_dinas' => 'Dinas Komunikasi dan Informatika',
        ]);

        $layanan = Layanan::factory()->create([
            'created_by' => $operator->id,
            'nama_layanan' => 'Sistem Layanan Perizinan Digital',
            'unit_pelaksana' => 'Dinas Komunikasi dan Informatika',
            'deskripsi_layanan' => 'Layanan pengajuan izin elektronik.',
            'interoperabilitas' => true,
            'tujuan_integrasi' => 'Integrasi NIK Dukcapil dan TTE BSrE.',
        ]);

        return [$operator, $layanan];
    }

    public function test_operator_dapat_membuat_konteks_mkb_dan_membuka_hub(): void
    {
        [$operator, $layanan] = $this->createOperatorAndLayanan();
        session(['active_layanan_id' => $layanan->id]);

        Livewire::actingAs($operator)
            ->test(KonteksMkbIndex::class)
            ->set('newTahun', 2026)
            ->call('createKonteks')
            ->assertHasNoErrors();

        $konteks = MkbKonteks::firstOrFail();
        $this->assertSame($layanan->id, (int) $konteks->layanan_id);
        $this->assertSame(2026, (int) $konteks->tahun_penilaian);
        $this->assertSame('Sistem Layanan Perizinan Digital', $konteks->nama_layanan_prioritas);

        Livewire::actingAs($operator)
            ->test(KonteksMkbHub::class, ['konteks' => $konteks])
            ->assertStatus(200)
            ->assertSee('ASPEK 1: PENETAPAN KONTEKS')
            ->assertSee('ASPEK 2: ANALISIS DAMPAK BISNIS (BIA)')
            ->assertSee('ASPEK 3: STRATEGI PEMULIHAN (BCS)')
            ->assertSee('ASPEK 4: UJI COBA & EVALUASI');
    }

    public function test_aspek_1_penetapan_konteks_form_1_sampai_8_5_muat_template_dan_simpan(): void
    {
        [$operator, $layanan] = $this->createOperatorAndLayanan();
        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create();

        Livewire::actingAs($operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $konteks])
            ->set('nama_instansi', 'Dinas Kominfo Kota')
            ->set('nama_layanan_prioritas', 'Portal Layanan Warga')
            ->set('jenis_layanan', 'Publik')
            ->set('kategori_layanan', 'Sangat Kritis')
            ->set('pengguna_utama', 'Masyarakat Umum')
            ->set('jumlah_pengguna', '500 pemohon/hari')
            ->set('target_ola', '99% jam kerja')
            ->set('keterkaitan_ekosistem_pemdi', 'Ya')
            ->set('ekosistem_pemdi', 'Dukcapil & TTE')
            ->call('saveRuangLingkup')
            ->assertHasNoErrors()
            ->call('loadTemplateTim', MkbTim::JENIS_TIM_MKB)
            ->call('saveTim', MkbTim::JENIS_TIM_MKB)
            ->assertHasNoErrors()
            ->call('loadTemplateKomunikasi')
            ->call('saveKomunikasi')
            ->assertHasNoErrors()
            ->call('addKontakRow', 'internal')
            ->set('kontakBlocks.0.nama', 'Budi Santoso')
            ->set('kontakBlocks.0.jabatan', 'Koordinator Layanan')
            ->set('kontakBlocks.0.organisasi', 'Dinas Kominfo Kota')
            ->set('kontakBlocks.0.telepon', '08123456789')
            ->call('saveKontak')
            ->assertHasNoErrors()
            ->call('loadTemplateSumberDaya', MkbSumberDaya::KATEGORI_SDM)
            ->call('saveSumberDaya', MkbSumberDaya::KATEGORI_SDM)
            ->assertHasNoErrors()
            ->call('loadTemplateAksesTik')
            ->call('saveAksesTik')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mkb_konteks', [
            'id' => $konteks->id,
            'nama_layanan_prioritas' => 'Portal Layanan Warga',
        ]);
        $this->assertGreaterThanOrEqual(8, $konteks->tim()->where('jenis_tim', MkbTim::JENIS_TIM_MKB)->count());
        $this->assertGreaterThanOrEqual(5, $konteks->rencanaKomunikasi()->count());
        $this->assertSame(1, $konteks->kontak()->count());
        $this->assertGreaterThanOrEqual(3, $konteks->sumberDaya()->where('kategori', MkbSumberDaya::KATEGORI_SDM)->count());
        $this->assertGreaterThanOrEqual(3, $konteks->aksesTik()->count());
    }

    public function test_aspek_2a_kritikalitas_form_9_menghitung_dan_menyimpan_skor(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        [$operator, $layanan] = $this->createOperatorAndLayanan();
        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create();

        $firstKriteria = RefKriteriaBia::orderBy('urutan_global')->firstOrFail();

        Livewire::actingAs($operator)
            ->test(KritikalitasForm::class, ['konteks' => $konteks])
            ->call('selectOption', $firstKriteria->id, 't ≤ 3', 100)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mkb_kritikalitas', [
            'mkb_konteks_id' => $konteks->id,
        ]);
        $this->assertDatabaseHas('mkb_kritikalitas_detail', [
            'ref_kriteria_bia_id' => $firstKriteria->id,
            'pilihan' => 't ≤ 3',
            'skor_pilihan' => 100,
        ]);
    }

    public function test_alur_integrasi_aspek_2b_3_dan_4_dari_bia_ke_strategi_hingga_uji_coba_evaluasi(): void
    {
        [$operator, $layanan] = $this->createOperatorAndLayanan();
        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create();

        Livewire::actingAs($operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $konteks])
            ->call('createFromTemplate', 'server_aplikasi_gagal')
            ->assertHasNoErrors();

        $dampak = MkbAnalisisDampak::where('mkb_konteks_id', $konteks->id)->firstOrFail();
        $this->assertSame('DRP', $dampak->kategori_keberlangsungan);

        Livewire::actingAs($operator)
            ->test(AnalisisDampakForm::class, ['konteks' => $konteks, 'dampak' => $dampak])
            ->set('rto', '2 jam')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $konteks])
            ->call('copyFromSkenario', 0)
            ->call('saveStrategi', 0)
            ->assertHasNoErrors();

        $strategi = $dampak->fresh()->strategiPemulihan;
        $this->assertNotNull($strategi);
        $this->assertStringContainsString('Skenario 1', $strategi->langkah_pemulihan);

        Livewire::actingAs($operator)
            ->test(UjiCobaIndex::class, ['konteks' => $konteks])
            ->call('generateFromStrategi', $strategi->id)
            ->assertHasNoErrors();

        $ujiCoba = MkbUjiCoba::where('mkb_konteks_id', $konteks->id)->firstOrFail();
        $this->assertSame(5, $ujiCoba->langkah()->count());

        Livewire::actingAs($operator)
            ->test(UjiCobaForm::class, ['konteks' => $konteks, 'ujiCoba' => $ujiCoba])
            ->call('loadSampleEvaluasi')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, $ujiCoba->evaluasi()->count());
    }

    public function test_admin_melihat_mkb_dalam_mode_read_only_dan_mengelola_tempat_sampah(): void
    {
        [$operator, $layanan] = $this->createOperatorAndLayanan();
        $admin = User::factory()->admin()->create();
        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create();

        Livewire::actingAs($admin)
            ->test(PenetapanKonteksForm::class, ['konteks' => $konteks])
            ->assertViewHas('isEditable', false)
            ->call('saveRuangLingkup')
            ->assertForbidden();

        $ringkasan = app(LayananRingkasanData::class)->untuk($layanan);
        $this->assertTrue($ringkasan['modul']['mk']['aktif']);
        $this->assertSame(1, $ringkasan['mk']['konteks']);

        $konteks->delete();
        $this->assertSoftDeleted('mkb_konteks', ['id' => $konteks->id]);

        Livewire::actingAs($admin)
            ->test(TrashIndex::class)
            ->set('activeTab', 'mkb_konteks')
            ->call('restore', 'mkb_konteks', $konteks->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mkb_konteks', [
            'id' => $konteks->id,
            'deleted_at' => null,
        ]);
    }

    public function test_operator_dapat_menghapus_kartu_dan_atribut_di_seluruh_modul_mkb_dengan_notifikasi(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        [$operator, $layanan] = $this->createOperatorAndLayanan();
        session(['active_layanan_id' => $layanan->id]);

        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create();

        $penetapan = Livewire::actingAs($operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $konteks])
            ->call('loadTemplateTim', MkbTim::JENIS_TIM_MKB)
            ->call('loadTemplateKomunikasi')
            ->call('addKontakRow', 'internal')
            ->set('kontakBlocks.0.nama', 'Budi Santoso')
            ->set('kontakBlocks.0.jabatan', 'Koordinator Layanan')
            ->set('kontakBlocks.0.organisasi', 'Dinas Kominfo Kota')
            ->set('kontakBlocks.0.telepon', '08123456789')
            ->call('saveKontak')
            ->call('loadTemplateSumberDaya', MkbSumberDaya::KATEGORI_SDM)
            ->call('loadTemplateAksesTik');

        $initialTimCount = $konteks->tim()->where('jenis_tim', MkbTim::JENIS_TIM_MKB)->count();
        $initialKomCount = $konteks->rencanaKomunikasi()->count();
        $initialSdCount = $konteks->sumberDaya()->where('kategori', MkbSumberDaya::KATEGORI_SDM)->count();
        $initialTikCount = $konteks->aksesTik()->count();

        $penetapan
            ->call('removeTimRow', MkbTim::JENIS_TIM_MKB, 0)
            ->assertDispatched('notify')
            ->call('removeKomunikasiRow', 0)
            ->assertDispatched('notify')
            ->call('removeKontakRow', 0)
            ->assertDispatched('notify')
            ->call('removeSumberDayaRow', MkbSumberDaya::KATEGORI_SDM, 0)
            ->assertDispatched('notify')
            ->call('removeAksesTikRow', 0)
            ->assertDispatched('notify');

        $this->assertSame($initialTimCount - 1, $konteks->tim()->where('jenis_tim', MkbTim::JENIS_TIM_MKB)->count());
        $this->assertSame($initialKomCount - 1, $konteks->rencanaKomunikasi()->count());
        $this->assertSame(0, $konteks->kontak()->count());
        $this->assertSame($initialSdCount - 1, $konteks->sumberDaya()->where('kategori', MkbSumberDaya::KATEGORI_SDM)->count());
        $this->assertSame($initialTikCount - 1, $konteks->aksesTik()->count());

        $firstKriteria = RefKriteriaBia::orderBy('urutan_global')->firstOrFail();
        Livewire::actingAs($operator)
            ->test(KritikalitasForm::class, ['konteks' => $konteks])
            ->call('selectOption', $firstKriteria->id, 't ≤ 3', 100)
            ->call('save')
            ->call('clearOption', $firstKriteria->id)
            ->assertDispatched('notify');

        $this->assertDatabaseMissing('mkb_kritikalitas_detail', [
            'ref_kriteria_bia_id' => $firstKriteria->id,
        ]);

        Livewire::actingAs($operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $konteks])
            ->call('createFromTemplate', 'server_aplikasi_gagal')
            ->call('createFromTemplate', 'perangkat_kerja_rusak');

        $dampaks = MkbAnalisisDampak::where('mkb_konteks_id', $konteks->id)->orderBy('id')->get();
        $this->assertCount(2, $dampaks);

        Livewire::actingAs($operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $konteks])
            ->call('copyFromSkenario', 0)
            ->call('saveStrategi', 0)
            ->assertHasNoErrors()
            ->call('deleteStrategi', 0)
            ->assertDispatched('notify');

        $this->assertNull($dampaks[0]->fresh()->strategiPemulihan);

        Livewire::actingAs($operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $konteks])
            ->call('copyFromSkenario', 0)
            ->call('saveStrategi', 0);

        $strategi = $dampaks[0]->fresh()->strategiPemulihan;

        Livewire::actingAs($operator)
            ->test(UjiCobaIndex::class, ['konteks' => $konteks])
            ->call('generateFromStrategi', $strategi->id);

        $ujiCoba = MkbUjiCoba::where('mkb_konteks_id', $konteks->id)->firstOrFail();
        $this->assertSame(5, $ujiCoba->langkah()->count());

        Livewire::actingAs($operator)
            ->test(UjiCobaForm::class, ['konteks' => $konteks, 'ujiCoba' => $ujiCoba])
            ->call('loadSampleEvaluasi')
            ->call('removeLangkahRow', 0)
            ->assertDispatched('notify')
            ->call('removeEvaluasiRow', 0)
            ->assertDispatched('notify');

        $this->assertSame(4, $ujiCoba->langkah()->count());
        $this->assertSame(0, $ujiCoba->evaluasi()->count());

        Livewire::actingAs($operator)
            ->test(UjiCobaIndex::class, ['konteks' => $konteks])
            ->call('deleteUjiCoba', $ujiCoba->id)
            ->assertDispatched('notify');

        $this->assertSoftDeleted('mkb_uji_coba', ['id' => $ujiCoba->id]);

        Livewire::actingAs($operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $konteks])
            ->call('deleteDampak', $dampaks[0]->id)
            ->assertDispatched('notify');

        $this->assertSoftDeleted('mkb_analisis_dampak', ['id' => $dampaks[0]->id]);

        Livewire::actingAs($operator)
            ->test(AnalisisDampakForm::class, ['konteks' => $konteks, 'dampak' => $dampaks[1]])
            ->call('deleteDampak')
            ->assertRedirect(route('mkb.dampak.index', $konteks));

        $this->assertSoftDeleted('mkb_analisis_dampak', ['id' => $dampaks[1]->id]);

        Livewire::actingAs($operator)
            ->test(KonteksMkbIndex::class)
            ->call('deleteKonteks', $konteks->id)
            ->assertDispatched('notify');

        $this->assertSoftDeleted('mkb_konteks', ['id' => $konteks->id]);
    }
}
