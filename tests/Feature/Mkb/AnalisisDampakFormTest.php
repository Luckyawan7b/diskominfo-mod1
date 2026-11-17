<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Mkb\Bia\AnalisisDampakForm;
use App\Livewire\Mkb\Bia\AnalisisDampakIndex;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKritikalitas;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class AnalisisDampakFormTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_admin_tidak_bisa_membuat_mengubah_atau_menghapus_analisis_dampak_403(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('mkb.dampak.index', $data->konteks))
            ->assertOk()
            ->assertDontSee('+ Buat Skenario Gangguan Baru');

        Livewire::actingAs($data->admin)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', false)
            ->call('createFromTemplate', 'server_aplikasi_gagal')
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->call('loadAllTemplates')
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->call('deleteDampak', $data->dampak->id)
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks, 'dampak' => $data->dampak])
            ->call('applyTemplate', 'internet_putus')
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks, 'dampak' => $data->dampak])
            ->call('save')
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks, 'dampak' => $data->dampak])
            ->call('deleteDampak')
            ->assertForbidden();
    }

    public function test_dampak_milik_konteks_lain_ditolak_404(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();
        $dampakLain = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $lain->konteks->id]);

        $this->actingAs($data->operator)
            ->get(route('mkb.dampak.form', [$data->konteks, $dampakLain]))
            ->assertNotFound();
    }

    public function test_mount_form_baru_mewarisi_kategori_drp_jika_kritikalitas_drp(): void
    {
        $data = $this->siapkanDataMkb();
        MkbKritikalitas::factory()->drp()->create(['mkb_konteks_id' => $data->konteks->id]);

        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks->fresh()])
            ->assertSet('kategori_keberlangsungan', 'DRP')
            ->assertSet('prioritas_pemulihan', 2);
    }

    public function test_index_create_from_template_dan_load_all_8_skenario_standar(): void
    {
        $data = $this->siapkanDataMkb();
        $data->dampak->forceDelete();

        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->call('createFromTemplate', 'pusat_data_down')
            ->assertHasNoErrors();

        $this->assertSame(1, $data->konteks->analisisDampak()->count());

        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->call('loadAllTemplates')
            ->assertDispatched('notify');

        $this->assertSame(9, $data->konteks->analisisDampak()->count());
    }

    public function test_form_apply_template_validasi_wajib_dan_simpan_baru_serta_update(): void
    {
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks])
            ->set('potensi_insiden', '')
            ->set('mtpd', '')
            ->set('rto', '')
            ->set('rpo', '')
            ->set('mbco', '')
            ->call('save')
            ->assertHasErrors([
                'potensi_insiden' => 'required',
                'mtpd' => 'required',
                'rto' => 'required',
                'rpo' => 'required',
                'mbco' => 'required',
            ]);

        $c->call('applyTemplate', 'database_rusak')
            ->assertDispatched('notify')
            ->set('rto', '90 Menit')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('mkb.dampak.index', $data->konteks));

        $this->assertDatabaseHas('mkb_analisis_dampak', [
            'mkb_konteks_id' => $data->konteks->id,
            'rto' => '90 Menit',
            'kategori_keberlangsungan' => 'DRP',
        ]);

        // Update existing dampak
        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks, 'dampak' => $data->dampak])
            ->set('mtpd', '3 Jam')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertSame('3 Jam', $data->dampak->fresh()->mtpd);
    }

    public function test_hapus_dampak_dari_index_dan_form_soft_delete_serta_anti_idor(): void
    {
        $data = $this->siapkanDataMkb();
        $dampakKedua = MkbAnalisisDampak::factory()->bcp()->create(['mkb_konteks_id' => $data->konteks->id]);
        $lain = $this->buatOperatorLainMkb();
        $dampakAsing = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $lain->konteks->id]);

        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->call('deleteDampak', $data->dampak->id)
            ->assertDispatched('notify');

        $this->assertSoftDeleted('mkb_analisis_dampak', ['id' => $data->dampak->id]);

        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakForm::class, ['konteks' => $data->konteks, 'dampak' => $dampakKedua])
            ->call('deleteDampak')
            ->assertRedirect(route('mkb.dampak.index', $data->konteks));

        $this->assertSoftDeleted('mkb_analisis_dampak', ['id' => $dampakKedua->id]);

        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($data->operator)
            ->test(AnalisisDampakIndex::class, ['konteks' => $data->konteks])
            ->call('deleteDampak', $dampakAsing->id);
    }
}
