<?php

namespace Database\Factories;

use App\Models\MrKonteks;
use App\Models\MrRisiko;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrRisiko>
 */
class MrRisikoFactory extends Factory
{
    protected $model = MrRisiko::class;

    public function definition(): array
    {
        return [
            'mr_konteks_id'    => MrKonteks::factory(),
            'kode_risiko'      => 'RSK-' . strtoupper(fake()->unique()->bothify('??-###')),
            'peristiwa_risiko' => fake()->sentence(8),
            'kategori_risiko'  => fake()->randomElement([
                'Risiko Operasional',
                'Risiko Keamanan Informasi',
                'Risiko Strategis',
                'Risiko Kepatuhan',
            ]),
            'penyebab'         => 'Keterbatasan kapasitas infrastruktur atau kurangnya kepatuhan terhadap SOP operasional.',
            'dampak'           => 'Terganggunya akses layanan digital bagi pengguna dan keterlambatan pencapaian target kinerja.',
            'area_dampak'      => fake()->randomElement([
                'Penurunan Reputasi',
                'Keuangan',
                'Gangguan Terhadap Layanan Organisasi',
                'Penurunan Kinerja',
            ]),
            'created_by'       => User::factory()->operator(),
        ];
    }

    /**
     * State: risiko dengan level kemungkinan dan dampak terisi (besaran akan dihitung observer).
     */
    public function withLevels(int $kemungkinan = 3, int $dampak = 3): static
    {
        return $this->state(fn () => [
            'level_kemungkinan' => $kemungkinan,
            'level_dampak'      => $dampak,
        ]);
    }

    /**
     * State: risiko dalam konteks tertentu.
     */
    public function inKonteks(MrKonteks $konteks): static
    {
        return $this->state(fn () => ['mr_konteks_id' => $konteks->id]);
    }
}
