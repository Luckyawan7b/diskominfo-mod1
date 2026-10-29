<?php

namespace Database\Factories;

use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\RefKriteriaBia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbKritikalitasDetail>
 */
class MkbKritikalitasDetailFactory extends Factory
{
    protected $model = MkbKritikalitasDetail::class;

    public function definition(): array
    {
        $bobot = 6;
        $skor = 100;

        return [
            'mkb_kritikalitas_id' => MkbKritikalitas::factory(),
            'ref_kriteria_bia_id' => fn () => RefKriteriaBia::query()->inRandomOrder()->value('id')
                ?? RefKriteriaBia::create([
                    'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                    'no_urut' => 1,
                    'urutan_global' => 1,
                    'kriteria' => 'Menimbulkan potensi kegagalan tugas dan fungsi utama instansi',
                    'bobot' => 6,
                    'opsi_pilihan' => [['kode' => 't_le_3', 'label' => 't ≤ 3', 'skor' => 100]],
                ])->id,
            'pilihan' => 't ≤ 3',
            'skor_pilihan' => $skor,
            'bobot' => $bobot,
            'nilai_tertimbang' => round(($bobot / 100) * $skor, 2),
            'keterangan' => null,
        ];
    }
}
