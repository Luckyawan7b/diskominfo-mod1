<?php

namespace Tests\Feature\Mrp;

use App\Models\Layanan;
use App\Models\MrpInsiden;
use App\Models\MrpMasalah;
use App\Services\LayananRingkasanData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MrpSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_seeder_mengisi_seluruh_data_contoh_excel_dan_relasi_berjenjang(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('mrp_konteks', 1);
        $this->assertDatabaseCount('mrp_permintaan_layanan', 4);
        $this->assertDatabaseCount('mrp_kueri', 13);
        $this->assertDatabaseCount('mrp_insiden', 4);
        $this->assertDatabaseCount('mrp_masalah', 2);

        // Verifikasi PRB-2026-001 menaungi INC-2026-001 dan INC-2026-003
        $prb1 = MrpMasalah::where('id_masalah', 'PRB-2026-001')->firstOrFail();
        $this->assertSame(
            ['INC-2026-001', 'INC-2026-003'],
            $prb1->insiden()->orderBy('id_insiden')->pluck('id_insiden')->all()
        );

        // Verifikasi INC-2026-001 menaungi Q-2026-002 dan Q-2026-003
        $inc1 = MrpInsiden::where('id_insiden', 'INC-2026-001')->firstOrFail();
        $this->assertSame(
            ['Q-2026-002', 'Q-2026-003'],
            $inc1->kueriAsal()->orderBy('id_kueri')->pluck('id_kueri')->all()
        );

        // Verifikasi LayananRingkasanData untuk modul ke-5 (mrl / MRP)
        $layanan = Layanan::firstOrFail();
        $ringkasan = app(LayananRingkasanData::class)->untuk($layanan);

        $this->assertTrue($ringkasan['modul']['mrl']['aktif']);
        $this->assertTrue($ringkasan['modul']['mrl']['terisi']);
        $this->assertSame(24, $ringkasan['modul']['mrl']['total']);
        $this->assertSame([
            'konteks' => 1,
            'permintaan_layanan' => 4,
            'kueri' => 13,
            'insiden' => 4,
            'masalah' => 2,
        ], $ringkasan['mrl']);
    }
}
