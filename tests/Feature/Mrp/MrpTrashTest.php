<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Admin\TrashIndex;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class MrpTrashTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_operator_ditolak_403_membuka_tempat_sampah(): void
    {
        $data = $this->siapkanDataMrp();

        $this->actingAs($data->operator);
        Livewire::test(TrashIndex::class)->assertForbidden();
    }

    public function test_kelima_tab_mrp_menampilkan_data_terhapus_dan_restore_berhasil(): void
    {
        $data = $this->siapkanDataMrp();

        $this->actingAs($data->operator);
        $data->permintaan->delete();
        $data->kueri->delete();
        $data->insiden->delete();
        $data->masalah->delete();
        $data->konteks->delete();

        Livewire::actingAs($data->admin)
            ->test(TrashIndex::class)
            ->set('activeTab', 'mrp_permintaan_layanan')->assertSee('SR-2026-001')
            ->set('activeTab', 'mrp_kueri')->assertSee('Q-2026-001')
            ->set('activeTab', 'mrp_insiden')->assertSee('INC-2026-001')
            ->set('activeTab', 'mrp_masalah')->assertSee('PRB-2026-001')
            ->set('activeTab', 'mrp_konteks')->assertSee('2026')
            ->call('restore', 'mrp_konteks', $data->konteks->id)
            ->call('restore', 'mrp_masalah', $data->masalah->id)
            ->call('restore', 'mrp_insiden', $data->insiden->id)
            ->call('restore', 'mrp_kueri', $data->kueri->id)
            ->call('restore', 'mrp_permintaan_layanan', $data->permintaan->id);

        $this->assertNull(MrpKonteks::find($data->konteks->id)->deleted_at);
        $this->assertNull(MrpPermintaanLayanan::find($data->permintaan->id)->deleted_at);
        $this->assertNull(MrpKueri::find($data->kueri->id)->deleted_at);
        $this->assertNull(MrpInsiden::find($data->insiden->id)->deleted_at);
        $this->assertNull(MrpMasalah::find($data->masalah->id)->deleted_at);
    }

    public function test_force_delete_konteks_mrp_memvalidasi_nama_dan_menghapus_permanen_cascade(): void
    {
        $data = $this->siapkanDataMrp();

        $this->actingAs($data->admin);
        $data->konteks->delete();

        $namaKonfirmasi = $data->layanan->nama_layanan . ' (2026)';

        $component = Livewire::actingAs($data->admin)
            ->test(TrashIndex::class)
            ->call('openForceDeleteModal', 'mrp_konteks', $data->konteks->id, $namaKonfirmasi)
            ->set('forceDeleteInput', 'Nama Salah')
            ->call('executeForceDelete')
            ->assertHasErrors(['forceDeleteInput']);

        $component->set('forceDeleteInput', $namaKonfirmasi)
            ->call('executeForceDelete')
            ->assertHasNoErrors();

        $this->assertNull(MrpKonteks::withTrashed()->find($data->konteks->id));
        $this->assertSame(0, MrpPermintaanLayanan::withTrashed()->where('mrp_konteks_id', $data->konteks->id)->count());
        $this->assertSame(0, MrpKueri::withTrashed()->where('mrp_konteks_id', $data->konteks->id)->count());
        $this->assertSame(0, MrpInsiden::withTrashed()->where('mrp_konteks_id', $data->konteks->id)->count());
        $this->assertSame(0, MrpMasalah::withTrashed()->where('mrp_konteks_id', $data->konteks->id)->count());
    }
}
