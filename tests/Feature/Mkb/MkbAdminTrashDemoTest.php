<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Admin\TrashIndex;
use App\Models\MkbEvaluasi;
use App\Models\MkbKonteks;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class MkbAdminTrashDemoTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_admin_monitoring_membuka_seluruh_halaman_mkb_dalam_mode_read_only(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('admin.review.mkb.konteks', $data->layanan))
            ->assertOk()
            ->assertSee((string) $data->konteks->tahun_penilaian)
            ->assertSee('read-only');

        $routes = [
            route('konteks-mkb.form', $data->konteks),
            route('mkb.penetapan-konteks.form', $data->konteks),
            route('mkb.kritikalitas.form', $data->konteks),
            route('mkb.dampak.index', $data->konteks),
            route('mkb.dampak.form', [$data->konteks, $data->dampak]),
            route('mkb.strategi.form', $data->konteks),
            route('mkb.uji-coba.index', $data->konteks),
            route('mkb.uji-coba.form', [$data->konteks, $data->ujiCoba]),
        ];

        foreach ($routes as $url) {
            $this->actingAs($data->admin)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_alur_restore_berjenjang_di_tempat_sampah_ui_konteks_lalu_dampak_lalu_uji_coba(): void
    {
        $data = $this->siapkanDataMkb();
        MkbEvaluasi::factory()->create([
            'mkb_uji_coba_id' => $data->ujiCoba->id,
            'hasil_uji_ringkasan' => 'Evaluasi tetap utuh saat soft delete',
        ]);

        $this->actingAs($data->operator);
        $data->ujiCoba->delete();
        $data->dampak->delete();
        $data->konteks->delete();

        $this->assertSoftDeleted('mkb_konteks', ['id' => $data->konteks->id]);
        $this->assertSoftDeleted('mkb_analisis_dampak', ['id' => $data->dampak->id]);
        $this->assertSoftDeleted('mkb_uji_coba', ['id' => $data->ujiCoba->id]);

        $trash = Livewire::actingAs($data->admin)
            ->test(TrashIndex::class)
            ->set('activeTab', 'mkb_konteks')
            ->assertSee((string) $data->konteks->tahun_penilaian)
            ->call('restore', 'mkb_konteks', $data->konteks->id);

        $this->assertNull($data->konteks->fresh()->deleted_at);

        $trash->set('activeTab', 'mkb_analisis_dampak')
            ->assertSee(\Illuminate\Support\Str::limit($data->dampak->potensi_insiden, 60))
            ->call('restore', 'mkb_analisis_dampak', $data->dampak->id);

        $this->assertNull($data->dampak->fresh()->deleted_at);
        $this->assertNotNull($data->dampak->fresh()->strategiPemulihan);

        $trash->set('activeTab', 'mkb_uji_coba')
            ->assertSee('UCB-DRP-01')
            ->call('restore', 'mkb_uji_coba', $data->ujiCoba->id);

        $this->assertNull($data->ujiCoba->fresh()->deleted_at);
        $this->assertSame(
            'Evaluasi tetap utuh saat soft delete',
            $data->ujiCoba->fresh()->evaluasi()->first()?->hasil_uji_ringkasan
        );
    }

    public function test_demo_data_seeder_membuat_data_mkb_lengkap(): void
    {
        $this->seed(DatabaseSeeder::class);

        $konteks = MkbKonteks::where('id_layanan_prioritas', 'LDP-DISKOMINFO-001')->first();
        $this->assertNotNull($konteks);
        $this->assertNotNull($konteks->kritikalitas);
        $this->assertSame(30, $konteks->kritikalitas->details()->count());
        $this->assertSame(3, $konteks->analisisDampak()->count());
        $this->assertSame(3, $konteks->strategiPemulihan()->count());
        $this->assertSame(3, $konteks->ujiCoba()->count());
        $this->assertSame(3, $konteks->evaluasi()->count());
    }
}
