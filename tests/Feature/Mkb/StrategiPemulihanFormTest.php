<?php

namespace Tests\Feature\Mkb;

use App\Livewire\Mkb\Strategi\StrategiPemulihanForm;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbStrategiPemulihan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatSkafoldMkb;
use Tests\TestCase;

class StrategiPemulihanFormTest extends TestCase
{
    use MembuatSkafoldMkb, RefreshDatabase;

    public function test_admin_tidak_bisa_menyalin_menyimpan_atau_menghapus_strategi_403(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->admin)
            ->get(route('mkb.strategi.form', $data->konteks))
            ->assertOk();

        Livewire::actingAs($data->admin)
            ->test(StrategiPemulihanForm::class, ['konteks' => $data->konteks])
            ->assertViewHas('isEditable', false);

        foreach ([
            ['copyFromSkenario', 0],
            ['autoFillAllFromBia'],
            ['saveStrategi', 0],
            ['deleteStrategi', 0],
            ['saveAll'],
        ] as $callArgs) {
            $method = array_shift($callArgs);
            Livewire::actingAs($data->admin)
                ->test(StrategiPemulihanForm::class, ['konteks' => $data->konteks])
                ->call($method, ...$callArgs)
                ->assertForbidden();
        }
    }

    public function test_deteksi_otomatis_jenis_kejadian_dari_8_pola_potensi_insiden(): void
    {
        $data = $this->siapkanDataMkb();
        $data->dampak->forceDelete();

        $pola = [
            'Pusat data utama mati total' => 'Gangguan Total Pusat Data (Data Center Utama)',
            'Kerusakan database produksi' => 'Kegagalan / Kerusakan Basis Data (Database)',
            'Serangan ransomware pada aplikasi' => 'Insiden Keamanan Siber (Malware / Ransomware)',
            'Media penyimpanan penuh' => 'Gangguan Media Penyimpanan Dokumen (Storage)',
            'Server aplikasi mengalami overload' => 'Kegagalan Server Aplikasi Utama',
            'Layanan integrasi TTE terganggu' => 'Gangguan Layanan Integrasi Pihak Ketiga',
            'Koneksi internet kantor putus' => 'Gangguan Koneksi Jaringan / Internet Operasional',
            'Komputer loket rusak karena listrik' => 'Gangguan Perangkat Kerja / Fasilitas Ruang Pelayanan',
            'Kendala tak terduga lainnya' => 'Gangguan Operasional & Teknis Layanan',
        ];

        $urutan = 1;
        foreach (array_keys($pola) as $insiden) {
            MkbAnalisisDampak::factory()->create([
                'mkb_konteks_id' => $data->konteks->id,
                'urutan' => $urutan,
                'prioritas_pemulihan' => $urutan++,
                'potensi_insiden' => $insiden,
            ]);
        }

        $c = Livewire::actingAs($data->operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $data->konteks]);

        $cards = $c->get('cards');
        $this->assertCount(9, $cards);

        foreach (array_values($pola) as $idx => $ekspektasiJenis) {
            $this->assertSame($ekspektasiJenis, $cards[$idx]['jenis_kejadian']);
        }
    }

    public function test_copy_from_skenario_menyusun_metode_dan_5_langkah_untuk_bcp_drp_hybrid(): void
    {
        $data = $this->siapkanDataMkb();
        $data->strategi->delete();

        $dampakBcp = MkbAnalisisDampak::factory()->bcp()->create([
            'mkb_konteks_id' => $data->konteks->id,
            'prioritas_pemulihan' => 2,
        ]);
        $dampakHybrid = MkbAnalisisDampak::factory()->create([
            'mkb_konteks_id' => $data->konteks->id,
            'prioritas_pemulihan' => 3,
            'kategori_keberlangsungan' => 'Hybrid',
        ]);

        $c = Livewire::actingAs($data->operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $data->konteks])
            ->call('copyFromSkenario', 0)
            ->call('copyFromSkenario', 1)
            ->call('copyFromSkenario', 2)
            ->assertDispatched('notify');

        $this->assertNotNull($data->dampak->fresh()->strategiPemulihan);
        $this->assertNotNull($dampakBcp->fresh()->strategiPemulihan);
        $this->assertNotNull($dampakHybrid->fresh()->strategiPemulihan);
        $this->assertStringContainsString('5. Tahap Normalisasi & Rekonsiliasi', $data->dampak->fresh()->strategiPemulihan->langkah_pemulihan);
    }

    public function test_auto_fill_all_from_bia_dan_save_and_next_redirect_ke_uji_coba(): void
    {
        $data = $this->siapkanDataMkb();
        $data->strategi->delete();

        Livewire::actingAs($data->operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $data->konteks])
            ->call('autoFillAllFromBia')
            ->assertDispatched('notify')
            ->call('saveAndNext')
            ->assertRedirect(route('mkb.uji-coba.index', $data->konteks));

        $this->assertNotNull($data->dampak->fresh()->strategiPemulihan);
    }

    public function test_validasi_save_strategi_tunggal_save_all_dan_delete_strategi_anti_idor(): void
    {
        $data = $this->siapkanDataMkb();
        $lain = $this->buatOperatorLainMkb();
        $dampakAsing = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $lain->konteks->id]);
        $strategiAsing = MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampakAsing->id]);

        $c = Livewire::actingAs($data->operator)
            ->test(StrategiPemulihanForm::class, ['konteks' => $data->konteks])
            ->set('cards.0.jenis_kejadian', '')
            ->set('cards.0.metode_pemulihan', '')
            ->set('cards.0.langkah_pemulihan', '')
            ->call('saveStrategi', 0)
            ->assertHasErrors([
                'cards.0.jenis_kejadian' => 'required',
                'cards.0.metode_pemulihan' => 'required',
                'cards.0.langkah_pemulihan' => 'required',
            ]);

        $c->set('cards.0.jenis_kejadian', 'Kegagalan Server Utama')
            ->set('cards.0.kategori_pemulihan', 'DRP')
            ->set('cards.0.metode_pemulihan', 'Failover otomatis ke DRC')
            ->set('cards.0.langkah_pemulihan', '1. Aktifkan DRC')
            ->call('saveStrategi', 0)
            ->assertHasNoErrors()
            ->call('saveAll')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        // Percobaan IDOR: mengganti dampak_id kartu ke milik konteks lain tidak boleh menghapus strategi asing
        $c->set('cards.0.dampak_id', $dampakAsing->id)
            ->call('deleteStrategi', 0);

        $this->assertDatabaseHas('mkb_strategi_pemulihan', ['id' => $strategiAsing->id]);

        // Hapus strategi milik sendiri
        $c->set('cards.0.dampak_id', $data->dampak->id)
            ->call('deleteStrategi', 0)
            ->assertDispatched('notify');

        $this->assertNull($data->dampak->fresh()->strategiPemulihan);
    }
}
