<?php

namespace Tests\Feature\Layanan;

use App\Livewire\Admin\TrashIndex;
use App\Livewire\Konteks\KonteksIndex;
use App\Livewire\Layanan\LayananPengaturan;
use App\Livewire\Mpn\Konteks\KonteksMpnIndex;
use App\Livewire\Mpr\Konteks\KonteksMprIndex;
use App\Models\Layanan;
use App\Models\MpnKonteks;
use App\Models\MpnPengetahuan;
use App\Models\MprAnalisisRisiko;
use App\Models\MprKonteks;
use App\Models\MprLogbook;
use App\Models\MprPerubahan;
use App\Models\MrKonteks;
use App\Models\MrLampiran;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\Role;
use App\Models\User;
use App\Services\LayananRingkasanData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LayananPengaturanTest extends TestCase
{
    use RefreshDatabase;

    private function buatRolesDanUsers(): object
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);

        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $operator = User::factory()->create(['role_id' => $roleOperator->id, 'nama_dinas' => 'Diskominfo']);
        $operatorLain = User::factory()->create(['role_id' => $roleOperator->id, 'nama_dinas' => 'Bappeda']);

        return (object) compact('admin', 'operator', 'operatorLain');
    }

    public function test_otorisasi_halaman_pengaturan_layanan(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Portal Satu Data',
        ]);
        // Buat 1 layanan milik operatorLain supaya tidak terhadang middleware EnsureHasLayanan
        Layanan::factory()->create(['created_by' => $actors->operatorLain->id]);

        // 1. Guest diarahkan ke login
        $this->get(route('layanan.pengaturan', $layanan))
            ->assertRedirect(route('login'));

        // 2. Operator pemilik dapat membuka halaman pengaturan
        $this->actingAs($actors->operator)
            ->get(route('layanan.pengaturan', $layanan))
            ->assertOk()
            ->assertSee('Layanan Portal Satu Data')
            ->assertSee('Zona Berbahaya');

        // 3. Operator lain mendapat 403
        $this->actingAs($actors->operatorLain)
            ->get(route('layanan.pengaturan', $layanan))
            ->assertForbidden();

        // 4. Admin dialihkan oleh middleware role:operator (dan ditolak 403 jika mount langsung)
        $this->actingAs($actors->admin)
            ->get(route('layanan.pengaturan', $layanan))
            ->assertRedirect(route('layanan.index'));

        Livewire::actingAs($actors->admin)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->assertForbidden();
    }

    public function test_hapus_layanan_kosong_berhasil_soft_delete_dan_bersihkan_session(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Salah Input',
        ]);

        session(['active_layanan_id' => $layanan->id]);

        Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->call('bukaModalHapus')
            ->assertSet('showDeleteModal', true)
            ->set('konfirmasiNama', 'Layanan Salah Input')
            ->call('hapus')
            ->assertHasNoErrors()
            ->assertRedirect(route('layanan.index'));

        $terhapus = Layanan::withTrashed()->find($layanan->id);
        $this->assertNotNull($terhapus->deleted_at);
        $this->assertSame($actors->operator->id, $terhapus->deleted_by);
        $this->assertNull(session('active_layanan_id'));
    }

    public function test_konfirmasi_nama_salah_menghasilkan_error_validasi_dan_tidak_terhapus(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Resmi',
        ]);

        Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->call('bukaModalHapus')
            ->set('konfirmasiNama', 'Nama Yang Salah')
            ->call('hapus')
            ->assertHasErrors(['konfirmasiNama']);

        $this->assertNull(Layanan::find($layanan->id)->deleted_at);
    }

    public function test_layanan_berisi_data_wajib_centang_paham_dampak_dan_anak_tetap_utuh(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan SPBE Terpadu',
        ]);

        $mrKonteks = MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'nama_upr' => 'Bidang Aptika',
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko' => 10,
            'created_by' => $actors->operator->id,
        ]);

        $risiko = MrRisiko::create([
            'mr_konteks_id' => $mrKonteks->id,
            'kode_risiko' => 'R-01',
            'peristiwa_risiko' => 'Server down',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'besaran_risiko' => 12,
            'created_by' => $actors->operator->id,
        ]);

        $mpnKonteks = MpnKonteks::create([
            'layanan_id' => $layanan->id,
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'created_by' => $actors->operator->id,
        ]);

        $mprKonteks = MprKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'tahun_penilaian' => 2026,
            'created_by' => $actors->operator->id,
        ]);

        // Tanpa centang pahamDampak -> ditolak
        Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->call('bukaModalHapus')
            ->set('konfirmasiNama', 'Layanan SPBE Terpadu')
            ->set('pahamDampak', false)
            ->call('hapus')
            ->assertHasErrors(['pahamDampak']);

        $this->assertNull(Layanan::find($layanan->id)->deleted_at);

        // Dengan centang pahamDampak -> berhasil soft delete
        Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->call('bukaModalHapus')
            ->set('konfirmasiNama', 'Layanan SPBE Terpadu')
            ->set('pahamDampak', true)
            ->call('hapus')
            ->assertHasNoErrors()
            ->assertRedirect(route('layanan.index'));

        $this->assertSoftDeleted('layanans', ['id' => $layanan->id]);

        // Baris anak di MR, MPN, dan MPR tetap ada dan tidak di-soft-delete
        $this->assertNotNull(MrKonteks::find($mrKonteks->id));
        $this->assertNotNull(MrRisiko::find($risiko->id));
        $this->assertNotNull(MpnKonteks::find($mpnKonteks->id));
        $this->assertNotNull(MprKonteks::find($mprKonteks->id));
    }

    public function test_setelah_soft_delete_konteks_tidak_muncul_dan_kembali_setelah_restore_admin(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layananTerhapus = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Dihapus Sementara',
        ]);
        $layananAktif = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Tetap Aktif',
        ]);

        MrKonteks::create([
            'layanan_id' => $layananTerhapus->id,
            'nama_instansi' => 'Diskominfo',
            'nama_upr' => 'UPR Tersembunyi MR',
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko' => 10,
            'created_by' => $actors->operator->id,
        ]);

        MpnKonteks::create([
            'layanan_id' => $layananTerhapus->id,
            'tahun_penilaian' => 2029,
            'tahun_pelaksanaan' => 2029,
            'created_by' => $actors->operator->id,
        ]);

        MprKonteks::create([
            'layanan_id' => $layananTerhapus->id,
            'nama_instansi' => 'Instansi Tersembunyi MPR',
            'tahun_penilaian' => 2028,
            'created_by' => $actors->operator->id,
        ]);

        $this->actingAs($actors->operator);
        $layananTerhapus->delete();

        // Daftar konteks tidak menampilkan konteks dari layanan yang sudah di-soft-delete
        Livewire::actingAs($actors->operator)
            ->test(KonteksIndex::class)
            ->assertDontSee('UPR Tersembunyi MR');

        Livewire::actingAs($actors->operator)
            ->test(KonteksMpnIndex::class)
            ->assertDontSee('Layanan Dihapus Sementara');

        Livewire::actingAs($actors->operator)
            ->test(KonteksMprIndex::class)
            ->assertDontSee('Instansi Tersembunyi MPR');

        // Admin memulihkan layanan dari Tempat Sampah
        Livewire::actingAs($actors->admin)
            ->test(TrashIndex::class)
            ->call('restore', 'layanan', $layananTerhapus->id);

        $this->assertNull(Layanan::find($layananTerhapus->id)->deleted_at);

        // Setelah dipulihkan, konteks kembali terlihat
        Livewire::actingAs($actors->operator)
            ->test(KonteksIndex::class)
            ->assertSee('UPR Tersembunyi MR');

        Livewire::actingAs($actors->operator)
            ->test(KonteksMpnIndex::class)
            ->assertSee('Layanan Dihapus Sementara');

        Livewire::actingAs($actors->operator)
            ->test(KonteksMprIndex::class)
            ->assertSee('Instansi Tersembunyi MPR');
    }

    public function test_ringkasan_dampak_menghitung_dengan_benar_untuk_5_modul(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create(['created_by' => $actors->operator->id]);

        $service = app(LayananRingkasanData::class);

        // Kasus kosong
        $kosong = $service->untuk($layanan);
        $this->assertTrue($kosong['kosong']);
        $this->assertSame(0, $kosong['total_item']);
        $this->assertSame(0, $kosong['jumlah_modul_terisi']);
        $this->assertSame(5, $kosong['total_modul']);

        // Isi data di MR, MPN, MPR
        $mrKonteks = MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'nama_upr' => 'UPR 1',
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko' => 10,
            'created_by' => $actors->operator->id,
        ]);
        $risiko = MrRisiko::create([
            'mr_konteks_id' => $mrKonteks->id,
            'kode_risiko' => 'R-101',
            'peristiwa_risiko' => 'Gangguan jaringan',
            'level_kemungkinan' => 2,
            'level_dampak' => 3,
            'besaran_risiko' => 6,
            'created_by' => $actors->operator->id,
        ]);
        $pemantauan = MrPemantauanRisiko::create([
            'mr_risiko_id' => $risiko->id,
            'periode' => 'semester_1',
            'tahun' => 2026,
            'hasil_pelaksanaan' => 'Sesuai rencana',
            'created_by' => $actors->operator->id,
        ]);
        MrLampiran::create([
            'lampirable_type' => MrPemantauanRisiko::class,
            'lampirable_id' => $pemantauan->id,
            'nama_file' => 'bukti.pdf',
            'path_file' => 'lampiran/bukti.pdf',
            'uploaded_by' => $actors->operator->id,
        ]);

        $mpnKonteks = MpnKonteks::create([
            'layanan_id' => $layanan->id,
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'created_by' => $actors->operator->id,
        ]);
        $aspek = \App\Models\RefAspekPemdi::firstOrCreate(['nama' => 'Aspek Tes']);
        $indikator = \App\Models\RefIndikatorPemdi::firstOrCreate([
            'ref_aspek_pemdi_id' => $aspek->id,
            'nama' => 'Indikator Tes',
        ]);
        MpnPengetahuan::create([
            'mpn_konteks_id' => $mpnKonteks->id,
            'nama_sub_fitur' => 'Sub Fitur Backup',
            'layanan_prioritas' => true,
            'nama_pengetahuan' => 'SOP Backup Database',
            'sudah_terdokumentasi' => 'Sudah',
            'ref_aspek_pemdi_id' => $aspek->id,
            'ref_indikator_pemdi_id' => $indikator->id,
            'apakah_terdokumentasi' => true,
            'created_by' => $actors->operator->id,
        ]);

        $mprKonteks = MprKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'tahun_penilaian' => 2026,
            'created_by' => $actors->operator->id,
        ]);
        $perubahan = MprPerubahan::factory()->create([
            'mpr_konteks_id' => $mprKonteks->id,
            'created_by' => $actors->operator->id,
        ]);
        MprAnalisisRisiko::factory()->create([
            'mpr_perubahan_id' => $perubahan->id,
            'layanan_id' => $layanan->id,
            'created_by' => $actors->operator->id,
        ]);

        $terisi = $service->untuk($layanan);
        $this->assertFalse($terisi['kosong']);
        $this->assertSame(3, $terisi['jumlah_modul_terisi']);
        $this->assertSame(['konteks' => 1, 'risiko' => 1, 'pemantauan' => 1, 'lampiran' => 1], $terisi['mr']);
        $this->assertSame(['konteks' => 1, 'pengetahuan' => 1, 'pengumpulan' => 0], $terisi['mpn']);
        $this->assertSame(1, $terisi['mpr']['konteks']);
        $this->assertSame(1, $terisi['mpr']['perubahan']);
        $this->assertSame(1, $terisi['mpr']['analisis_risiko']);
    }

    public function test_force_delete_layanan_dari_tempat_sampah_menghapus_file_fisik_dan_mr_lampiran(): void
    {
        Storage::fake('public');

        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Akan Force Delete',
        ]);

        // 1. Lampiran pada MrRisiko & MrPemantauanRisiko
        $mrKonteks = MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'nama_upr' => 'UPR 1',
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko' => 10,
            'created_by' => $actors->operator->id,
        ]);
        $risiko = MrRisiko::create([
            'mr_konteks_id' => $mrKonteks->id,
            'kode_risiko' => 'R-201',
            'peristiwa_risiko' => 'Insiden server',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'besaran_risiko' => 9,
            'created_by' => $actors->operator->id,
        ]);
        $pemantauan = MrPemantauanRisiko::create([
            'mr_risiko_id' => $risiko->id,
            'periode' => 'semester_1',
            'tahun' => 2026,
            'hasil_pelaksanaan' => 'Tindak lanjut selesai',
            'created_by' => $actors->operator->id,
        ]);

        Storage::disk('public')->put('lampiran/risiko.pdf', 'isi-risiko');
        Storage::disk('public')->put('lampiran/pemantauan.pdf', 'isi-pemantauan');

        $lampiranRisiko = MrLampiran::create([
            'lampirable_type' => MrRisiko::class,
            'lampirable_id' => $risiko->id,
            'nama_file' => 'risiko.pdf',
            'path_file' => 'lampiran/risiko.pdf',
            'uploaded_by' => $actors->operator->id,
        ]);
        $lampiranPemantauan = MrLampiran::create([
            'lampirable_type' => MrPemantauanRisiko::class,
            'lampirable_id' => $pemantauan->id,
            'nama_file' => 'pemantauan.pdf',
            'path_file' => 'lampiran/pemantauan.pdf',
            'uploaded_by' => $actors->operator->id,
        ]);

        // 2. Lampiran pada MprLogbook
        $mprKonteks = MprKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Diskominfo',
            'tahun_penilaian' => 2026,
            'created_by' => $actors->operator->id,
        ]);
        $perubahan = MprPerubahan::factory()->create([
            'mpr_konteks_id' => $mprKonteks->id,
            'created_by' => $actors->operator->id,
        ]);
        $logbook = MprLogbook::create([
            'mpr_perubahan_id' => $perubahan->id,
            'unit_pelaksana' => 'Aptika',
            'pic_pelaksana' => 'Budi',
            'status_perubahan' => 'Berhasil',
        ]);

        Storage::disk('public')->put('lampiran/logbook.pdf', 'isi-logbook');
        $lampiranLogbook = MrLampiran::create([
            'lampirable_type' => MprLogbook::class,
            'lampirable_id' => $logbook->id,
            'nama_file' => 'logbook.pdf',
            'path_file' => 'lampiran/logbook.pdf',
            'uploaded_by' => $actors->operator->id,
        ]);

        // Soft delete layanan terlebih dahulu
        $this->actingAs($actors->operator);
        $layanan->delete();

        // Force delete oleh Admin lewat TrashIndex
        Livewire::actingAs($actors->admin)
            ->test(TrashIndex::class)
            ->call('openForceDeleteModal', 'layanan', $layanan->id, 'Layanan Akan Force Delete')
            ->assertSee('Peringatan:')
            ->set('forceDeleteInput', 'Layanan Akan Force Delete')
            ->call('executeForceDelete');

        $this->assertNull(Layanan::withTrashed()->find($layanan->id));
        $this->assertSame(0, MrLampiran::withTrashed()->whereIn('id', [
            $lampiranRisiko->id,
            $lampiranPemantauan->id,
            $lampiranLogbook->id,
        ])->count());

        Storage::disk('public')->assertMissing('lampiran/risiko.pdf');
        Storage::disk('public')->assertMissing('lampiran/pemantauan.pdf');
        Storage::disk('public')->assertMissing('lampiran/logbook.pdf');
    }

    public function test_hentikan_layanan_mengubah_status_dan_bisa_diaktifkan_kembali(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'status_layanan' => 'berjalan',
        ]);

        // Hentikan lewat tombol Zona Berbahaya
        Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->call('toggleHentikanLayanan')
            ->assertSet('status_layanan', 'dihentikan');

        $this->assertSame('dihentikan', $layanan->fresh()->status_layanan);

        // Aktifkan kembali
        Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan->fresh()])
            ->call('toggleHentikanLayanan')
            ->assertSet('status_layanan', 'berjalan');

        $this->assertSame('berjalan', $layanan->fresh()->status_layanan);
    }

    public function test_aksi_hapus_dipanggil_oleh_non_pemilik_menghasilkan_403(): void
    {
        $actors = $this->buatRolesDanUsers();
        $layanan = Layanan::factory()->create([
            'created_by' => $actors->operator->id,
            'nama_layanan' => 'Layanan Milik Operator 1',
        ]);

        $component = Livewire::actingAs($actors->operator)
            ->test(LayananPengaturan::class, ['layanan' => $layanan])
            ->set('konfirmasiNama', 'Layanan Milik Operator 1');

        // Simulasikan pergantian user ke operatorLain saat memanggil method hapus()
        $this->actingAs($actors->operatorLain);
        $component->call('hapus')->assertForbidden();

        $this->assertNull(Layanan::find($layanan->id)->deleted_at);
    }
}
