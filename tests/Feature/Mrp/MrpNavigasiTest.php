<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Dashboard;
use App\Livewire\Mrp\Konteks\KonteksMrpIndex;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class MrpNavigasiTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_guest_ditolak_dan_diarahkan_ke_login(): void
    {
        $this->get(route('konteks-mrp.index'))->assertRedirect(route('login'));
    }

    public function test_operator_tanpa_layanan_diredirect_ke_buat_layanan(): void
    {
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);
        $operator = User::factory()->create(['role_id' => $roleOperator->id]);

        $this->actingAs($operator)
            ->get(route('konteks-mrp.index'))
            ->assertRedirect(route('layanan.create'));
    }

    public function test_operator_pemilik_dan_admin_dapat_membuka_seluruh_halaman_mrp(): void
    {
        $data = $this->siapkanDataMrp();

        $urls = [
            route('konteks-mrp.index'),
            route('konteks-mrp.form', $data->konteks),
            route('mrp.permintaan.index', $data->konteks),
            route('mrp.permintaan.create', $data->konteks),
            route('mrp.permintaan.form', [$data->konteks, $data->permintaan]),
            route('mrp.kueri.index', $data->konteks),
            route('mrp.kueri.create', $data->konteks),
            route('mrp.kueri.form', [$data->konteks, $data->kueri]),
            route('mrp.insiden.index', $data->konteks),
            route('mrp.insiden.create', $data->konteks),
            route('mrp.insiden.form', [$data->konteks, $data->insiden]),
            route('mrp.masalah.index', $data->konteks),
            route('mrp.masalah.create', $data->konteks),
            route('mrp.masalah.form', [$data->konteks, $data->masalah]),
        ];

        foreach ($urls as $url) {
            $this->actingAs($data->operator)
                ->withSession(['active_layanan_id' => $data->layanan->id])
                ->get($url)
                ->assertOk();

            $this->actingAs($data->admin)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_operator_lain_ditolak_403_saat_mengakses_seluruh_rute_konteks_mrp(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        foreach ([
            route('konteks-mrp.form', $data->konteks),
            route('mrp.permintaan.index', $data->konteks),
            route('mrp.permintaan.create', $data->konteks),
            route('mrp.permintaan.form', [$data->konteks, $data->permintaan]),
            route('mrp.kueri.index', $data->konteks),
            route('mrp.kueri.create', $data->konteks),
            route('mrp.kueri.form', [$data->konteks, $data->kueri]),
            route('mrp.insiden.index', $data->konteks),
            route('mrp.insiden.create', $data->konteks),
            route('mrp.insiden.form', [$data->konteks, $data->insiden]),
            route('mrp.masalah.index', $data->konteks),
            route('mrp.masalah.create', $data->konteks),
            route('mrp.masalah.form', [$data->konteks, $data->masalah]),
        ] as $url) {
            $this->actingAs($lain->operator)
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_admin_dapat_membuka_index_via_route_review_mrp_dan_melihat_tombol_di_monitoring(): void
    {
        $data = $this->siapkanDataMrp();

        $this->actingAs($data->admin)
            ->get(route('admin.review.index'))
            ->assertOk()
            ->assertSee(route('admin.review.mrp.konteks', $data->layanan), false);

        $this->actingAs($data->admin)
            ->get(route('admin.review.mrp.konteks', $data->layanan))
            ->assertOk()
            ->assertSee((string) $data->konteks->tahun_penilaian);
    }

    public function test_index_operator_hanya_menampilkan_konteks_miliknya(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        Livewire::actingAs($data->operator)
            ->test(KonteksMrpIndex::class)
            ->assertViewHas('konteks', fn ($k) => $k->count() === 1
                && $k->first()->id === $data->konteks->id
                && ! $k->contains('id', $lain->konteks->id));
    }

    public function test_dashboard_kartu_mrp_aktif_terisi_dan_redirect_ke_konteks_mrp(): void
    {
        $data = $this->siapkanDataMrp();

        Livewire::actingAs($data->operator)
            ->test(Dashboard::class, ['layanan' => $data->layanan])
            ->assertViewHas('modules', function (array $modules) {
                $mrp = collect($modules)->firstWhere('name', 'Manajemen Relasi');

                return $mrp['active'] === true
                    && $mrp['filled'] === true
                    && $mrp['wireAction'] === 'openModulMRP';
            })
            ->call('openModulMRP')
            ->assertRedirect(route('konteks-mrp.index'));

        $this->assertSame($data->layanan->id, session('active_layanan_id'));
    }
}
