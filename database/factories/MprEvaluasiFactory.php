<?php

namespace Database\Factories;

use App\Models\MprEvaluasi;
use App\Models\MprPerubahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MprEvaluasi>
 */
class MprEvaluasiFactory extends Factory
{
    protected $model = MprEvaluasi::class;

    public function definition(): array
    {
        return [
            'mpr_perubahan_id'   => MprPerubahan::factory(),
            'hasil'              => 'Berhasil',
            'lesson_learned'     => 'Penyediaan lingkungan uji coba sejak awal implementasi mempercepat adaptasi pengguna.',
            'rekomendasi_solusi' => 'Standar dokumentasi dan jadwal migrasi bertahap dapat direplikasi pada layanan lainnya.',
        ];
    }
}
