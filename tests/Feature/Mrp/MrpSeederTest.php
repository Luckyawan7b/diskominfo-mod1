<?php

namespace Tests\Feature\Mrp;

use App\Models\Layanan;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpMasalah;
use App\Services\LayananRingkasanData;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MrpSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_seeder_mengisi_seluruh_data_demo_2025_dan_relasi_berjenjang(): void
    {
        $this->seed(DatabaseSeeder::class);

        $layanan = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_SATU_DATA)->firstOrFail();

        $konteks = MrpKonteks::where('layanan_id', $layanan->id)
            ->where('tahun_penilaian', 2025)
            ->firstOrFail();

        $this->assertSame(4, $konteks->permintaanLayanan()->count());
        $this->assertSame(10, $konteks->kueri()->count());
        $this->assertSame(4, $konteks->insiden()->count());
        $this->assertSame(2, $konteks->masalah()->count());

        // Verifikasi PRB-2025-001 menaungi INC-2025-001 dan INC-2025-003
        $prb1 = MrpMasalah::where('id_masalah', 'PRB-2025-001')->firstOrFail();
        $this->assertSame(
            ['INC-2025-001', 'INC-2025-003'],
            $prb1->insiden()->orderBy('id_insiden')->pluck('id_insiden')->all()
        );

        // Verifikasi INC-2025-001 menaungi Q-2025-002 dan Q-2025-003
        $inc1 = MrpInsiden::where('id_insiden', 'INC-2025-001')->firstOrFail();
        $this->assertSame(
            ['Q-2025-002', 'Q-2025-003'],
            $inc1->kueriAsal()->orderBy('id_kueri')->pluck('id_kueri')->all()
        );

        // Verifikasi LayananRingkasanData untuk modul ke-5 (mrl / MRP) pada layanan utama
        $ringkasan = app(LayananRingkasanData::class)->untuk($layanan);

        $this->assertTrue($ringkasan['modul']['mrl']['aktif']);
        $this->assertTrue($ringkasan['modul']['mrl']['terisi']);
        $this->assertSame(21, $ringkasan['modul']['mrl']['total']);
        $this->assertSame([
            'konteks' => 1,
            'permintaan_layanan' => 4,
            'kueri' => 10,
            'insiden' => 4,
            'masalah' => 2,
        ], $ringkasan['mrl']);
    }
}
