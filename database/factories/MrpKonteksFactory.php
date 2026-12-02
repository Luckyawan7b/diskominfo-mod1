<?php

namespace Database\Factories;

use App\Models\Layanan;
use App\Models\MrpKonteks;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrpKonteks>
 */
class MrpKonteksFactory extends Factory
{
    protected $model = MrpKonteks::class;

    public function definition(): array
    {
        return [
            'layanan_id'      => Layanan::factory(),
            'tahun_penilaian' => (int) date('Y'),
            'created_by'      => User::factory()->operator(),
        ];
    }

    public function ownedBy(User $user, Layanan $layanan): static
    {
        return $this->state(fn () => [
            'layanan_id' => $layanan->id,
            'created_by' => $user->id,
        ]);
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => ['tahun_penilaian' => $tahun]);
    }
}
