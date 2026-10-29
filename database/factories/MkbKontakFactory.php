<?php

namespace Database\Factories;

use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbKontak>
 */
class MkbKontakFactory extends Factory
{
    protected $model = MkbKontak::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'jenis_kontak' => MkbKontak::JENIS_INTERNAL,
            'urutan' => 1,
            'nama' => fake()->name(),
            'jabatan' => 'Koordinator Infrastruktur TIK',
            'organisasi' => 'Dinas Komunikasi dan Informatika',
            'alamat' => fake()->address(),
            'telepon' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
        ];
    }

    public function internal(): static
    {
        return $this->state(fn () => ['jenis_kontak' => MkbKontak::JENIS_INTERNAL]);
    }

    public function eksternal(): static
    {
        return $this->state(fn () => [
            'jenis_kontak' => MkbKontak::JENIS_EKSTERNAL,
            'organisasi' => 'Vendor Penyedia Cloud / ISP',
        ]);
    }
}
