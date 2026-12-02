<?php

namespace Database\Factories;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkbKonteks>
 */
class MkbKonteksFactory extends Factory
{
    protected $model = MkbKonteks::class;

    public function definition(): array
    {
        return [
            'layanan_id' => Layanan::factory(),
            'mr_layanan_digital_id' => null,
            'tahun_penilaian' => (int) date('Y'),
            'nama_instansi' => 'Dinas ' . fake()->word() . ' Kabupaten Test',
            'id_layanan_prioritas' => 'LDP-' . strtoupper(fake()->lexify('???')) . '-' . fake()->numerify('###'),
            'nama_layanan_prioritas' => 'Layanan ' . fake()->words(2, true),
            'deskripsi_layanan' => fake()->paragraph(),
            'ruang_lingkup_layanan' => fake()->paragraph(),
            'jenis_layanan' => fake()->randomElement(MkbKonteks::JENIS_LAYANAN_OPTIONS),
            'kategori_layanan' => fake()->randomElement(MkbKonteks::KATEGORI_LAYANAN_OPTIONS),
            'pengguna_utama' => fake()->randomElement(MkbKonteks::PENGGUNA_UTAMA_OPTIONS),
            'jumlah_pengguna' => fake()->numberBetween(100, 5000) . ' pengguna aktif/bulan',
            'target_ola' => 'Ketersediaan sistem >= 99%, respon insiden <= 30 menit',
            'keterkaitan_ekosistem_pemdi' => 'Ya',
            'ekosistem_pemdi' => 'Ekosistem Layanan Publik Daerah',
            'deskripsi_ekosistem_pemdi' => fake()->sentence(),
            'created_by' => User::factory()->operator(),
        ];
    }

    public function ownedBy(User $user, Layanan $layanan): static
    {
        return $this->state(fn () => [
            'layanan_id' => $layanan->id,
            'created_by' => $user->id,
            'nama_instansi' => $user->nama_dinas ?? 'Dinas Kominfo Test',
            'nama_layanan_prioritas' => $layanan->nama_layanan,
            'deskripsi_layanan' => $layanan->deskripsi_layanan,
        ]);
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn () => ['tahun_penilaian' => $tahun]);
    }
}
