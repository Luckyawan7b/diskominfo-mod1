<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Mrp\Masalah\MasalahForm;
use App\Livewire\Mrp\Masalah\MasalahIndex;
use App\Models\MrpInsiden;
use App\Models\MrpMasalah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class MasalahFormTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_index_masalah_pencarian_filter_dan_hapus(): void
    {
        $data = $this->siapkanDataMrp();

        $prb2 = MrpMasalah::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_masalah' => 'PRB-2026-002',
            'diagnosa_akar_masalah' => 'Bug validasi form cetak bukti',
            'prioritas' => MrpMasalah::PRIORITAS_RENDAH,
            'status' => MrpMasalah::STATUS_SELESAI_DITUTUP,
            'apakah_memerlukan_perubahan' => false,
        ]);

        Livewire::actingAs($data->operator)
            ->test(MasalahIndex::class, ['konteks' => $data->konteks])
            ->assertViewHas('items', fn ($items) => $items->count() === 2)
            ->set('search', 'cetak bukti')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_masalah === 'PRB-2026-002')
            ->set('search', '')
            ->set('filterPrioritas', MrpMasalah::PRIORITAS_TINGGI)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_masalah === 'PRB-2026-001')
            ->set('filterPrioritas', '')
            ->set('filterStatus', MrpMasalah::STATUS_SELESAI_DITUTUP)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_masalah === 'PRB-2026-002')
            ->set('filterStatus', '')
            ->set('filterPerubahan', 'ya')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_masalah === 'PRB-2026-001')
            ->set('filterPerubahan', 'tidak')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_masalah === 'PRB-2026-002')
            ->call('deleteMasalah', $prb2->id);

        $this->assertSoftDeleted('mrp_masalah', ['id' => $prb2->id]);
    }

    public function test_masalah_form_sinkronisasi_dua_arah_insiden_terkait_dan_proteksi_anti_idor(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        $incTambahan = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_insiden' => 'INC-2026-002',
            'mrp_masalah_id' => null,
        ]);

        // Edit Masalah: pilih $incTambahan + coba suntikkan $lain->insiden->id (milik OPD lain)
        Livewire::actingAs($data->admin)
            ->test(MasalahForm::class, ['konteks' => $data->konteks, 'masalah' => $data->masalah])
            ->set('selectedInsidenIds', [$incTambahan->id, $lain->insiden->id])
            ->set('apakah_memerlukan_perubahan', false)
            ->set('deskripsi_perubahan', 'Harus dikosongkan karena toggle false')
            ->call('save')
            ->assertHasNoErrors();

        // $data->insiden harus terlepas, $incTambahan harus tertaut, dan $lain->insiden tidak boleh berubah
        $this->assertNull($data->insiden->fresh()->mrp_masalah_id);
        $this->assertSame($data->masalah->id, $incTambahan->fresh()->mrp_masalah_id);
        $this->assertSame($lain->masalah->id, $lain->insiden->fresh()->mrp_masalah_id);
        $this->assertNull($data->masalah->fresh()->deskripsi_perubahan);

        // Membuka masalah milik konteks lain -> 404
        $this->actingAs($data->admin)
            ->get(route('mrp.masalah.form', [$data->konteks, $lain->masalah]))
            ->assertNotFound();
    }
}
