<?php

namespace Database\Factories;

use App\Models\MrLayananDigital;
use App\Models\MrRisiko;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrLayananDigital>
 */
class MrLayananDigitalFactory extends Factory
{
    protected $model = MrLayananDigital::class;

    public function definition(): array
    {
        return [
            'mr_risiko_id'            => MrRisiko::factory(),
            'perlu_mkb'               => true,
            'pic'                     => 'Kepala Bidang E-Government & Infrastruktur TIK',
            'target_waktu_penyusunan' => 'Semester I 2025',
        ];
    }

    public function perluMkb(bool $ya = true): static
    {
        return $this->state(fn () => ['perlu_mkb' => $ya]);
    }
}
