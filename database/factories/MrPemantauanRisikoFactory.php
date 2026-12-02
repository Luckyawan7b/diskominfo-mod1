<?php

namespace Database\Factories;

use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrPemantauanRisiko>
 */
class MrPemantauanRisikoFactory extends Factory
{
    protected $model = MrPemantauanRisiko::class;

    public function definition(): array
    {
        return [
            'mr_risiko_id'        => MrRisiko::factory(),
            'periode'             => 'semester_1',
            'tahun'               => (int) date('Y'),
            'hasil_pelaksanaan'   => 'Rencana perlakuan risiko telah dilaksanakan sesuai jadwal dan kontrol mitigasi berjalan efektif.',
            'data_dukung_catatan' => 'Laporan pemeliharaan berkala, log monitoring uptime, dan berita acara pengujian.',
            'link_bukti_dukung'   => 'https://drive.diskominfo.test/bukti-pemantauan-2025',
            'created_by'          => User::factory()->operator(),
        ];
    }

    public function semester1(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'periode' => 'semester_1',
            'tahun'   => $tahun,
        ]);
    }

    public function semester2(int $tahun = 2025): static
    {
        return $this->state(fn () => [
            'periode' => 'semester_2',
            'tahun'   => $tahun,
        ]);
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => ['tahun' => $tahun]);
    }
}
