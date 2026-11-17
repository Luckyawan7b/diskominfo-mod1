<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Mkb\Konteks\KonteksMkbHub;
use App\Livewire\Mkb\Konteks\KonteksMkbIndex;
use App\Models\MkbAksesTik;
use App\Models\MkbEvaluasi;
use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\MkbRencanaKomunikasi;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\RefKriteriaBia;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class KonteksMkbIndexHubTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_create_konteks_admin_mendapat_403(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->admin)
            ->test(KonteksMkbIndex::class, ['layanan' => $data->layanan])
            ->call('createKonteks')
            ->assertForbidden();
    }

    public function test_create_konteks_tanpa_layanan_aktif_menolak_dengan_error(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->call('createKonteks')
            ->assertHasErrors(['newTahun']);
    }

    public function test_create_konteks_duplikat_tahun_pada_layanan_sama_ditolak(): void
    {
        $data = $this->siapkanDataMkb();
        session(['active_layanan_id' => $data->layanan->id]);

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->set('newTahun', 2026)
            ->call('createKonteks')
            ->assertHasErrors(['newTahun' => 'unique']);
    }

    public function test_create_konteks_boundary_tahun_2019_dan_2100_ditolak(): void
    {
        $data = $this->siapkanDataMkb();
        session(['active_layanan_id' => $data->layanan->id]);

        foreach ([2019, 2100] as $tahun) {
            Livewire::actingAs($data->operator)
                ->test(KonteksMkbIndex::class)
                ->set('newTahun', $tahun)
                ->call('createKonteks')
                ->assertHasErrors(['newTahun']);
        }
    }

    public function test_create_konteks_sukses_smart_prefill_dari_layanan(): void
    {
        $data = $this->siapkanDataMkb();
        $data->konteks->forceDelete();
        session(['active_layanan_id' => $data->layanan->id]);

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->set('newTahun', 2026)
            ->call('createKonteks')
            ->assertHasNoErrors();

        $baru = MkbKonteks::where('layanan_id', $data->layanan->id)->where('tahun_penilaian', 2026)->first();
        $this->assertNotNull($baru);
        $this->assertSame('Sistem Layanan Perizinan Digital', $baru->nama_layanan_prioritas);
        $this->assertSame('Dinas Komunikasi dan Informatika', $baru->nama_instansi);
        $this->assertSame('Ya', $baru->keterkaitan_ekosistem_pemdi);
        $this->assertSame('Integrasi NIK Dukcapil dan TTE BSrE.', $baru->deskripsi_ekosistem_pemdi);
    }

    public function test_create_konteks_tahun_berikutnya_menyalin_baseline_konteks_sebelumnya(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();
        session(['active_layanan_id' => $data->layanan->id]);

        MkbTim::factory()->timMkb()->create(['mkb_konteks_id' => $data->konteks->id, 'nama' => 'Pejabat Baseline']);
        MkbRencanaKomunikasi::factory()->create(['mkb_konteks_id' => $data->konteks->id]);
        MkbKontak::factory()->internal()->create(['mkb_konteks_id' => $data->konteks->id]);
        MkbSumberDaya::factory()->sdm()->create(['mkb_konteks_id' => $data->konteks->id]);
        MkbAksesTik::factory()->create(['mkb_konteks_id' => $data->konteks->id]);
        $krit = MkbKritikalitas::factory()->drp()->create(['mkb_konteks_id' => $data->konteks->id]);
        $ref = RefKriteriaBia::firstOrFail();
        MkbKritikalitasDetail::factory()->create([
            'mkb_kritikalitas_id' => $krit->id,
            'ref_kriteria_bia_id' => $ref->id,
        ]);

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->set('newTahun', 2027)
            ->call('createKonteks')
            ->assertHasNoErrors();

        $konteks2027 = MkbKonteks::where('layanan_id', $data->layanan->id)->where('tahun_penilaian', 2027)->firstOrFail();
        $this->assertSame(1, $konteks2027->tim()->count());
        $this->assertSame('Pejabat Baseline', $konteks2027->tim()->first()->nama);
        $this->assertSame(1, $konteks2027->rencanaKomunikasi()->count());
        $this->assertSame(1, $konteks2027->kontak()->count());
        $this->assertSame(1, $konteks2027->sumberDaya()->count());
        $this->assertSame(1, $konteks2027->aksesTik()->count());
        $this->assertNotNull($konteks2027->kritikalitas);
        $this->assertSame(1, $konteks2027->kritikalitas->details()->count());
    }

    public function test_delete_konteks_oleh_operator_pemilik_soft_delete_dan_notifikasi(): void
    {
        $data = $this->siapkanDataMkb();
        session(['active_layanan_id' => $data->layanan->id]);

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->call('deleteKonteks', $data->konteks->id)
            ->assertDispatched('notify');

        $this->assertSoftDeleted('mkb_konteks', [
            'id' => $data->konteks->id,
            'deleted_by' => $data->operator->id,
        ]);
    }

    public function test_delete_konteks_oleh_admin_403_dan_operator_lain_ditolak_anti_idor(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();

        Livewire::actingAs($data->admin)
            ->test(KonteksMkbIndex::class, ['layanan' => $data->layanan])
            ->call('deleteKonteks', $data->konteks->id)
            ->assertForbidden();

        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->call('deleteKonteks', $lain->konteks->id);
    }

    public function test_hub_menghitung_progres_8_langkah_dari_kosong_hingga_lengkap(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $data = $this->siapkanDataMkb();

        // Lengkapi seluruh langkah (1 s/d 8)
        $data->konteks->update([
            'nama_layanan_prioritas' => 'Layanan Prioritas',
            'ruang_lingkup_layanan' => 'Ruang Lingkup Lengkap',
            'target_ola' => '99.9% uptime',
        ]);
        MkbTim::factory()->timMkb()->create(['mkb_konteks_id' => $data->konteks->id]);
        MkbRencanaKomunikasi::factory()->create(['mkb_konteks_id' => $data->konteks->id]);
        MkbKontak::factory()->internal()->create(['mkb_konteks_id' => $data->konteks->id]);
        MkbSumberDaya::factory()->sdm()->create(['mkb_konteks_id' => $data->konteks->id]);

        $krit = MkbKritikalitas::factory()->drp()->create(['mkb_konteks_id' => $data->konteks->id]);
        foreach (RefKriteriaBia::all() as $ref) {
            MkbKritikalitasDetail::factory()->create([
                'mkb_kritikalitas_id' => $krit->id,
                'ref_kriteria_bia_id' => $ref->id,
            ]);
        }

        MkbEvaluasi::factory()->create(['mkb_uji_coba_id' => $data->ujiCoba->id]);

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbHub::class, ['konteks' => $data->konteks])
            ->assertViewHas('completedCount', 8)
            ->assertViewHas('totalSteps', 8);
    }

    public function test_hub_admin_mode_read_only_dan_operator_mode_editable(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbHub::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', true);

        Livewire::actingAs($data->admin)
            ->test(KonteksMkbHub::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', false);
    }
}
