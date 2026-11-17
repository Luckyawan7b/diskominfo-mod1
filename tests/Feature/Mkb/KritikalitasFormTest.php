<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Mkb\Bia\KritikalitasForm;
use App\Models\MkbKritikalitas;
use App\Models\RefKriteriaBia;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class KritikalitasFormTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_admin_tidak_bisa_memilih_menghapus_atau_menyimpan_kritikalitas_403(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();
        $first = RefKriteriaBia::orderBy('urutan_global')->firstOrFail();

        $this->actingAs($data->admin)
            ->get(route('mkb.kritikalitas.form', $data->konteks))
            ->assertOk();

        Livewire::actingAs($data->admin)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', false)
            ->call('selectOption', $first->id, 't ≤ 3', 100)
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->call('clearOption', $first->id)
            ->assertForbidden();

        Livewire::actingAs($data->admin)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->call('save')
            ->assertForbidden();
    }

    public function test_mount_otomatis_menjalankan_seeder_jika_referensi_kriteria_kosong(): void
    {
        $data = $this->siapkanDataMkb();
        $this->assertSame(0, RefKriteriaBia::count());

        Livewire::actingAs($data->operator)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->assertViewHas('totalKriteria', 30);

        $this->assertSame(30, RefKriteriaBia::count());
    }

    public function test_select_option_menghitung_nilai_tertimbang_dan_menyimpan_draft_otomatis(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();
        $first = RefKriteriaBia::orderBy('urutan_global')->firstOrFail();

        Livewire::actingAs($data->operator)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->call('selectOption', $first->id, 't ≤ 3', 100)
            ->assertViewHas('answeredCount', 1);

        $this->assertDatabaseHas('mkb_kritikalitas', [
            'mkb_konteks_id' => $data->konteks->id,
        ]);
        $this->assertDatabaseHas('mkb_kritikalitas_detail', [
            'ref_kriteria_bia_id' => $first->id,
            'pilihan' => 't ≤ 3',
            'skor_pilihan' => 100,
        ]);
    }

    public function test_clear_option_menghapus_pilihan_detail_dan_menghitung_ulang_rekap(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();
        $first = RefKriteriaBia::orderBy('urutan_global')->firstOrFail();

        Livewire::actingAs($data->operator)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->call('selectOption', $first->id, 't ≤ 3', 100)
            ->call('clearOption', $first->id)
            ->assertDispatched('notify')
            ->assertViewHas('answeredCount', 0);

        $this->assertDatabaseMissing('mkb_kritikalitas_detail', [
            'ref_kriteria_bia_id' => $first->id,
        ]);
    }

    public function test_validasi_dan_simpan_formulir_9_menghasilkan_kesimpulan_akurat(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->set('nama_layanan_tik', '')
            ->set('instansi', '')
            ->call('save')
            ->assertHasErrors([
                'nama_layanan_tik' => 'required',
                'instansi' => 'required',
            ]);

        foreach (RefKriteriaBia::orderBy('urutan_global')->get() as $ref) {
            $c->call('selectOption', $ref->id, 'Sangat Tinggi', 100);
        }

        $c->set('nama_layanan_tik', 'Sistem Layanan Perizinan Digital')
            ->set('instansi', 'Dinas Komunikasi dan Informatika')
            ->set('layanan_pendukung', 'Dukcapil & BSrE')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $krit = $data->konteks->fresh()->kritikalitas;
        $this->assertNotNull($krit);
        $this->assertEquals(144.0, (float) $krit->total_nilai);
        $this->assertEquals(100.0, (float) $krit->persentase_nilai);
        $this->assertSame(MkbKritikalitas::KESIMPULAN_DRP, $krit->kesimpulan);
        $this->assertSame(30, $krit->details()->count());
    }

    public function test_updated_answers_dan_save_and_next_redirect_ke_analisis_dampak(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();
        $first = RefKriteriaBia::orderBy('urutan_global')->firstOrFail();

        Livewire::actingAs($data->operator)
            ->test(KritikalitasForm::class, ['konteks' => $data->konteks])
            ->call('selectOption', $first->id, 't ≤ 3', 100)
            ->set("answers.{$first->id}.keterangan", 'Keterangan tambahan kriteria 1')
            ->call('saveAndNext')
            ->assertRedirect(route('mkb.dampak.index', $data->konteks));

        $this->assertDatabaseHas('mkb_kritikalitas_detail', [
            'ref_kriteria_bia_id' => $first->id,
            'keterangan' => 'Keterangan tambahan kriteria 1',
        ]);
    }
}
