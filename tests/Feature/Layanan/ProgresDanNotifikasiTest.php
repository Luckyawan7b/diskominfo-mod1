<?php

namespace Tests\Feature\Layanan;

use App\Livewire\Admin\ReviewIndex;
use App\Livewire\Components\NotifikasiBell;
use App\Livewire\Dashboard;
use App\Livewire\Layanan\LayananIndex;
use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MpnKonteks;
use App\Models\MprKonteks;
use App\Models\MrKonteks;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\User;
use App\Notifications\PengingatKelengkapanModul;
use App\Services\LayananProgresService;
use App\Services\NotifikasiKelengkapanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProgresDanNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sinkronisasi_progres_antara_daftar_layanan_detail_layanan_dan_monitoring_admin(): void
    {
        $tahun = (int) date('Y');
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create(['nama_dinas' => 'Dinas Kominfo']);
        $layanan = Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Portal Satu Data Sinkron',
            'status_layanan' => 'berjalan',
        ]);

        // Isi konteks pada 5 modul di tahun berjalan; MRP lengkap 2/2, 4 modul lain masih sebagian
        MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Dinas Kominfo',
            'nama_upr' => 'Aptika',
            'tugas_upr' => 'Mengelola data',
            'fungsi_upr' => 'Integrasi data',
            'tahun_penilaian' => $tahun,
            'tahun_pelaksanaan' => $tahun,
            'selera_risiko' => 12,
            'created_by' => $operator->id,
        ]);
        MpnKonteks::create([
            'layanan_id' => $layanan->id,
            'tahun_penilaian' => $tahun,
            'tahun_pelaksanaan' => $tahun,
            'created_by' => $operator->id,
        ]);
        MprKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Dinas Kominfo',
            'tahun_penilaian' => $tahun,
            'created_by' => $operator->id,
        ]);
        MkbKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => $tahun,
        ]);
        $mrpKonteks = MrpKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => $tahun,
        ]);
        MrpInsiden::factory()->create([
            'mrp_konteks_id' => $mrpKonteks->id,
            'status' => MrpInsiden::STATUS_SELESAI,
            'created_by' => $operator->id,
        ]);

        $expected = app(LayananProgresService::class)->untukLayanan($layanan, $tahun);
        $this->assertSame(1, $expected['modul_lengkap']);
        $this->assertSame(4, $expected['modul_sebagian']);

        // 1. Halaman Daftar Layanan (LayananIndex)
        Livewire::actingAs($operator)
            ->test(LayananIndex::class)
            ->assertViewHas('progresMap', fn (array $map) => $map[$layanan->id] === $expected)
            ->assertSee("{$expected['persen_keseluruhan']}%")
            ->assertSee('1/5 Lengkap')
            ->assertSee('MKB')
            ->assertSee('MRP');

        // 2. Halaman Detail Layanan (Dashboard)
        Livewire::actingAs($operator)
            ->test(Dashboard::class, ['layanan' => $layanan])
            ->assertViewHas('progres', fn (array $p) => $p === $expected)
            ->assertSee("{$expected['persen_keseluruhan']}%")
            ->assertSee('1/5 Lengkap');

        // 3. Halaman Monitoring Admin (ReviewIndex)
        Livewire::actingAs($admin)
            ->test(ReviewIndex::class)
            ->assertViewHas('progresMap', fn (array $map) => $map[$layanan->id] === $expected)
            ->assertSee("{$expected['persen_keseluruhan']}%")
            ->assertSee('1/5 Lengkap');
    }

    public function test_pemilih_tahun_dan_session_tersinkron_antara_daftar_dan_detail_layanan(): void
    {
        $operator = User::factory()->operator()->create();
        $layanan = Layanan::factory()->ownedBy($operator)->create(['status_layanan' => 'berjalan']);

        // Isi MRP lengkap khusus di 2025, kosong di 2026
        $mrp2025 = MrpKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => 2025,
        ]);
        MrpInsiden::factory()->create([
            'mrp_konteks_id' => $mrp2025->id,
            'status' => MrpInsiden::STATUS_SELESAI,
            'created_by' => $operator->id,
        ]);

        Livewire::actingAs($operator)
            ->test(LayananIndex::class)
            ->set('tahun', 2025)
            ->assertViewHas('progresMap', fn (array $map) => $map[$layanan->id]['modul_lengkap'] === 1);

        $this->assertSame(2025, session('active_tahun_penilaian'));

        // Membuka Dashboard tanpa query parameter mewarisi tahun dari session
        Livewire::actingAs($operator)
            ->test(Dashboard::class, ['layanan' => $layanan])
            ->assertSet('tahun', 2025)
            ->assertViewHas('progres', fn (array $p) => $p['modul_lengkap'] === 1 && $p['tahun'] === 2025);
    }

    public function test_hanya_layanan_berjalan_yang_memicu_notifikasi_kelengkapan(): void
    {
        $tahun = (int) date('Y');
        $operator = User::factory()->operator()->create();

        Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Layanan Wajib Berjalan',
            'status_layanan' => 'berjalan',
        ]);
        Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Layanan Baru Direncanakan',
            'status_layanan' => 'direncanakan',
        ]);
        Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'Layanan Sudah Dihentikan',
            'status_layanan' => 'dihentikan',
        ]);

        $ringkasan = app(NotifikasiKelengkapanService::class)->ringkasanUntukOperator($operator, $tahun);

        $this->assertSame(1, $ringkasan['total_layanan_wajib']);
        $this->assertSame(1, $ringkasan['total_belum_lengkap']);
        $this->assertCount(1, $ringkasan['daftar_belum_lengkap']);
        $this->assertSame('Layanan Wajib Berjalan', $ringkasan['daftar_belum_lengkap'][0]['nama_layanan']);

        Livewire::actingAs($operator)
            ->test(NotifikasiBell::class)
            ->assertSee('Layanan Wajib Berjalan')
            ->assertDontSee('Layanan Baru Direncanakan')
            ->assertDontSee('Layanan Sudah Dihentikan');
    }

    public function test_fase_urgensi_tenggat_tahunan_berubah_sesuai_bulan_dan_lewat_batas(): void
    {
        $service = app(NotifikasiKelengkapanService::class);

        $faseInfo = $service->hitungUrgensi(2026, Carbon::create(2026, 3, 15, 10, 0));
        $this->assertSame('info', $faseInfo['level']);
        $this->assertSame('info', $faseInfo['token']);

        $fasePeringatan = $service->hitungUrgensi(2026, Carbon::create(2026, 10, 20, 10, 0));
        $this->assertSame('peringatan', $fasePeringatan['level']);
        $this->assertSame('warning', $fasePeringatan['token']);

        $faseMendesak = $service->hitungUrgensi(2026, Carbon::create(2026, 12, 10, 10, 0));
        $this->assertSame('mendesak', $faseMendesak['level']);
        $this->assertSame('danger', $faseMendesak['token']);

        $faseTerlambat = $service->hitungUrgensi(2026, Carbon::create(2027, 1, 5, 10, 0));
        $this->assertSame('mendesak', $faseTerlambat['level']);
        $this->assertSame('Melewati Tenggat', $faseTerlambat['label']);
        $this->assertLessThan(0, $faseTerlambat['sisa_hari']);
    }

    public function test_admin_mengirim_pengingat_manual_dan_operator_menandai_sudah_dibaca(): void
    {
        $tahun = (int) date('Y');
        $admin = User::factory()->admin()->create(['name' => 'Admin Diskominfo']);
        $operator = User::factory()->operator()->create(['name' => 'Operator OPD', 'nama_dinas' => 'Dinas Kesehatan']);
        $operatorLain = User::factory()->operator()->create(['name' => 'Operator Lain', 'nama_dinas' => 'Dinas Pendidikan']);

        $layanan = Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan' => 'SIMPUS Terpadu',
            'status_layanan' => 'berjalan',
        ]);

        // Admin mengirim pengingat dari halaman Monitoring
        Livewire::actingAs($admin)
            ->test(ReviewIndex::class)
            ->set('filterTahun', $tahun)
            ->call('bukaModalPengingat', $layanan->id)
            ->assertSet('showReminderModal', true)
            ->set('reminderCatatan', 'Mohon lengkapi seluruh modul sebelum rapat evaluasi.')
            ->call('kirimPengingat')
            ->assertHasNoErrors()
            ->assertSet('showReminderModal', false)
            ->assertDispatched('notifikasi-diperbarui');

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $operator->id,
            'type' => PengingatKelengkapanModul::class,
        ]);

        $notif = $operator->notifications()->firstOrFail();

        // Operator lain tidak melihat pengingat milik operator ini
        Livewire::actingAs($operatorLain)
            ->test(NotifikasiBell::class)
            ->assertDontSee('SIMPUS Terpadu')
            ->assertDontSee('Mohon lengkapi seluruh modul sebelum rapat evaluasi.');

        // Operator penerima melihat pengingat dan bisa menandai dibaca
        Livewire::actingAs($operator)
            ->test(NotifikasiBell::class)
            ->assertSee('SIMPUS Terpadu')
            ->assertSee('Mohon lengkapi seluruh modul sebelum rapat evaluasi.')
            ->assertViewHas('ringkasan', fn (array $r) => $r['unread_pengingat_count'] === 1)
            ->call('tandaiDibaca', $notif->id)
            ->assertViewHas('ringkasan', fn (array $r) => $r['unread_pengingat_count'] === 0);

        $this->assertNotNull($notif->fresh()->read_at);

        // Uji tandaiSemuaDibaca
        $admin->notify(new PengingatKelengkapanModul(
            $layanan,
            $tahun,
            app(LayananProgresService::class)->untukLayanan($layanan, $tahun),
            $admin,
            'Pengingat kedua',
        ));
        $operator->notify(new PengingatKelengkapanModul(
            $layanan,
            $tahun,
            app(LayananProgresService::class)->untukLayanan($layanan, $tahun),
            $admin,
            'Pengingat ketiga',
        ));

        Livewire::actingAs($operator)
            ->test(NotifikasiBell::class)
            ->assertViewHas('ringkasan', fn (array $r) => $r['unread_pengingat_count'] === 1)
            ->call('tandaiSemuaDibaca')
            ->assertViewHas('ringkasan', fn (array $r) => $r['unread_pengingat_count'] === 0);
    }

    public function test_operator_tidak_diizinkan_mengirim_pengingat_admin_403(): void
    {
        $operator = User::factory()->operator()->create();
        $layanan = Layanan::factory()->ownedBy($operator)->create(['status_layanan' => 'berjalan']);

        Livewire::actingAs($operator)
            ->test(ReviewIndex::class)
            ->call('bukaModalPengingat', $layanan->id)
            ->assertForbidden();
    }
}
