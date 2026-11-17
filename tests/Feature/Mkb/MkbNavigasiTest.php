<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Dashboard;
use App\Livewire\Mkb\Konteks\KonteksMkbIndex;
use App\Models\Role;
use App\Models\User;
use App\Services\LayananRingkasanData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class MkbNavigasiTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_guest_ditolak_dan_diarahkan_ke_login(): void
    {
        $this->get(route('konteks-mkb.index'))->assertRedirect(route('login'));
    }

    public function test_operator_tanpa_layanan_diredirect_ke_buat_layanan(): void
    {
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);
        $operator = User::factory()->create(['role_id' => $roleOperator->id]);

        $this->actingAs($operator)
            ->get(route('konteks-mkb.index'))
            ->assertRedirect(route('layanan.create'));
    }

    public function test_operator_dapat_membuka_index_konteks_mkb(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operator)
            ->withSession(['active_layanan_id' => $data->layanan->id])
            ->get(route('konteks-mkb.index'))
            ->assertOk()
            ->assertSee((string) $data->konteks->tahun_penilaian);
    }

    public function test_operator_dapat_membuka_hub_konteks_miliknya(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operator)
            ->get(route('konteks-mkb.form', $data->konteks))
            ->assertOk()
            ->assertSee('ASPEK 1: PENETAPAN KONTEKS')
            ->assertSee('ASPEK 2: ANALISIS DAMPAK BISNIS (BIA)');
    }

    public function test_operator_lain_ditolak_403_saat_mengakses_seluruh_rute_konteks(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();

        foreach ([
            route('konteks-mkb.form', $data->konteks),
            route('mkb.penetapan-konteks.form', $data->konteks),
            route('mkb.kritikalitas.form', $data->konteks),
            route('mkb.dampak.index', $data->konteks),
            route('mkb.dampak.form', [$data->konteks, $data->dampak]),
            route('mkb.strategi.form', $data->konteks),
            route('mkb.uji-coba.index', $data->konteks),
            route('mkb.uji-coba.form', [$data->konteks, $data->ujiCoba]),
        ] as $url) {
            $this->actingAs($lain->operator)
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_admin_dapat_membuka_konteks_manapun_dalam_mode_read_only(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('konteks-mkb.form', $data->konteks))
            ->assertOk()
            ->assertSee('read-only');
    }

    public function test_admin_dapat_membuka_index_via_route_review_mkb(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('admin.review.mkb.konteks', $data->layanan))
            ->assertOk()
            ->assertSee((string) $data->konteks->tahun_penilaian);
    }

    public function test_admin_tidak_bisa_membuka_index_tanpa_parameter_layanan_403(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('konteks-mkb.index'))
            ->assertForbidden();
    }

    public function test_operator_tidak_bisa_membuka_route_admin_review_mkb(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operator)
            ->get(route('admin.review.mkb.konteks', $data->layanan))
            ->assertRedirect(route('layanan.index'))
            ->assertSessionHas('error');
    }

    public function test_index_operator_hanya_menampilkan_konteks_miliknya(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();

        Livewire::actingAs($data->operator)
            ->test(KonteksMkbIndex::class)
            ->assertViewHas('konteks', fn ($k) => $k->count() === 1
                && $k->first()->id === $data->konteks->id
                && ! $k->contains('id', $lain->konteks->id));
    }

    public function test_dashboard_kartu_mkb_aktif_dan_terisi(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->operator)
            ->test(Dashboard::class, ['layanan' => $data->layanan])
            ->assertViewHas('modules', function (array $modules) {
                $mkb = collect($modules)->firstWhere('name', 'Manajemen Keberlangsungan');

                return $mkb['active'] === true
                    && $mkb['filled'] === true
                    && $mkb['wireAction'] === 'openModulMKB';
            });
    }

    public function test_dashboard_open_modul_mkb_set_session_dan_redirect(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->operator)
            ->test(Dashboard::class, ['layanan' => $data->layanan])
            ->call('openModulMKB')
            ->assertRedirect(route('konteks-mkb.index'));

        $this->assertSame($data->layanan->id, session('active_layanan_id'));
    }

    public function test_admin_review_menampilkan_tombol_modul_mkb(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('admin.review.index'))
            ->assertOk()
            ->assertSee(route('admin.review.mkb.konteks', $data->layanan), false);
    }

    public function test_layanan_ringkasan_data_dan_relasi_layanan_mkb_konteks(): void
    {
        $data = $this->siapkanDataMkb();

        $this->assertTrue($data->layanan->mkbKonteks->is($data->konteks));

        $ringkasan = app(LayananRingkasanData::class)->untuk($data->layanan);
        $this->assertTrue($ringkasan['modul']['mk']['aktif']);
        $this->assertSame(1, $ringkasan['mk']['konteks']);
        $this->assertSame(1, $ringkasan['mk']['analisis_dampak']);
        $this->assertSame(1, $ringkasan['mk']['strategi']);
        $this->assertSame(1, $ringkasan['mk']['uji_coba']);
    }
}
