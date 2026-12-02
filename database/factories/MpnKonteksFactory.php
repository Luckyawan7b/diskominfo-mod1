<?php

namespace Database\Factories;

use App\Models\Layanan;
use App\Models\MpnKonteks;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnKonteks>
 */
class MpnKonteksFactory extends Factory
{
    protected $model = MpnKonteks::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'layanan_id'        => Layanan::factory(),
            'tahun_penilaian'   => $tahun,
            'tahun_pelaksanaan' => $tahun,
            'created_by'        => User::factory()->operator(),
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
        return $this->state(fn () => [
            'tahun_penilaian'   => $tahun,
            'tahun_pelaksanaan' => $tahun,
        ]);
    }
}
