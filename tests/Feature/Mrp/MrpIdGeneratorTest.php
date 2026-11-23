<?php

namespace Tests\Feature\Mrp;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Services\MrpIdGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MrpIdGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_request_id_berurutan_dan_anti_reuse_soft_delete(): void
    {
        $konteks = MrpKonteks::factory()->create(['tahun_penilaian' => 2026]);
        $generator = app(MrpIdGenerator::class);

        $this->assertSame('SR-2026-001', $generator->generateRequestId(2026));

        $sr1 = MrpPermintaanLayanan::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'id_request' => 'SR-2026-001',
        ]);
        $this->assertSame('SR-2026-002', $generator->generateRequestId(2026));

        // Soft delete SR-2026-001 -> urutan berikutnya tetap SR-2026-002
        $sr1->delete();
        $this->assertSame('SR-2026-002', $generator->generateRequestId(2026));
    }

    public function test_generate_kueri_insiden_dan_masalah_id_berurutan_per_tahun(): void
    {
        $konteks = MrpKonteks::factory()->create(['tahun_penilaian' => 2026]);
        $generator = app(MrpIdGenerator::class);

        $q1 = MrpKueri::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'waktu_masuk' => '2026-03-01 08:00:00',
        ]);
        $this->assertSame('Q-2026-001', $q1->id_kueri);
        $this->assertSame('Q-2026-002', $generator->generateKueriId(2026));
        $this->assertSame('Q-2027-001', $generator->generateKueriId(2027));

        $inc1 = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'waktu_terdeteksi' => '2026-03-01 09:00:00',
        ]);
        $this->assertSame('INC-2026-001', $inc1->id_insiden);
        $this->assertSame('INC-2026-002', $generator->generateInsidenId(2026));

        $prb1 = MrpMasalah::factory()->create([
            'mrp_konteks_id' => $konteks->id,
        ]);
        $this->assertSame('PRB-2026-001', $prb1->id_masalah);
        $this->assertSame('PRB-2026-002', $generator->generateMasalahId(2026));
    }

    public function test_hitung_realisasi_waktu_mencakup_seluruh_cabang_dan_nilai_batas(): void
    {
        // Cabang 1: parameter null atau string kosong -> null
        $this->assertNull(MrpIdGenerator::hitungRealisasiWaktu(null, '2026-05-01 10:00:00'));
        $this->assertNull(MrpIdGenerator::hitungRealisasiWaktu('2026-05-01 10:00:00', null));
        $this->assertNull(MrpIdGenerator::hitungRealisasiWaktu('', ''));

        // Cabang 2: waktu selesai lebih awal dari waktu mulai (boundary negatif) -> null
        $this->assertNull(MrpIdGenerator::hitungRealisasiWaktu(
            '2026-05-01 10:00:00',
            '2026-05-01 09:59:00'
        ));

        // Cabang 3: selisih tepat 0 menit (boundary nol)
        $this->assertSame('0 Jam 00 Menit', MrpIdGenerator::hitungRealisasiWaktu(
            '2026-05-01 10:00:00',
            '2026-05-01 10:00:00'
        ));

        // Cabang 4: kurang dari 1 jam (45 menit)
        $this->assertSame('0 Jam 45 Menit', MrpIdGenerator::hitungRealisasiWaktu(
            '2026-05-01 10:00:00',
            '2026-05-01 10:45:00'
        ));

        // Cabang 5: jam + menit dengan objek CarbonInterface (3 Jam 38 Menit & > 24 jam)
        $this->assertSame('3 Jam 38 Menit', MrpIdGenerator::hitungRealisasiWaktu(
            Carbon::parse('2026-09-01 07:52:00'),
            Carbon::parse('2026-09-01 11:30:00')
        ));
        $this->assertSame('24 Jam 30 Menit', MrpIdGenerator::hitungRealisasiWaktu(
            '2026-01-10 09:00:00',
            '2026-01-11 09:30:00'
        ));
    }
}
