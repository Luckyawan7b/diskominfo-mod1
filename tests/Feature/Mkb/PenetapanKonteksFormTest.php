<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Mkb\PenetapanKonteks\PenetapanKonteksForm;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class PenetapanKonteksFormTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_admin_tidak_bisa_menyimpan_atau_menghapus_di_semua_tab_403(): void
    {
        $data = $this->siapkanDataMkb();

        foreach ([
            ['saveRuangLingkup'],
            ['prefillDariLayanan'],
            ['addTimRow', MkbTim::JENIS_TIM_MKB],
            ['removeTimRow', MkbTim::JENIS_TIM_MKB, 0],
            ['loadTemplateTim', MkbTim::JENIS_TIM_MKB],
            ['saveTim', MkbTim::JENIS_TIM_MKB],
            ['addKomunikasiRow'],
            ['removeKomunikasiRow', 0],
            ['loadTemplateKomunikasi'],
            ['saveKomunikasi'],
            ['addKontakRow', 'internal'],
            ['removeKontakRow', 0],
            ['saveKontak'],
            ['addSumberDayaRow', MkbSumberDaya::KATEGORI_SDM],
            ['removeSumberDayaRow', MkbSumberDaya::KATEGORI_SDM, 0],
            ['loadTemplateSumberDaya', MkbSumberDaya::KATEGORI_SDM],
            ['saveSumberDaya', MkbSumberDaya::KATEGORI_SDM],
            ['addAksesTikRow'],
            ['removeAksesTikRow', 0],
            ['loadTemplateAksesTik'],
            ['saveAksesTik'],
        ] as $callArgs) {
            $method = array_shift($callArgs);
            Livewire::actingAs($data->admin)
                ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks])
                ->call($method, ...$callArgs)
                ->assertForbidden();
        }
    }

    public function test_admin_melihat_form_penetapan_konteks_read_only(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('mkb.penetapan-konteks.form', $data->konteks))
            ->assertOk()
            ->assertDontSee('Simpan Ruang Lingkup');

        Livewire::actingAs($data->admin)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', false);
    }

    public function test_operator_lain_ditolak_403(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();

        $this->actingAs($lain->operator)
            ->get(route('mkb.penetapan-konteks.form', $data->konteks))
            ->assertForbidden();
    }

    public function test_navigasi_tab_dan_subtab_menyimpan_otomatis_secara_quiet(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks, 'activeTab' => 'tab_tidak_valid'])
            ->assertSet('activeTab', 'ruang_lingkup')
            ->set('nama_instansi', 'Dinas Kominfo Update Quiet')
            ->set('nama_layanan_prioritas', 'Portal Layanan Quiet')
            ->call('setTab', 'tim')
            ->assertSet('activeTab', 'tim')
            ->call('setTimSubTab', MkbTim::JENIS_TANGGAP_INSIDEN)
            ->assertSet('activeTimSubTab', MkbTim::JENIS_TANGGAP_INSIDEN)
            ->call('setTab', 'sumber_daya')
            ->call('setSdSubTab', 'akses_tik')
            ->assertSet('activeSdSubTab', 'akses_tik');

        $this->assertDatabaseHas('mkb_konteks', [
            'id' => $data->konteks->id,
            'nama_instansi' => 'Dinas Kominfo Update Quiet',
            'nama_layanan_prioritas' => 'Portal Layanan Quiet',
        ]);
    }

    public function test_tab_ruang_lingkup_validasi_wajib_dan_simpan_formulir_1(): void
    {
        $data = $this->siapkanDataMkb();

        $komponen = Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks])
            ->set('nama_instansi', '')
            ->set('nama_layanan_prioritas', '')
            ->call('saveRuangLingkup')
            ->assertHasErrors([
                'nama_instansi' => 'required',
                'nama_layanan_prioritas' => 'required',
            ]);

        $komponen->set('nama_instansi', 'Dinas Kominfo Kabupaten')
            ->set('id_layanan_prioritas', 'LDP-KOMINFO-01')
            ->set('nama_layanan_prioritas', 'Portal Satu Data')
            ->set('jenis_layanan', 'Publik')
            ->set('kategori_layanan', 'Sangat Kritis')
            ->set('pengguna_utama', 'Masyarakat Umum')
            ->set('jumlah_pengguna', '1.000 pemohon/hari')
            ->set('target_ola', '99.5% jam kerja')
            ->set('keterkaitan_ekosistem_pemdi', 'Ya')
            ->set('ekosistem_pemdi', 'SPLP Nasional')
            ->set('deskripsi_ekosistem_pemdi', 'Pertukaran API Terpadu')
            ->call('saveRuangLingkup')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertDatabaseHas('mkb_konteks', [
            'id' => $data->konteks->id,
            'nama_layanan_prioritas' => 'Portal Satu Data',
            'ekosistem_pemdi' => 'SPLP Nasional',
        ]);
    }

    public function test_prefill_dari_layanan_menyinkronkan_profil_dan_ekosistem_pemdi(): void
    {
        $data = $this->siapkanDataMkb();
        $data->konteks->update([
            'nama_instansi' => '',
            'deskripsi_layanan' => '',
            'keterkaitan_ekosistem_pemdi' => 'Tidak',
            'deskripsi_ekosistem_pemdi' => '',
        ]);

        Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks->fresh()])
            ->call('prefillDariLayanan')
            ->assertDispatched('notify');

        $fresh = $data->konteks->fresh();
        $this->assertSame('Dinas Komunikasi dan Informatika', $fresh->nama_instansi);
        $this->assertSame('Ya', $fresh->keterkaitan_ekosistem_pemdi);
        $this->assertSame('Integrasi NIK Dukcapil dan TTE BSrE.', $fresh->deskripsi_ekosistem_pemdi);
    }

    public function test_tab_tim_muat_template_4_jenis_tim_validasi_simpan_dan_hapus_baris(): void
    {
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks]);

        // Validasi gagal saat baris kosong ditambahkan
        $c->call('addTimRow', MkbTim::JENIS_TIM_MKB)
            ->call('saveTim', MkbTim::JENIS_TIM_MKB)
            ->assertHasErrors([
                'timBlocks.tim_mkb.0.nama' => 'required',
                'timBlocks.tim_mkb.0.jabatan_tanggung_jawab' => 'required',
            ]);

        $c->call('removeTimRow', MkbTim::JENIS_TIM_MKB, 0);

        // Muat template untuk ke-4 jenis tim (Formulir 2, 3, 4, 5)
        foreach (array_keys(MkbTim::JENIS_TIM_LABELS) as $jenis) {
            $c->call('loadTemplateTim', $jenis)
                ->call('saveTim', $jenis)
                ->assertHasNoErrors();
        }

        $this->assertSame(8, $data->konteks->timMkb()->count());
        $this->assertSame(3, $data->konteks->timTanggapInsiden()->count());
        $this->assertSame(3, $data->konteks->timPemulihanLayanan()->count());
        $this->assertSame(3, $data->konteks->timOperasional()->count());

        // Hapus baris pertama Tim MKB dan pastikan urutan diperbarui
        $c->call('removeTimRow', MkbTim::JENIS_TIM_MKB, 0)
            ->assertDispatched('notify');
        $this->assertSame(7, $data->konteks->timMkb()->count());
        $this->assertSame(1, $data->konteks->timMkb()->first()->urutan);
    }

    public function test_tab_komunikasi_dan_kontak_muat_template_validasi_simpan_dan_hapus_baris(): void
    {
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks]);

        // Validasi komunikasi kosong
        $c->call('addKomunikasiRow')
            ->call('saveKomunikasi')
            ->assertHasErrors(['komunikasiBlocks.0.informasi_disampaikan' => 'required'])
            ->call('removeKomunikasiRow', 0);

        // Muat template komunikasi (Formulir 6)
        $c->call('loadTemplateKomunikasi')
            ->call('saveKomunikasi')
            ->assertHasNoErrors();
        $this->assertSame(5, $data->konteks->rencanaKomunikasi()->count());

        $c->call('removeKomunikasiRow', 0)->assertDispatched('notify');
        $this->assertSame(4, $data->konteks->rencanaKomunikasi()->count());

        // Validasi kontak kosong & simpan kontak internal + eksternal (Formulir 7)
        $c->call('addKontakRow', 'internal')
            ->call('saveKontak')
            ->assertHasErrors(['kontakBlocks.0.nama' => 'required'])
            ->set('kontakBlocks.0.nama', 'Budi Santoso')
            ->set('kontakBlocks.0.jabatan', 'Koordinator Server')
            ->set('kontakBlocks.0.organisasi', 'Diskominfo')
            ->set('kontakBlocks.0.telepon', '08123456789')
            ->call('addKontakRow', 'eksternal')
            ->set('kontakBlocks.1.nama', 'NOC ISP')
            ->set('kontakBlocks.1.jabatan', 'Helpdesk 24/7')
            ->set('kontakBlocks.1.organisasi', 'PT Telkom')
            ->call('saveKontak')
            ->assertHasNoErrors();

        $this->assertSame(2, $data->konteks->kontak()->count());

        $c->call('removeKontakRow', 0)->assertDispatched('notify');
        $this->assertSame(1, $data->konteks->kontak()->count());
    }

    public function test_tab_sumber_daya_4_kategori_dan_akses_tik_muat_template_validasi_simpan_dan_hapus(): void
    {
        $data = $this->siapkanDataMkb();

        $c = Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks]);

        // Validasi sumber daya kosong
        $c->call('addSumberDayaRow', MkbSumberDaya::KATEGORI_SDM)
            ->call('saveSumberDaya', MkbSumberDaya::KATEGORI_SDM)
            ->assertHasErrors(['sumberDayaBlocks.sdm.0.nama_sumber_daya' => 'required'])
            ->call('removeSumberDayaRow', MkbSumberDaya::KATEGORI_SDM, 0);

        // Muat template ke-4 kategori sumber daya (Formulir 8.1, 8.2, 8.3, 8.5)
        foreach (array_keys(MkbSumberDaya::KATEGORI_LABELS) as $kat) {
            $c->call('loadTemplateSumberDaya', $kat)
                ->call('saveSumberDaya', $kat)
                ->assertHasNoErrors();
        }

        $this->assertSame(3, $data->konteks->sumberDayaSdm()->count());
        $this->assertSame(4, $data->konteks->sumberDayaFasilitas()->count());
        $this->assertSame(3, $data->konteks->sumberDayaTik()->count());
        $this->assertSame(3, $data->konteks->sumberDayaEksternalTi()->count());

        $c->call('removeSumberDayaRow', MkbSumberDaya::KATEGORI_SDM, 0)->assertDispatched('notify');
        $this->assertSame(2, $data->konteks->sumberDayaSdm()->count());

        // Validasi akses TIK kosong & muat template (Formulir 8.4)
        $c->call('addAksesTikRow')
            ->call('saveAksesTik')
            ->assertHasErrors(['aksesTikBlocks.0.sistem_tik' => 'required'])
            ->call('removeAksesTikRow', 0)
            ->call('loadTemplateAksesTik')
            ->call('saveAksesTik')
            ->assertHasNoErrors();

        $this->assertSame(3, $data->konteks->aksesTik()->count());
        $c->call('removeAksesTikRow', 0)->assertDispatched('notify');
        $this->assertSame(2, $data->konteks->aksesTik()->count());
    }

    public function test_save_and_go_to_kritikalitas_menyimpan_otomatis_dan_redirect(): void
    {
        $data = $this->siapkanDataMkb();

        Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks])
            ->set('nama_instansi', 'Dinas Kominfo Redirect')
            ->call('saveAndGoToKritikalitas')
            ->assertRedirect(route('mkb.kritikalitas.form', $data->konteks));

        $this->assertSame('Dinas Kominfo Redirect', $data->konteks->fresh()->nama_instansi);
    }

    public function test_proteksi_anti_idor_saat_update_baris_milik_konteks_lain(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();
        $timAsing = MkbTim::factory()->timMkb()->create(['mkb_konteks_id' => $lain->konteks->id]);

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($data->operator)
            ->test(PenetapanKonteksForm::class, ['konteks' => $data->konteks])
            ->set('timBlocks.tim_mkb', [[
                'id' => $timAsing->id,
                'uid' => 'tim-asing',
                'nama' => 'Suntikan IDOR',
                'jabatan_tanggung_jawab' => 'Jabatan',
                'wewenang' => 'Sekretaris Daerah',
                'uraian_tugas' => 'Tugas',
            ]])
            ->call('saveTim', MkbTim::JENIS_TIM_MKB);
    }
}
