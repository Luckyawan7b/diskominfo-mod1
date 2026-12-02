<?php

namespace Database\Factories;

use App\Models\MprLogbook;
use App\Models\MrLampiran;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrLampiran>
 */
class MrLampiranFactory extends Factory
{
    protected $model = MrLampiran::class;

    public function definition(): array
    {
        return [
            'lampirable_type' => MrRisiko::class,
            'lampirable_id'   => MrRisiko::factory(),
            'nama_file'       => 'bukti-dukung-' . fake()->numerify('###') . '.pdf',
            'path_file'       => 'lampiran/bukti-dukung-' . fake()->numerify('###') . '.pdf',
            'mime_type'       => 'application/pdf',
            'ukuran_kb'       => fake()->numberBetween(120, 1024),
            'uploaded_by'     => User::factory()->operator(),
        ];
    }

    public function forRisiko(MrRisiko $risiko): static
    {
        return $this->state(fn () => [
            'lampirable_type' => MrRisiko::class,
            'lampirable_id'   => $risiko->id,
        ]);
    }

    public function forPemantauan(MrPemantauanRisiko $pemantauan): static
    {
        return $this->state(fn () => [
            'lampirable_type' => MrPemantauanRisiko::class,
            'lampirable_id'   => $pemantauan->id,
        ]);
    }

    public function forLogbook(MprLogbook $logbook): static
    {
        return $this->state(fn () => [
            'lampirable_type' => MprLogbook::class,
            'lampirable_id'   => $logbook->id,
        ]);
    }
}
