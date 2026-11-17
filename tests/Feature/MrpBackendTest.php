<?php

namespace Tests\Feature;

use App\Livewire\Admin\TrashIndex;
use App\Livewire\Mrp\Insiden\InsidenForm;
use App\Livewire\Mrp\Konteks\KonteksMrpHub;
use App\Livewire\Mrp\Konteks\KonteksMrpIndex;
use App\Livewire\Mrp\Kueri\KueriForm;
use App\Livewire\Mrp\Masalah\MasalahForm;
use App\Livewire\Mrp\PermintaanLayanan\PermintaanLayananForm;
use App\Models\Layanan;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\Role;
use App\Models\User;
use App\Services\Export\MrpExcelExporter;
use App\Services\LayananRingkasanData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MrpBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_mrp_id_generator_generates_sequential_codes_and_respects_soft_deletes(): void
    {
        $konteks = MrpKonteks::factory()->create(['tahun_penilaian' => 2026]);

        $sr1 = MrpPermintaanLayanan::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'waktu_masuk'    => '2026-05-01 09:00:00',
        ]);
        $this->assertSame('SR-2026-001', $sr1->id_request);

        // Soft-delete sr1 -> sr2 harus tetap SR-2026-002 (tidak mendaur ulang kode yang sudah dihapus)
        $sr1->delete();

        $sr2 = MrpPermintaanLayanan::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'waktu_masuk'    => '2026-05-02 09:00:00',
        ]);
        $this->assertSame('SR-2026-002', $sr2->id_request);

        // Verifikasi generator untuk Kueri, Insiden, dan Masalah
        $q1 = MrpKueri::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'waktu_masuk'    => '2026-05-01 10:00:00',
        ]);
        $this->assertSame('Q-2026-001', $q1->id_kueri);

        $inc1 = MrpInsiden::factory()->create([
            'mrp_konteks_id'   => $konteks->id,
            'waktu_terdeteksi' => '2026-05-01 11:00:00',
        ]);
        $this->assertSame('INC-2026-001', $inc1->id_insiden);

        $prb1 = MrpMasalah::factory()->create([
            'mrp_konteks_id' => $konteks->id,
        ]);
        $this->assertSame('PRB-2026-001', $prb1->id_masalah);
    }

    public function test_realisasi_waktu_penyelesaian_calculated_automatically_on_kueri_and_insiden(): void
    {
        $konteks = MrpKonteks::factory()->create(['tahun_penilaian' => 2026]);

        // Kueri: 09:10 s/d 17:10 -> 8 Jam 00 Menit
        $kueri = MrpKueri::factory()->create([
            'mrp_konteks_id'         => $konteks->id,
            'waktu_masuk'            => '2026-05-01 09:10:00',
            'waktu_selesai'          => '2026-05-01 17:10:00',
            'realisasi_penyelesaian' => null,
        ]);
        $this->assertSame('8 Jam 00 Menit', $kueri->realisasi_penyelesaian);

        // Update waktu_selesai ke 17:55 -> otomatis terhitung ulang jadi 8 Jam 45 Menit
        $kueri->update(['waktu_selesai' => '2026-05-01 17:55:00']);
        $this->assertSame('8 Jam 45 Menit', $kueri->fresh()->realisasi_penyelesaian);

        // Insiden: 07:52 s/d 11:30 -> 3 Jam 38 Menit
        $insiden = MrpInsiden::factory()->create([
            'mrp_konteks_id'         => $konteks->id,
            'waktu_terdeteksi'       => '2026-09-01 07:52:00',
            'waktu_selesai'          => '2026-09-01 11:30:00',
            'realisasi_penyelesaian' => null,
        ]);
        $this->assertSame('3 Jam 38 Menit', $insiden->realisasi_penyelesaian);
    }

    public function test_hierarchical_1_to_many_relations_and_conditional_cleanup_hooks(): void
    {
        $operator = User::factory()->operator()->create();
        $admin = User::factory()->admin()->create();
        $layanan = Layanan::factory()->create(['created_by' => $operator->id]);

        $konteks = MrpKonteks::untukLayananTahun($layanan, 2026);
        $this->assertTrue($konteks->isEditableBy($operator));
        $this->assertTrue($konteks->isEditableBy($admin));

        // 1 Masalah menaungi 2 Insiden
        $masalah = MrpMasalah::factory()->create([
            'mrp_konteks_id'              => $konteks->id,
            'apakah_memerlukan_perubahan' => true,
            'deskripsi_perubahan'         => 'Upgrade server & load balancer',
        ]);

        $insiden1 = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_masalah_id' => $masalah->id,
        ]);
        $insiden2 = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_masalah_id' => $masalah->id,
        ]);

        // 1 Insiden menaungi 2 Kueri Asal
        $kueri1 = MrpKueri::factory()->sebagaiInsiden()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_insiden_id' => $insiden1->id,
            'id_pengguna'    => 'NIP-19850712',
            'email'          => 'sari@asn.go.id',
        ]);
        $kueri2 = MrpKueri::factory()->sebagaiInsiden()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_insiden_id' => $insiden1->id,
            'id_pengguna'    => 'NIP-19900203',
            'email'          => 'dewa@asn.go.id',
        ]);

        $this->assertCount(2, $masalah->insiden);
        $this->assertCount(2, $insiden1->kueriAsal);
        $this->assertSame('NIP-19850712 (sari@asn.go.id)', $kueri1->identitas_pelapor);

        // Jika apakah_insiden diubah menjadi false -> mrp_insiden_id otomatis di-reset ke null
        $this->actingAs($admin);
        $kueri2->update(['apakah_insiden' => false]);
        $this->assertNull($kueri2->fresh()->mrp_insiden_id);
        $this->assertSame($admin->id, $kueri2->fresh()->updated_by);

        // Jika apakah_memerlukan_perubahan pada Masalah diubah jadi false -> deskripsi_perubahan di-reset ke null
        $masalah->update(['apakah_memerlukan_perubahan' => false]);
        $this->assertNull($masalah->fresh()->deskripsi_perubahan);
        $this->assertSame($admin->id, $masalah->fresh()->updated_by);

        // Verifikasi SoftDeletes + deleted_by
        $insiden2->delete();
        $this->assertSoftDeleted('mrp_insiden', [
            'id'         => $insiden2->id,
            'deleted_by' => $admin->id,
        ]);
    }

    public function test_livewire_crud_for_operator_and_admin_across_all_4_mrp_forms_and_excel_export(): void
    {
        Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
        Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);

        $operator = User::factory()->operator()->create(['nama_dinas' => 'Disdukcapil']);
        $admin = User::factory()->admin()->create();
        $layanan = Layanan::factory()->create([
            'created_by'   => $operator->id,
            'nama_layanan' => 'Layanan Kependudukan Online',
        ]);

        // 1. Admin dapat membuat Konteks MRP Baru
        Livewire::actingAs($admin)
            ->test(KonteksMrpIndex::class, ['layanan' => $layanan])
            ->set('newTahun', 2026)
            ->call('createKonteks')
            ->assertHasNoErrors();

        $konteks = MrpKonteks::where('layanan_id', $layanan->id)->where('tahun_penilaian', 2026)->firstOrFail();

        // 2. Operator menambah Permintaan Layanan (Form 2)
        Livewire::actingAs($operator)
            ->test(PermintaanLayananForm::class, ['konteks' => $konteks])
            ->set('id_pengguna', '3517xxxxxxxx0001')
            ->set('waktu_masuk', '2026-05-01T09:15')
            ->set('cakupan_layanan', 'Pengajuan Kartu Keluarga (KK)')
            ->set('email', 'budi@email.com')
            ->set('kanal_masuk', 'Website')
            ->set('status', 'Selesai')
            ->set('urgensi', 'Sedang')
            ->set('sla_respon', '≤ 1 jam')
            ->set('realisasi_respon', '45 menit')
            ->set('pencapaian_respon', 'Tercapai')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mrp_permintaan_layanan', [
            'mrp_konteks_id'  => $konteks->id,
            'id_request'      => 'SR-2026-001',
            'cakupan_layanan' => 'Pengajuan Kartu Keluarga (KK)',
        ]);

        // 3. Admin menambah Kueri (Form 3a) sekaligus membuat Insiden Baru otomatis (Form 3b)
        Livewire::actingAs($admin)
            ->test(KueriForm::class, ['konteks' => $konteks])
            ->set('waktu_masuk', '2026-05-09T07:52')
            ->set('cakupan_layanan', 'Pengajuan KTP-el')
            ->set('id_pengguna', '3517xxxxxxxx0410')
            ->set('judul', 'Website kependudukan tidak bisa diakses')
            ->set('jenis', 'Keluhan')
            ->set('deskripsi', 'Situs layanan menampilkan error 503')
            ->set('urgensi', 'Tinggi')
            ->set('status', 'Diproses')
            ->set('apakah_insiden', true)
            ->set('mode_insiden', 'create_new')
            ->call('save')
            ->assertHasNoErrors();

        $kueri = MrpKueri::where('mrp_konteks_id', $konteks->id)->firstOrFail();
        $this->assertNotNull($kueri->mrp_insiden_id);

        $insiden = MrpInsiden::findOrFail($kueri->mrp_insiden_id);
        $this->assertSame('INC-2026-001', $insiden->id_insiden);

        // 4. Admin mengedit Insiden (Form 3b) sekaligus membuat Masalah Baru otomatis (Form 3c)
        Livewire::actingAs($admin)
            ->test(InsidenForm::class, ['konteks' => $konteks, 'insiden' => $insiden])
            ->set('diagnosa_awal', 'Server web kelebihan beban')
            ->set('tindakan', 'Restart server web dan tambah kapasitas')
            ->set('waktu_selesai', '2026-05-09T09:52')
            ->set('status', 'Selesai')
            ->set('apakah_berulang', true)
            ->set('mode_masalah', 'create_new')
            ->set('selectedKueriIds', [$kueri->id])
            ->call('save')
            ->assertHasNoErrors();

        $insiden->refresh();
        $this->assertSame('2 Jam 00 Menit', $insiden->realisasi_penyelesaian);
        $this->assertNotNull($insiden->mrp_masalah_id);

        $masalah = MrpMasalah::findOrFail($insiden->mrp_masalah_id);
        $this->assertSame('PRB-2026-001', $masalah->id_masalah);

        // 5. Operator mengedit Masalah (Form 3c)
        Livewire::actingAs($operator)
            ->test(MasalahForm::class, ['konteks' => $konteks, 'masalah' => $masalah])
            ->set('solusi_permanen', 'Implementasi load balancer dan auto-scaling')
            ->set('apakah_memerlukan_perubahan', true)
            ->set('deskripsi_perubahan', 'Konfigurasi infrastruktur load balancer')
            ->set('selectedInsidenIds', [$insiden->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mrp_masalah', [
            'id'                          => $masalah->id,
            'apakah_memerlukan_perubahan' => true,
            'deskripsi_perubahan'         => 'Konfigurasi infrastruktur load balancer',
        ]);

        // 6. Hub MRP & Export Excel (.xlsx)
        Livewire::actingAs($admin)
            ->test(KonteksMrpHub::class, ['konteks' => $konteks])
            ->assertOk()
            ->assertSee('Layanan Kependudukan Online');

        $exporter = new MrpExcelExporter($konteks);
        $spreadsheet = $exporter->buildSpreadsheet();
        $this->assertSame(4, $spreadsheet->getSheetCount());

        // 7. Tempat Sampah (TrashIndex) memulihkan item MRP
        $masalah->delete();
        $this->assertSoftDeleted('mrp_masalah', ['id' => $masalah->id]);

        Livewire::actingAs($admin)
            ->test(TrashIndex::class)
            ->set('activeTab', 'mrp_masalah')
            ->call('restore', 'mrp_masalah', $masalah->id);

        $this->assertNull($masalah->fresh()->deleted_at);
    }

    public function test_database_seeder_populates_mrp_demo_data_and_ringkasan_layanan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('mrp_konteks', 1);
        $this->assertDatabaseCount('mrp_permintaan_layanan', 4);
        $this->assertDatabaseCount('mrp_kueri', 13);
        $this->assertDatabaseCount('mrp_insiden', 4);
        $this->assertDatabaseCount('mrp_masalah', 2);

        $layanan = Layanan::firstOrFail();
        $ringkasan = app(LayananRingkasanData::class)->untuk($layanan);

        $this->assertTrue($ringkasan['modul']['mrl']['aktif']);
        $this->assertTrue($ringkasan['modul']['mrl']['terisi']);
        $this->assertSame([
            'konteks'            => 1,
            'permintaan_layanan' => 4,
            'kueri'              => 13,
            'insiden'            => 4,
            'masalah'            => 2,
        ], $ringkasan['mrl']);
    }
}
