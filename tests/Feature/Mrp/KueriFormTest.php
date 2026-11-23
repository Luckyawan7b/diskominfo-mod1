<?php

namespace Tests\Feature\Mrp;

use App\Livewire\Mrp\Kueri\KueriForm;
use App\Livewire\Mrp\Kueri\KueriIndex;
use App\Models\MrpInsiden;
use App\Models\MrpKueri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class KueriFormTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_index_kueri_pencarian_semua_filter_dan_hapus(): void
    {
        $data = $this->siapkanDataMrp();

        $qNonInsiden = MrpKueri::factory()->selesai()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_kueri' => 'Q-2026-002',
            'judul' => 'Pertanyaan syarat pindah datang',
            'jenis' => MrpKueri::JENIS_PERTANYAAN,
            'urgensi' => MrpKueri::URGENSI_RENDAH,
            'status' => MrpKueri::STATUS_SELESAI,
            'apakah_insiden' => false,
        ]);

        Livewire::actingAs($data->operator)
            ->test(KueriIndex::class, ['konteks' => $data->konteks])
            ->assertViewHas('items', fn ($items) => $items->count() === 2)
            ->set('search', 'pindah datang')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_kueri === 'Q-2026-002')
            ->set('search', '')
            ->set('filterJenis', MrpKueri::JENIS_KELUHAN)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_kueri === 'Q-2026-001')
            ->set('filterJenis', '')
            ->set('filterUrgensi', MrpKueri::URGENSI_RENDAH)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_kueri === 'Q-2026-002')
            ->set('filterUrgensi', '')
            ->set('filterStatus', MrpKueri::STATUS_DIPROSES)
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_kueri === 'Q-2026-001')
            ->set('filterStatus', '')
            ->set('filterInsiden', 'ya')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_kueri === 'Q-2026-001')
            ->set('filterInsiden', 'tidak')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->id_kueri === 'Q-2026-002')
            ->call('deleteKueri', $qNonInsiden->id);

        $this->assertSoftDeleted('mrp_kueri', ['id' => $qNonInsiden->id]);
    }

    public function test_kueri_form_kalkulasi_waktu_otomatis_dan_buat_insiden_baru_atau_gabung_insiden(): void
    {
        $data = $this->siapkanDataMrp();

        // 1. Buat Kueri dengan mode_insiden = create_new + kalkulasi durasi real-time
        Livewire::actingAs($data->admin)
            ->test(KueriForm::class, ['konteks' => $data->konteks])
            ->call('isiPicSaya')
            ->set('waktu_masuk', '2026-06-10T08:00')
            ->set('waktu_selesai', '2026-06-10T10:30')
            ->assertSet('realisasi_penyelesaian', '2 Jam 30 Menit')
            ->set('cakupan_layanan', 'Penerbitan Akta')
            ->set('id_pengguna', '3517999988887777')
            ->set('judul', 'Server unggah berkas timeout')
            ->set('jenis', MrpKueri::JENIS_PELAPORAN)
            ->set('deskripsi', 'Unggahan dokumen ditolak karena gateway timeout')
            ->set('urgensi', MrpKueri::URGENSI_TINGGI)
            ->set('status', MrpKueri::STATUS_DIPROSES)
            ->set('apakah_insiden', true)
            ->set('mode_insiden', 'create_new')
            ->call('save')
            ->assertHasNoErrors();

        $qBaru = MrpKueri::where('id_kueri', 'Q-2026-002')->firstOrFail();
        $this->assertNotNull($qBaru->mrp_insiden_id);
        $this->assertNotSame($data->insiden->id, $qBaru->mrp_insiden_id);
        $this->assertSame('INC-2026-002', $qBaru->insiden->id_insiden);

        // 2. Edit Kueri untuk digabungkan ke Insiden yang sudah ada ($data->insiden = INC-2026-001)
        Livewire::actingAs($data->operator)
            ->test(KueriForm::class, ['konteks' => $data->konteks, 'kueri' => $qBaru])
            ->set('mode_insiden', 'existing')
            ->set('mrp_insiden_id', $data->insiden->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($data->insiden->id, $qBaru->fresh()->mrp_insiden_id);
    }

    public function test_proteksi_anti_idor_mrp_insiden_id_lintas_konteks_pada_kueri_form(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        // Mencoba menyuntikkan mrp_insiden_id milik konteks OPD lain ($lain->insiden->id)
        Livewire::actingAs($data->operator)
            ->test(KueriForm::class, ['konteks' => $data->konteks, 'kueri' => $data->kueri])
            ->set('apakah_insiden', true)
            ->set('mode_insiden', 'existing')
            ->set('mrp_insiden_id', $lain->insiden->id)
            ->call('save')
            ->assertHasNoErrors();

        // mrp_insiden_id dari konteks lain harus ditolak dan menjadi null
        $this->assertNull($data->kueri->fresh()->mrp_insiden_id);

        // Membuka kueri milik konteks lain -> 404
        $this->actingAs($data->admin)
            ->get(route('mrp.kueri.form', [$data->konteks, $lain->kueri]))
            ->assertNotFound();
    }

    public function test_kanal_masuk_dropdown_6_pilihan_dan_validasi_kondisional_lain_lain(): void
    {
        $data = $this->siapkanDataMrp();

        // 1. Jika memilih 'Lain-lain' tetapi kanal_masuk_lainnya dikosongkan -> gagal validasi
        Livewire::actingAs($data->operator)
            ->test(KueriForm::class, ['konteks' => $data->konteks])
            ->set('waktu_masuk', '2026-06-12T09:00')
            ->set('cakupan_layanan', 'Pengajuan KTP-el')
            ->set('id_pengguna', '3517111122223333')
            ->set('judul', 'Keluhan antrean loket')
            ->set('jenis', MrpKueri::JENIS_KELUHAN)
            ->set('deskripsi', 'Antrean layanan cukup panjang')
            ->set('kanal_masuk', MrpKueri::KANAL_LAIN_LAIN)
            ->set('kanal_masuk_lainnya', '')
            ->call('save')
            ->assertHasErrors(['kanal_masuk_lainnya']);

        // 2. Mengisi kanal_masuk = 'Lain-lain' beserta deskripsi kanal_masuk_lainnya -> tersimpan ke kolom kanal_masuk
        Livewire::actingAs($data->operator)
            ->test(KueriForm::class, ['konteks' => $data->konteks])
            ->set('waktu_masuk', '2026-06-12T09:00')
            ->set('cakupan_layanan', 'Pengajuan KTP-el')
            ->set('id_pengguna', '3517111122223333')
            ->set('judul', 'Keluhan antrean loket')
            ->set('jenis', MrpKueri::JENIS_KELUHAN)
            ->set('deskripsi', 'Antrean layanan cukup panjang')
            ->set('kanal_masuk', MrpKueri::KANAL_LAIN_LAIN)
            ->set('kanal_masuk_lainnya', 'Loket MPP Terpadu')
            ->call('save')
            ->assertHasNoErrors();

        $kueriCustom = MrpKueri::where('id_kueri', 'Q-2026-002')->firstOrFail();
        $this->assertSame('Loket MPP Terpadu', $kueriCustom->kanal_masuk);

        // 3. Saat kueri tersebut dibuka kembali untuk diedit, dropdown otomatis memilih 'Lain-lain' dan mengisi kanal_masuk_lainnya
        Livewire::actingAs($data->operator)
            ->test(KueriForm::class, ['konteks' => $data->konteks, 'kueri' => $kueriCustom])
            ->assertSet('kanal_masuk', MrpKueri::KANAL_LAIN_LAIN)
            ->assertSet('kanal_masuk_lainnya', 'Loket MPP Terpadu')
            ->set('kanal_masuk', 'Lentik')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Lentik', $kueriCustom->fresh()->kanal_masuk);
    }
}
