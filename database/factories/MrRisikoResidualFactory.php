<?php

namespace Database\Factories;

use App\Models\MrRisiko;
use App\Models\MrRisikoResidual;
use App\Services\RiskMatrixCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrRisikoResidual>
 */
class MrRisikoResidualFactory extends Factory
{
    protected $model = MrRisikoResidual::class;

    public function definition(): array
    {
        $kemungkinan = 2;
        $dampak = 2;

        return [
            'mr_risiko_id'        => MrRisiko::factory(),
            'level_kemungkinan'   => $kemungkinan,
            'level_dampak'        => $dampak,
            'besaran_risiko'      => app(RiskMatrixCalculator::class)->hitung($kemungkinan, $dampak),
            'keterangan_residual' => 'Risiko menurun setelah penerapan kontrol mitigasi dan pemantauan rutin.',
        ];
    }

    public function withLevels(int $kemungkinan = 2, int $dampak = 2): static
    {
        return $this->state(fn () => [
            'level_kemungkinan' => $kemungkinan,
            'level_dampak'      => $dampak,
            'besaran_risiko'    => app(RiskMatrixCalculator::class)->hitung($kemungkinan, $dampak),
        ]);
    }
}
