<?php

namespace Database\Factories;

use App\Models\Layanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Layanan>
 */
class LayananFactory extends Factory
{
    protected $model = Layanan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_pelaksana'    => 'Bidang Layanan Digital',
            'bidang_bagian'     => 'Bidang Aplikasi Informatika',
            'status_layanan'    => fake()->randomElement(['berjalan', 'direncanakan', 'dihentikan']),
            'nama_layanan'      => 'Layanan ' . fake()->words(3, true),
            'deskripsi_layanan' => fake()->sentence(12),
            'target_pengguna'   => fake()->randomElement(['publik/masyarakat', 'internal pemerintahan']),
            'sifat_data'        => fake()->randomElement(['terbuka', 'terbatas', 'tertutup']),
            'interoperabilitas' => fake()->boolean(),
            'tahun_pembuatan'   => fake()->numberBetween(2020, 2025),
            'is_prioritas'      => false,
            'created_by'        => User::factory()->operator(),
        ];
    }

    /**
     * State: layanan dengan created_by user tertentu.
     */
    public function ownedBy(User $user): static
    {
        return $this->state(fn () => ['created_by' => $user->id]);
    }

    public function prioritas(bool $ya = true): static
    {
        return $this->state(fn () => ['is_prioritas' => $ya]);
    }

    public function berjalan(): static
    {
        return $this->state(fn () => ['status_layanan' => 'berjalan']);
    }

    public function direncanakan(): static
    {
        return $this->state(fn () => ['status_layanan' => 'direncanakan']);
    }

    public function dihentikan(): static
    {
        return $this->state(fn () => ['status_layanan' => 'dihentikan']);
    }

    /**
     * State: seluruh kolom profil SPBE terisi lengkap.
     */
    public function lengkap(): static
    {
        return $this->state(fn () => [
            'kl_terkait'             => 'Kementerian Komunikasi dan Digital, Kementerian PANRB, BSSN',
            'supplier_data'          => 'Seluruh Perangkat Daerah Produsen Data',
            'nama_data_input'        => 'Data permohonan layanan, dokumen identitas pengguna, dan data sektoral tervalidasi',
            'nama_data_output'       => 'Dokumen layanan digital terverifikasi, log transaksi, dan dasbor statistik',
            'jenis_data'             => 'Data Terstruktur & Dokumen Elektronik',
            'validitas_data'         => 'Real-time / Harian',
            'interoperabilitas'      => true,
            'tujuan_integrasi'       => 'Pertukaran data lintas OPD melalui API Gateway dan SPLP Nasional',
            'metode_integrasi'       => 'REST API (JSON) berbasis OAuth2 / API Key',
            'link_dokumen_integrasi' => 'https://docs.diskominfo.test/api-spec',
            'nama_aplikasi'          => 'Aplikasi Layanan Digital Terpadu',
            'tipe_aplikasi'          => 'Web & Mobile Responsive',
            'link_aplikasi'          => 'https://layanan.diskominfo.test',
            'keluaran_aplikasi'      => 'Layanan mandiri masyarakat, laporan berkala, dan tanda tangan elektronik',
            'letak_server'           => 'Pusat Data Daerah & Pusat Data Nasional (PDN)',
            'link_dpa'               => 'https://drive.diskominfo.test/dpa-2025',
            'link_sla'               => 'https://drive.diskominfo.test/sla-2025',
            'link_sop'               => 'https://drive.diskominfo.test/sop-2025',
            'helpdesk'               => 'helpdesk@diskominfo.test / 0811-1500-2025',
        ]);
    }
}
