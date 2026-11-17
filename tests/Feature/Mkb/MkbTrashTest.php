<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Admin\TrashIndex;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbUjiCoba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class MkbTrashTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_operator_ditolak_403_membuka_tempat_sampah(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operator);
        Livewire::test(TrashIndex::class)->assertForbidden();
    }

    public function test_tab_mkb_menampilkan_data_terhapus_dan_restore_berhasil(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operator);
        $data->ujiCoba->delete();
        $data->dampak->delete();
        $data->konteks->delete();

        $this->actingAs($data->admin);

        Livewire::test(TrashIndex::class)
            ->set('activeTab', 'mkb_uji_coba')->assertSee('UCB-DRP-01')
            ->set('activeTab', 'mkb_analisis_dampak')->assertSee(\Illuminate\Support\Str::limit($data->dampak->potensi_insiden, 60))
            ->set('activeTab', 'mkb_konteks')->assertSee((string) $data->konteks->tahun_penilaian)
            ->call('restore', 'mkb_konteks', $data->konteks->id)
            ->call('restore', 'mkb_analisis_dampak', $data->dampak->id)
            ->call('restore', 'mkb_uji_coba', $data->ujiCoba->id);

        $this->assertNull(MkbKonteks::find($data->konteks->id)->deleted_at);
        $this->assertNull(MkbAnalisisDampak::find($data->dampak->id)->deleted_at);
        $this->assertNull(MkbUjiCoba::find($data->ujiCoba->id)->deleted_at);
    }

    public function test_force_delete_memvalidasi_konfirmasi_nama_dan_menghapus_permanen_cascade(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operator);
        $data->konteks->delete();

        $namaKonfirmasi = $data->konteks->nama_layanan_prioritas.' ('.$data->konteks->tahun_penilaian.')';

        $c = Livewire::actingAs($data->admin)
            ->test(TrashIndex::class)
            ->call('openForceDeleteModal', 'mkb_konteks', $data->konteks->id, $namaKonfirmasi)
            ->set('forceDeleteInput', 'Salah Ketik')
            ->call('executeForceDelete')
            ->assertHasErrors(['forceDeleteInput']);

        $c->set('forceDeleteInput', $namaKonfirmasi)
            ->call('executeForceDelete');

        $this->assertNull(MkbKonteks::withTrashed()->find($data->konteks->id));
        $this->assertSame(0, MkbAnalisisDampak::withTrashed()->where('mkb_konteks_id', $data->konteks->id)->count());
        $this->assertSame(0, MkbUjiCoba::withTrashed()->where('mkb_konteks_id', $data->konteks->id)->count());
    }
}
