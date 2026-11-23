<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Mrp\PermintaanLayanan\PermintaanLayananForm;
use App\Livewire\Mrp\PermintaanLayanan\PermintaanLayananIndex;
use App\Models\MrpPermintaanLayanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class PermintaanLayananFormTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_index_pencarian_filter_status_urgensi_dan_hapus_permintaan(): void
    {
        $data = $this->siapkanDataMrp();

        MrpPermintaanLayanan::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_request' => 'SR-2026-002',
            'cakupan_layanan' => 'Pengajuan Cuti Tahunan',
            'status' => MrpPermintaanLayanan::STATUS_DIPROSES,
            'urgensi' => MrpPermintaanLayanan::URGENSI_TINGGI,
        ]);

        Livewire::actingAs($data->operator)
            ->test(PermintaanLayananIndex::class, ['konteks' => $data->konteks])
            ->assertViewHas('items', fn ($items) => $items->count() === 2)
            ->set('search', 'Cuti Tahunan')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_request === 'SR-2026-002')
            ->set('search', '')
            ->set('filterStatus', MrpPermintaanLayanan::STATUS_SELESAI)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_request === 'SR-2026-001')
            ->set('filterStatus', '')
            ->set('filterUrgensi', MrpPermintaanLayanan::URGENSI_TINGGI)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_request === 'SR-2026-002')
            ->call('deletePermintaan', $data->permintaan->id);

        $this->assertSoftDeleted('mrp_permintaan_layanan', ['id' => $data->permintaan->id]);
    }

    public function test_tambah_dan_edit_permintaan_layanan_oleh_operator_dan_admin(): void
    {
        $data = $this->siapkanDataMrp();

        // Buat baru oleh Operator + helper isiPicSaya & isiWaktuUpdateSekarang
        Livewire::actingAs($data->operator)
            ->test(PermintaanLayananForm::class, ['konteks' => $data->konteks])
            ->call('isiPicSaya')
            ->assertSet('pic', 'Andi Pratama (Dinas Kependudukan dan Pencatatan Sipil)')
            ->call('isiWaktuUpdateSekarang')
            ->set('id_pengguna', '3517000011112222')
            ->set('waktu_masuk', '2026-06-01T08:30')
            ->set('cakupan_layanan', 'Penerbitan Akta Kelahiran')
            ->set('email', 'pemohon@email.com')
            ->set('no_hp', '08123456789')
            ->set('kanal_masuk', 'Loket MPP')
            ->set('url_persyaratan', 'https://drive.contoh/akta-01')
            ->set('status', MrpPermintaanLayanan::STATUS_DIPROSES)
            ->set('urgensi', MrpPermintaanLayanan::URGENSI_SEDANG)
            ->set('tindakan', 'Verifikasi berkas kelahiran')
            ->set('catatan', 'Menunggu TTE Kepala Dinas')
            ->set('sla_respon', '≤ 1 jam')
            ->set('realisasi_respon', '30 menit')
            ->set('pencapaian_respon', MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI)
            ->set('sla_penyelesaian', '≤ 2 hari kerja')
            ->set('realisasi_penyelesaian', '1 hari kerja')
            ->set('pencapaian_penyelesaian', MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('mrp.permintaan.index', $data->konteks));

        $baru = MrpPermintaanLayanan::where('id_request', 'SR-2026-002')->firstOrFail();

        // Edit oleh Admin (Full CRUD)
        Livewire::actingAs($data->admin)
            ->test(PermintaanLayananForm::class, ['konteks' => $data->konteks, 'permintaan' => $baru])
            ->set('status', MrpPermintaanLayanan::STATUS_SELESAI)
            ->set('catatan', 'Akta telah terbit dan dikirim ke pemohon')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(MrpPermintaanLayanan::STATUS_SELESAI, $baru->fresh()->status);
        $this->assertSame($data->admin->id, $baru->fresh()->updated_by);
    }

    public function test_validasi_wajib_dan_proteksi_lintas_konteks_pada_permintaan_form(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        Livewire::actingAs($data->operator)
            ->test(PermintaanLayananForm::class, ['konteks' => $data->konteks])
            ->set('id_pengguna', '')
            ->set('cakupan_layanan', '')
            ->call('save')
            ->assertHasErrors(['id_pengguna', 'cakupan_layanan']);

        // Membuka permintaan milik konteks lain pada konteks $data -> 404
        $this->actingAs($data->admin)
            ->get(route('mrp.permintaan.form', [$data->konteks, $lain->permintaan]))
            ->assertNotFound();

        // Operator lain mencoba memanggil save pada konteks $data -> 403
        Livewire::actingAs($lain->operator)
            ->test(PermintaanLayananForm::class, ['konteks' => $data->konteks])
            ->call('save')
            ->assertForbidden();
    }
}
