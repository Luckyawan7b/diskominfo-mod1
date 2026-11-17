<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Mkb\UjiCoba\UjiCobaForm;
use App\Livewire\Mkb\UjiCoba\UjiCobaIndex;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class UjiCobaEvaluasiFormTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_admin_tidak_bisa_membuat_mengubah_atau_menghapus_uji_coba_403(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('mkb.uji-coba.index', $data->konteks))
            ->assertOk()
            ->assertDontSee('+ Buat Skenario Uji Coba Baru');

        Livewire::actingAs($data->admin)
            ->test(UjiCobaIndex::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', false)
            ->call('generateFromStrategi', $data->strategi->id)
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(UjiCobaIndex::class, ['konteks' => $data->konteks])
            ->call('deleteUjiCoba', $data->ujiCoba->id)
            ->assertForbidden();

        foreach ([
            ['addLangkahRow'],
            ['removeLangkahRow', 0],
            ['loadStandardLangkah'],
            ['addEvaluasiRow'],
            ['removeEvaluasiRow', 0],
            ['loadSampleEvaluasi'],
            ['save'],
            ['deleteUjiCoba'],
        ] as $callArgs) {
            $method = array_shift($callArgs);
            Livewire::actingAs($data->admin)
                ->test(UjiCobaForm::class, ['konteks' => $data->konteks, 'ujiCoba' => $data->ujiCoba])
                ->call($method, ...$callArgs)
                ->assertForbidden();
        }
    }

    public function test_uji_coba_milik_konteks_lain_ditolak_404_dan_strategi_lintas_konteks_ditolak(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();
        $dampakLain = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $lain->konteks->id]);
        $strategiLain = MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampakLain->id]);
        $ujiLain = MkbUjiCoba::factory()->forStrategi($strategiLain)->create(['mkb_konteks_id' => $lain->konteks->id]);

        $this->actingAs($data->operator)
            ->get(route('mkb.uji-coba.form', [$data->konteks, $ujiLain]))
            ->assertNotFound();

        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($data->operator)
            ->test(UjiCobaIndex::class, ['konteks' => $data->konteks])
            ->call('generateFromStrategi', $strategiLain->id);
    }

    public function test_index_generate_from_strategi_membuat_uji_coba_5_langkah_dan_evaluasi_otomatis(): void
    {
        $data = $this->siapkanDataMkb();
        $data->ujiCoba->delete(); // soft delete UCB-DRP-01

        Livewire::actingAs($data->operator)
            ->test(UjiCobaIndex::class, ['konteks' => $data->konteks])
            ->call('generateFromStrategi', $data->strategi->id)
            ->assertHasNoErrors();

        $baru = MkbUjiCoba::where('mkb_konteks_id', $data->konteks->id)->latest('id')->firstOrFail();
        // Karena sudah ada 1 soft-deleted, nomor urut berikutnya harus 02 (anti-reuse soft delete)
        $this->assertSame('UCB-DRP-02', $baru->kode_referensi);
        $this->assertSame(5, $baru->langkah()->count());
        $this->assertSame(1, $baru->evaluasi()->count());
    }

    public function test_form_pilih_strategi_sinkronisasi_otomatis_dan_proteksi_idor_strategi_saat_simpan(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();
        $dampakAsing = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $lain->konteks->id]);
        $strategiAsing = MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampakAsing->id]);

        $c = Livewire::actingAs($data->operator)
            ->test(UjiCobaForm::class, ['konteks' => $data->konteks])
            ->set('mkb_strategi_pemulihan_id', $data->strategi->id)
            ->assertDispatched('notify')
            ->assertSet('kode_referensi', 'UCB-DRP-02');

        $this->assertCount(5, $c->get('langkahRows'));

        // Percobaan menyuntikkan mkb_strategi_pemulihan_id milik konteks lain saat simpan
        $c->set('mkb_strategi_pemulihan_id', $strategiAsing->id)
            ->call('save')
            ->assertHasNoErrors();

        $tersimpan = MkbUjiCoba::where('mkb_konteks_id', $data->konteks->id)->where('kode_referensi', 'UCB-DRP-02')->firstOrFail();
        $this->assertNull($tersimpan->mkb_strategi_pemulihan_id);
    }

    public function test_manajemen_baris_langkah_dan_evaluasi_tambah_template_idempoten_dan_hapus(): void
    {
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(UjiCobaForm::class, ['konteks' => $data->konteks, 'ujiCoba' => $data->ujiCoba])
            ->call('loadStandardLangkah')
            ->assertDispatched('notify')
            ->call('loadSampleEvaluasi')
            ->assertDispatched('notify')
            // Panggilan kedua loadSampleEvaluasi bersifat idempoten (tidak menggandakan baris yang sama)
            ->call('loadSampleEvaluasi');

        $this->assertSame(5, $data->ujiCoba->langkah()->count());
        $this->assertSame(1, $data->ujiCoba->evaluasi()->count());

        $c->call('removeLangkahRow', 0)
            ->assertDispatched('notify')
            ->call('removeEvaluasiRow', 0)
            ->assertDispatched('notify');

        $this->assertSame(4, $data->ujiCoba->langkah()->count());
        $this->assertSame(1, $data->ujiCoba->langkah()->first()->urutan);
        $this->assertSame(0, $data->ujiCoba->evaluasi()->count());
    }

    public function test_validasi_dan_simpan_formulir_12_dan_13_serta_hapus_uji_coba(): void
    {
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(UjiCobaForm::class, ['konteks' => $data->konteks, 'ujiCoba' => $data->ujiCoba])
            ->set('kode_referensi', '')
            ->set('judul_skenario', '')
            ->set('daftar_insiden', '')
            ->call('addLangkahRow')
            ->call('addEvaluasiRow')
            ->call('save')
            ->assertHasErrors([
                'kode_referensi' => 'required',
                'judul_skenario' => 'required',
                'daftar_insiden' => 'required',
                'langkahRows.0.tujuan_langkah' => 'required',
                'evaluasiRows.0.hasil_uji_ringkasan' => 'required',
            ]);

        $c->set('kode_referensi', 'UCB-DRP-01')
            ->set('judul_skenario', 'Simulasi Failover Pusat Data')
            ->set('daftar_insiden', 'Gangguan listrik pusat data utama')
            ->set('langkahRows.0.tujuan_langkah', 'Mengarahkan DNS ke DRC')
            ->set('langkahRows.0.aktivitas', 'Switchover DNS')
            ->set('langkahRows.0.aksi_detail', 'Update A record domain layanan')
            ->set('langkahRows.0.output_diharapkan', 'Trafik masuk ke DRC')
            ->set('evaluasiRows.0.hasil_uji_ringkasan', 'Berhasil dalam 40 menit')
            ->set('evaluasiRows.0.pembelajaran', 'Otomasi skrip DNS mempercepat failover')
            ->set('evaluasiRows.0.rekomendasi_perbaikan', 'Rutin uji tiap 6 bulan')
            ->set('evaluasiRows.0.jenis_perbaikan', 'SOP & Otomasi')
            ->set('evaluasiRows.0.penanggung_jawab', 'Kabid Aptika')
            ->set('evaluasiRows.0.target_waktu', 'Semester Depan')
            ->set('evaluasiRows.0.status_tindak_lanjut', 'Selesai')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertSame(1, $data->ujiCoba->fresh()->langkah()->count());
        $this->assertSame(1, $data->ujiCoba->fresh()->evaluasi()->count());

        // Hapus Uji Coba dari form
        $c->call('deleteUjiCoba')
            ->assertRedirect(route('mkb.uji-coba.index', $data->konteks));

        $this->assertSoftDeleted('mkb_uji_coba', ['id' => $data->ujiCoba->id]);
    }
}
