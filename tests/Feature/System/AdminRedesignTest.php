<?php

namespace Tests\Feature\System;

use App\Livewire\Admin\TrashIndex;
use App\Livewire\Admin\User\UserIndex;
use App\Models\Layanan;
use App\Models\MrKonteks;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrRisiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(string $name = 'Admin Utama'): User
    {
        return User::factory()->admin()->create(['name' => $name]);
    }

    private function buatOperator(string $name = 'Operator Dinas', string $dinas = 'Dinas Kominfo'): User
    {
        return User::factory()->operator()->create([
            'name'       => $name,
            'nama_dinas' => $dinas,
        ]);
    }

    public function test_trash_index_default_menampilkan_semua_kategori_terhapus_lintas_modul(): void
    {
        $admin = $this->buatAdmin();
        $operator = $this->buatOperator('Budi Operator');

        $layananAktif = Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Portal Layanan Aktif',
        ]);
        $layananTerhapus = Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Layanan Terhapus Lintas Modul',
        ]);

        $mrKonteks = MrKonteks::create([
            'layanan_id'        => $layananAktif->id,
            'nama_instansi'     => 'Dinas Kominfo',
            'nama_upr'          => 'UPR Penguji',
            'tahun_penilaian'   => 2026,
            'tahun_pelaksanaan' => 2025,
            'created_by'        => $operator->id,
        ]);
        $mrRisiko = MrRisiko::create([
            'mr_konteks_id'    => $mrKonteks->id,
            'kode_risiko'      => 'R-ALL-01',
            'peristiwa_risiko' => 'Risiko Terhapus Lintas Modul',
            'created_by'       => $operator->id,
        ]);

        $mrpKonteks = MrpKonteks::factory()->ownedBy($operator, $layananAktif)->create([
            'tahun_penilaian' => 2026,
        ]);
        $mrpInsiden = MrpInsiden::factory()->create([
            'mrp_konteks_id'    => $mrpKonteks->id,
            'id_insiden'        => 'INC-ALL-099',
            'deskripsi_insiden' => 'Gangguan Jaringan Lintas Modul',
            'created_by'        => $operator->id,
        ]);

        $userTerhapus = $this->buatOperator('User Terhapus Satu', 'Dinas Kesehatan');

        $this->actingAs($operator);
        $layananTerhapus->delete();
        $mrRisiko->delete();
        $mrpInsiden->delete();

        $this->actingAs($admin);
        $userTerhapus->delete();

        Livewire::actingAs($admin)
            ->test(TrashIndex::class)
            ->assertSet('activeTab', 'all')
            ->assertSee('Layanan Terhapus Lintas Modul')
            ->assertSee('R-ALL-01')
            ->assertSee('INC-ALL-099')
            ->assertSee('User Terhapus Satu')
            ->assertSee('4');
    }

    public function test_trash_index_filter_grup_modul_dan_pencarian_berfungsi(): void
    {
        $admin = $this->buatAdmin();
        $operatorA = $this->buatOperator('Penghapus Alpha', 'Dinas A');
        $operatorB = $this->buatOperator('Penghapus Beta', 'Dinas B');

        $layanan = Layanan::factory()->ownedBy($operatorA)->create([
            'nama_layanan' => 'Layanan Alpha',
        ]);
        $mrKonteks = MrKonteks::create([
            'layanan_id'        => $layanan->id,
            'nama_instansi'     => 'Dinas A',
            'nama_upr'          => 'UPR Alpha',
            'tahun_penilaian'   => 2026,
            'tahun_pelaksanaan' => 2025,
            'created_by'        => $operatorA->id,
        ]);
        $mrRisiko = MrRisiko::create([
            'mr_konteks_id'    => $mrKonteks->id,
            'kode_risiko'      => 'R-GRP-77',
            'peristiwa_risiko' => 'Gangguan Server Utama',
            'created_by'       => $operatorA->id,
        ]);
        $userTerhapus = $this->buatOperator('Citra Nonaktif', 'Dinas C');

        $this->actingAs($operatorA);
        $mrRisiko->delete();

        $this->actingAs($operatorB);
        $layanan->delete();

        $this->actingAs($admin);
        $userTerhapus->delete();

        $component = Livewire::actingAs($admin)
            ->test(TrashIndex::class)
            ->set('activeTab', 'group:mr')
            ->assertSee('R-GRP-77')
            ->assertDontSee('Citra Nonaktif')
            ->assertDontSee('Layanan Alpha');

        $component->set('activeTab', 'group:umum')
            ->assertSee('Layanan Alpha')
            ->assertSee('Citra Nonaktif')
            ->assertDontSee('R-GRP-77');

        // Pencarian berdasarkan nama data
        $component->set('activeTab', 'all')
            ->set('search', 'Server Utama')
            ->assertSee('R-GRP-77')
            ->assertDontSee('Layanan Alpha')
            ->assertDontSee('Citra Nonaktif');

        // Pencarian berdasarkan nama penghapus
        $component->set('search', 'Penghapus Beta')
            ->assertSee('Layanan Alpha')
            ->assertDontSee('R-GRP-77');

        // Reset filter
        $component->call('resetFilters')
            ->assertSet('activeTab', 'all')
            ->assertSet('search', '')
            ->assertSee('R-GRP-77')
            ->assertSee('Layanan Alpha')
            ->assertSee('Citra Nonaktif');
    }

    public function test_trash_index_restore_dan_force_delete_memancarkan_event_trash_count_updated(): void
    {
        $admin = $this->buatAdmin();
        $operator = $this->buatOperator();

        $layananQuotes = Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Layanan "Uji\' Kutip',
        ]);
        $mrKonteks = MrKonteks::create([
            'layanan_id'        => $layananQuotes->id,
            'nama_instansi'     => 'Dinas Kominfo',
            'nama_upr'          => 'UPR Kutip',
            'tahun_penilaian'   => 2026,
            'tahun_pelaksanaan' => 2025,
            'created_by'        => $operator->id,
        ]);
        $mrRisiko = MrRisiko::create([
            'mr_konteks_id'    => $mrKonteks->id,
            'kode_risiko'      => 'R-QT-01',
            'peristiwa_risiko' => 'Risiko Uji Event',
            'created_by'       => $operator->id,
        ]);

        $this->actingAs($operator);
        $mrRisiko->delete();
        $layananQuotes->delete();

        $component = Livewire::actingAs($admin)
            ->test(TrashIndex::class)
            ->assertSet('activeTab', 'all')
            ->call('restore', 'mr_risiko', $mrRisiko->id)
            ->assertDispatched('trash-count-updated', count: 1);

        $this->assertNull(MrRisiko::withTrashed()->find($mrRisiko->id)->deleted_at);

        $component->call('openForceDeleteModal', 'layanan', $layananQuotes->id, 'Layanan "Uji\' Kutip')
            ->set('forceDeleteInput', 'Layanan "Uji\' Kutip')
            ->call('executeForceDelete')
            ->assertDispatched('trash-count-updated', count: 0);

        $this->assertNull(Layanan::withTrashed()->find($layananQuotes->id));
    }

    public function test_hapus_user_memancarkan_event_trash_count_updated(): void
    {
        $admin = $this->buatAdmin();
        $target = $this->buatOperator('Target Dihapus');

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('deleteUser', $target->id)
            ->assertHasNoErrors()
            ->assertDispatched('trash-count-updated', count: 1);

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_halaman_admin_merender_navbar_baru_ikon_dan_badge_tempat_sampah(): void
    {
        $admin = $this->buatAdmin();

        // Kondisi kosong -> count: 0
        $this->actingAs($admin)
            ->get(route('admin.review.index'))
            ->assertOk()
            ->assertSee('Administrasi')
            ->assertSee('5 modul manajemen layanan')
            ->assertSee('x-on:trash-count-updated.window', false)
            ->assertSee('count: 0', false)
            ->assertDontSee('bg-warning/20 text-warning', false)
            ->assertDontSee('bg-info/20 text-info', false)
            ->assertDontSee('bg-danger/10 text-danger', false)
            ->assertDontSee('text-emerald-400', false);

        // Tambah 1 item terhapus -> count: 1
        $operator = $this->buatOperator();
        $layanan = Layanan::factory()->ownedBy($operator)->create(['nama_layanan' => 'Layanan Badge Test']);
        $this->actingAs($operator);
        $layanan->delete();

        $this->actingAs($admin)
            ->get(route('admin.user.index'))
            ->assertOk()
            ->assertSee('Kelola Pengguna Sistem')
            ->assertSee('count: 1', false);

        $this->actingAs($admin)
            ->get(route('admin.trash.index'))
            ->assertOk()
            ->assertSee('Layanan Badge Test')
            ->assertSee('count: 1', false);
    }
}
