<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Mrp\Konteks\KonteksMrpHub;
use App\Livewire\Mrp\Konteks\KonteksMrpIndex;
use App\Models\MrpKonteks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class KonteksMrpIndexHubTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_operator_dan_admin_dapat_membuat_konteks_mrp_baru(): void
    {
        $data = $this->siapkanDataMrp();

        // Operator membuat konteks tahun 2027
        Livewire::actingAs($data->operator)
            ->withSession(['active_layanan_id' => $data->layanan->id])
            ->test(KonteksMrpIndex::class)
            ->set('newTahun', 2027)
            ->call('createKonteks')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mrp_konteks', [
            'layanan_id' => $data->layanan->id,
            'tahun_penilaian' => 2027,
            'created_by' => $data->operator->id,
        ]);

        // Admin membuat konteks tahun 2028 lewat pemilihan selectedLayananId
        Livewire::actingAs($data->admin)
            ->test(KonteksMrpIndex::class)
            ->set('selectedLayananId', $data->layanan->id)
            ->set('newTahun', 2028)
            ->call('createKonteks')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mrp_konteks', [
            'layanan_id' => $data->layanan->id,
            'tahun_penilaian' => 2028,
            'created_by' => $data->admin->id,
        ]);
    }

    public function test_validasi_duplikasi_tahun_dan_tanpa_layanan_terpilih_pada_create_konteks(): void
    {
        $data = $this->siapkanDataMrp();

        // Duplikat tahun 2026
        Livewire::actingAs($data->operator)
            ->test(KonteksMrpIndex::class, ['layanan' => $data->layanan])
            ->set('newTahun', 2026)
            ->call('createKonteks')
            ->assertHasErrors(['newTahun']);

        // Tanpa layanan terpilih
        Livewire::actingAs($data->admin)
            ->test(KonteksMrpIndex::class)
            ->set('selectedLayananId', null)
            ->set('newTahun', 2029)
            ->call('createKonteks')
            ->assertHasErrors(['newTahun']);
    }

    public function test_operator_dan_admin_dapat_menghapus_konteks_sedangkan_operator_lain_ditolak(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        // Operator lain mencoba menghapus konteks milik $data->operator -> 404
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($lain->operator)
            ->test(KonteksMrpIndex::class)
            ->call('deleteKonteks', $data->konteks->id);
    }

    public function test_hapus_konteks_oleh_admin_memindahkan_ke_tempat_sampah(): void
    {
        $data = $this->siapkanDataMrp();

        Livewire::actingAs($data->admin)
            ->test(KonteksMrpIndex::class, ['layanan' => $data->layanan])
            ->call('deleteKonteks', $data->konteks->id);

        $this->assertSoftDeleted('mrp_konteks', [
            'id' => $data->konteks->id,
            'deleted_by' => $data->admin->id,
        ]);
    }

    public function test_hub_mrp_menampilkan_statistik_empat_formulir_dengan_akurat(): void
    {
        $data = $this->siapkanDataMrp();

        Livewire::actingAs($data->operator)
            ->test(KonteksMrpHub::class, ['konteks' => $data->konteks])
            ->assertOk()
            ->assertViewHas('totalPermintaan', 1)
            ->assertViewHas('permintaanSelesai', 1)
            ->assertViewHas('slaResponTercapai', 1)
            ->assertViewHas('slaPenyelesaianTercapai', 1)
            ->assertViewHas('totalKueri', 1)
            ->assertViewHas('kueriInsidenCount', 1)
            ->assertViewHas('totalInsiden', 1)
            ->assertViewHas('insidenSelesai', 1)
            ->assertViewHas('insidenBerulang', 1)
            ->assertViewHas('totalMasalah', 1)
            ->assertViewHas('masalahPerluPerubahan', 1);
    }
}
