<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Mrp\Insiden\InsidenForm;
use App\Livewire\Mrp\Insiden\InsidenIndex;
use App\Models\MrpInsiden;
use App\Models\MrpKueri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class InsidenFormTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_index_insiden_pencarian_filter_dan_hapus(): void
    {
        $data = $this->siapkanDataMrp();

        $inc2 = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_insiden' => 'INC-2026-002',
            'deskripsi_insiden' => 'Kendala minor tampilan halaman bantuan',
            'prioritas' => MrpInsiden::PRIORITAS_RENDAH,
            'status' => MrpInsiden::STATUS_DALAM_PENANGANAN,
            'apakah_berulang' => false,
        ]);

        Livewire::actingAs($data->operator)
            ->test(InsidenIndex::class, ['konteks' => $data->konteks])
            ->assertViewHas('items', fn ($items) => $items->count() === 2)
            ->set('search', 'halaman bantuan')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_insiden === 'INC-2026-002')
            ->set('search', '')
            ->set('filterPrioritas', MrpInsiden::PRIORITAS_TINGGI)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_insiden === 'INC-2026-001')
            ->set('filterPrioritas', '')
            ->set('filterStatus', MrpInsiden::STATUS_DALAM_PENANGANAN)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_insiden === 'INC-2026-002')
            ->set('filterStatus', '')
            ->set('filterBerulang', 'ya')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_insiden === 'INC-2026-001')
            ->set('filterBerulang', 'tidak')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_insiden === 'INC-2026-002')
            ->call('deleteInsiden', $inc2->id);

        $this->assertSoftDeleted('mrp_insiden', ['id' => $inc2->id]);
    }

    public function test_insiden_form_sinkronisasi_dua_arah_kueri_asal_dan_pembuatan_masalah_baru(): void
    {
        $data = $this->siapkanDataMrp();

        $qTambahan = MrpKueri::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_kueri' => 'Q-2026-002',
            'apakah_insiden' => false,
            'mrp_insiden_id' => null,
        ]);

        // Edit Insiden: uncheck $data->kueri, check $qTambahan, dan buat Masalah baru (create_new)
        Livewire::actingAs($data->admin)
            ->test(InsidenForm::class, ['konteks' => $data->konteks, 'insiden' => $data->insiden])
            ->set('waktu_terdeteksi', '2026-05-09T08:00')
            ->set('waktu_selesai', '2026-05-09T11:15')
            ->assertSet('realisasi_penyelesaian', '3 Jam 15 Menit')
            ->set('selectedKueriIds', [$qTambahan->id])
            ->set('mode_masalah', 'create_new')
            ->call('save')
            ->assertHasNoErrors();

        // $data->kueri harus terlepas (mrp_insiden_id = null), sedangkan $qTambahan harus tertaut & apakah_insiden = true
        $this->assertNull($data->kueri->fresh()->mrp_insiden_id);
        $this->assertSame($data->insiden->id, $qTambahan->fresh()->mrp_insiden_id);
        $this->assertTrue($qTambahan->fresh()->apakah_insiden);

        // Masalah baru PRB-2026-002 otomatis terbentuk dan tertaut
        $this->assertSame('PRB-2026-002', $data->insiden->fresh()->masalah->id_masalah);
    }

    public function test_proteksi_anti_idor_kueri_dan_masalah_lintas_konteks_pada_insiden_form(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        // Suntikkan ID kueri dan ID masalah milik konteks OPD lain ($lain)
        Livewire::actingAs($data->operator)
            ->test(InsidenForm::class, ['konteks' => $data->konteks, 'insiden' => $data->insiden])
            ->set('selectedKueriIds', [$lain->kueri->id])
            ->set('mode_masalah', 'existing')
            ->set('mrp_masalah_id', $lain->masalah->id)
            ->call('save')
            ->assertHasNoErrors();

        // Kueri milik OPD lain tidak boleh berpindah ke insiden $data
        $this->assertSame($lain->insiden->id, $lain->kueri->fresh()->mrp_insiden_id);
        // mrp_masalah_id lintas konteks harus ditolak (null)
        $this->assertNull($data->insiden->fresh()->mrp_masalah_id);

        // Membuka insiden milik konteks lain -> 404
        $this->actingAs($data->admin)
            ->get(route('mrp.insiden.form', [$data->konteks, $lain->insiden]))
            ->assertNotFound();
    }
}
