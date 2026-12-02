<?php

namespace Database\Factories;

use App\Models\MpnPengetahuan;
use App\Models\MpnPengumpulan;
use App\Models\RefMetodePengolahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MpnPengumpulan>
 */
class MpnPengumpulanFactory extends Factory
{
    protected $model = MpnPengumpulan::class;

    public function definition(): array
    {
        $tahun = (int) date('Y');
        $metodeId = RefMetodePengolahan::firstOrCreate(
            ['nama' => 'Sintesis Pengetahuan Mutakhir (Knowledge Synthesis)'],
            [
                'deskripsi'     => 'Menggabungkan informasi dari beberapa dokumen terpisah untuk menjawab satu isu spesifik.',
                'contoh_output' => 'Panduan komprehensif dan FAQ layanan.',
            ]
        )->id;

        return [
            'mpn_pengetahuan_id'         => MpnPengetahuan::factory(),
            'revisi_dari_id'             => null,
            'id_pengetahuan'             => 'MRP-TEST-' . $tahun . '-' . fake()->unique()->numerify('###'),
            'nama_pengetahuan'           => 'Dokumen Pengetahuan ' . fake()->words(3, true),
            'tanggal_pengumpulan'        => "{$tahun}-02-15",
            'unit_pengumpulan'           => 'Bidang Layanan Digital',
            'lokasi_penyimpanan_lain'    => fake()->randomElement([
                'SIMPAN',
                'Database Manajemen Risiko',
                'Database Manajemen Keberlangsungan',
                'Database Manajemen Relasi Pengguna',
                'Database Manajemen Perubahan',
                'Lainnya',
            ]),
            'keterangan_lokasi_lainnya'  => 'Repositori Dokumentasi Internal Dinas',
            'status_publikasi_simpan'    => 'Dipublikasikan',
            'visibilitas_dokumen'        => 'Publik',
            'ref_metode_pengolahan_id'   => $metodeId,
            'deskripsi_pengolahan'       => 'Penyusunan panduan ringkas, diagram alir, dan pertanyaan yang sering diajukan (FAQ).',
            'tanggal_update_terakhir'    => "{$tahun}-03-01",
            'rating_pengetahuan'         => null,
            'penulis'                    => 'Tim Teknis Layanan Digital',
            'label_tags'                 => 'spbe, sop, panduan, layanan-digital',
            'kontributor'                => 'Walidata & Helpdesk OPD',
            'url'                        => 'https://simpan.diskominfo.test/dokumen/' . fake()->slug(2),
        ];
    }

    public function dipublikasikan(string $visibilitas = 'Publik'): static
    {
        return $this->state(fn () => [
            'status_publikasi_simpan' => 'Dipublikasikan',
            'visibilitas_dokumen'     => $visibilitas,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status_publikasi_simpan' => 'Draft',
            'visibilitas_dokumen'     => 'Internal',
        ]);
    }

    public function diarsipkan(): static
    {
        return $this->state(fn () => [
            'status_publikasi_simpan' => 'Diarsipkan',
            'visibilitas_dokumen'     => 'Internal',
        ]);
    }

    public function revisiDari(MpnPengumpulan $induk, int $revisiKe = 1): static
    {
        $baseId = explode('-REV', $induk->id_pengetahuan)[0];

        return $this->state(fn () => [
            'mpn_pengetahuan_id'      => $induk->mpn_pengetahuan_id,
            'revisi_dari_id'          => $induk->id,
            'id_pengetahuan'          => "{$baseId}-REV{$revisiKe}",
            'nama_pengetahuan'        => ($induk->nama_pengetahuan ?: 'Dokumen Pengetahuan') . " (Revisi {$revisiKe})",
            'tanggal_update_terakhir' => date('Y-m-d'),
        ]);
    }

    public function tahun(int $tahun = 2025): static
    {
        return $this->state(fn (array $attrs) => [
            'id_pengetahuan'          => 'MRP-TEST-' . $tahun . '-' . fake()->unique()->numerify('###'),
            'tanggal_pengumpulan'     => "{$tahun}-02-15",
            'tanggal_update_terakhir' => "{$tahun}-03-01",
        ]);
    }
}
