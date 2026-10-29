<?php

namespace Database\Factories;

use App\Models\MkbKonteks;
use App\Models\MkbTim;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbTim>
 */
class MkbTimFactory extends Factory
{
    protected $model = MkbTim::class;

    public function definition(): array
    {
        return [
            'mkb_konteks_id' => MkbKonteks::factory(),
            'jenis_tim' => MkbTim::JENIS_TIM_MKB,
            'urutan' => 1,
            'nama' => fake()->name(),
            'jabatan_tanggung_jawab' => 'Koordinator Pemulihan Layanan',
            'wewenang' => fake()->randomElement(MkbTim::WEWENANG_TIM_MKB_OPTIONS),
            'uraian_tugas' => fake()->sentence(),
        ];
    }

    public function timMkb(): static
    {
        return $this->state(fn () => [
            'jenis_tim' => MkbTim::JENIS_TIM_MKB,
            'wewenang' => fake()->randomElement(MkbTim::WEWENANG_TIM_MKB_OPTIONS),
        ]);
    }

    public function tanggapInsiden(): static
    {
        return $this->state(fn () => [
            'jenis_tim' => MkbTim::JENIS_TANGGAP_INSIDEN,
            'jabatan_tanggung_jawab' => 'Ketua Tim Tanggap Insiden',
            'wewenang' => 'Menetapkan status insiden dan mengaktifkan prosedur tanggap darurat',
        ]);
    }

    public function pemulihanLayanan(): static
    {
        return $this->state(fn () => [
            'jenis_tim' => MkbTim::JENIS_PEMULIHAN_LAYANAN,
            'jabatan_tanggung_jawab' => 'Koordinator Pemulihan Infrastruktur & Database',
            'wewenang' => 'Mengeksekusi failover server dan restore backup database',
        ]);
    }

    public function operasional(): static
    {
        return $this->state(fn () => [
            'jenis_tim' => MkbTim::JENIS_OPERASIONAL,
            'jabatan_tanggung_jawab' => 'Koordinator Layanan Operasional Sementara',
            'wewenang' => 'Menjalankan prosedur pelayanan alternatif (workaround) selama gangguan',
        ]);
    }
}
