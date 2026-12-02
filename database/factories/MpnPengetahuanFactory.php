<?php

namespace Database\Factories;

use App\Models\MpnKonteks;
use App\Models\MpnPengetahuan;
use App\Models\RefAspekPemdi;
use App\Models\RefIndikatorPemdi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnPengetahuan>
 */
class MpnPengetahuanFactory extends Factory
{
    protected $model = MpnPengetahuan::class;

    public function definition(): array
    {
        $aspekId = RefAspekPemdi::firstOrCreate(['nama' => 'Data'])->id;
        $indikatorId = RefIndikatorPemdi::firstOrCreate([
            'ref_aspek_pemdi_id' => $aspekId,
            'nama'               => 'Tata kelola Data',
        ])->id;

        return [
            'mpn_konteks_id'         => MpnKonteks::factory(),
            'nama_sub_fitur'         => 'Modul ' . fake()->words(2, true),
            'layanan_prioritas'      => true,
            'nama_pengetahuan'       => 'Panduan Operasional & Standar Teknis ' . fake()->words(3, true),
            'sudah_terdokumentasi'   => 'Sudah',
            'ref_aspek_pemdi_id'     => $aspekId,
            'ref_indikator_pemdi_id' => $indikatorId,
            'apakah_terdokumentasi'  => true,
            'created_by'             => User::factory()->operator(),
        ];
    }

    public function terdokumentasi(): static
    {
        return $this->state(fn () => [
            'sudah_terdokumentasi'  => 'Sudah',
            'apakah_terdokumentasi' => true,
        ]);
    }

    public function belumTerdokumentasi(): static
    {
        return $this->state(fn () => [
            'sudah_terdokumentasi'  => 'Belum',
            'apakah_terdokumentasi' => false,
        ]);
    }
}
