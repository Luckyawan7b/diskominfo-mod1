<?php

namespace Database\Factories;

use App\Models\MkbAksesTik;
use App\Models\MkbKonteks;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbAksesTik>
 */
class MkbAksesTikFactory extends Factory
{
    protected $model = MkbAksesTik::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'urutan' => 1,
            'sistem_tik' => fake()->randomElement(['Database Server', 'Firewall', 'DNS Management', 'Application Server']),
            'tipe_akses' => fake()->randomElement(['Root / Sudo Administrator', 'Database Administrator (DBA)', 'Read/Write Operator']),
            'komentar' => 'Digunakan untuk eksekusi failover dan pemulihan konfigurasi saat bencana/insiden',
        ];
    }
}
