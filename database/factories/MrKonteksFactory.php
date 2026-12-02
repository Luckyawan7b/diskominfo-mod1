<?php

namespace Database\Factories;

use App\Models\Layanan;
use App\Models\MrKonteks;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MrKonteks>
 */
class MrKonteksFactory extends Factory
{
    protected $model = MrKonteks::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');

        return [
            'layanan_id'        => Layanan::factory(),
            'nama_instansi'     => 'Dinas ' . fake()->word() . ' Daerah',
            'nama_upr'          => 'UPR ' . fake()->words(2, true),
            'tugas_upr'         => 'Melaksanakan penyelenggaraan layanan digital dan tata kelola sistem pemerintahan berbasis elektronik.',
            'fungsi_upr'        => 'Perumusan kebijakan teknis, pengelolaan layanan, evaluasi risiko, dan pelaporan berkala.',
            'tahun_penilaian'   => $tahun,
            'tahun_pelaksanaan' => $tahun,
            'selera_risiko'     => 16,
            'created_by'        => User::factory()->operator(),
        ];
    }

    /**
     * State: konteks yang dimiliki oleh user tertentu (layanan + created_by satu owner).
     */
    public function ownedBy(User $user, Layanan $layanan): static
    {
        return $this->state(fn () => [
            'layanan_id'    => $layanan->id,
            'created_by'    => $user->id,
            'nama_instansi' => $user->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
            'nama_upr'      => $user->nama_dinas ?? 'Dinas Komunikasi dan Informatika',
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
