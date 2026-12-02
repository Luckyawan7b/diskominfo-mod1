<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Demo\DemoAdminFiturSeeder;
use Database\Seeders\Demo\DemoLayananSeeder;
use Database\Seeders\Demo\DemoMkbSeeder;
use Database\Seeders\Demo\DemoMpnSeeder;
use Database\Seeders\Demo\DemoMprSeeder;
use Database\Seeders\Demo\DemoMrpSeeder;
use Database\Seeders\Demo\DemoMrSeeder;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public const TAHUN_DEMO = 2025;

    public const EMAIL_ADMIN = 'admin@diskominfo.test';
    public const EMAIL_DISKOMINFO = 'operator.diskominfo@diskominfo.test';
    public const EMAIL_BAPPEDA = 'operator.bappeda@diskominfo.test';
    public const EMAIL_DINKES = 'operator.dinkes@diskominfo.test';

    public const LAYANAN_DISKOMINFO_SATU_DATA = 'Layanan Portal Satu Data Daerah';
    public const LAYANAN_DISKOMINFO_EOFFICE = 'Layanan Persuratan Digital & Tanda Tangan Elektronik (e-Office)';
    public const LAYANAN_BAPPEDA_EPLANNING = 'Layanan e-Planning & Musrenbang Digital';
    public const LAYANAN_BAPPEDA_STATISTIK = 'Layanan Portal Analisis Statistik Pembangunan';
    public const LAYANAN_DINKES_SIMPUS = 'Layanan Sistem Informasi Manajemen Puskesmas & Antrean Digital (SIMPUS)';
    public const LAYANAN_DINKES_PENGADUAN = 'Layanan Informasi & Pengaduan Fasilitas Kesehatan';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $requiredEmails = [
            self::EMAIL_ADMIN,
            self::EMAIL_DISKOMINFO,
            self::EMAIL_BAPPEDA,
            self::EMAIL_DINKES,
        ];

        $users = User::whereIn('email', $requiredEmails)->get()->keyBy('email');

        if ($users->count() < count($requiredEmails)) {
            $this->command?->warn('Akun demo dasar belum lengkap. DemoDataSeeder dilewati. Jalankan UserSeeder terlebih dahulu.');

            return;
        }

        $this->call([
            DemoLayananSeeder::class,
            DemoMrSeeder::class,
            DemoMpnSeeder::class,
            DemoMprSeeder::class,
            DemoMkbSeeder::class,
            DemoMrpSeeder::class,
            DemoAdminFiturSeeder::class,
        ]);

        $this->command?->info('Seluruh data demo 2025 (3 OPD, 6 Layanan, 5 Modul + Fitur Admin) berhasil dijalankan.');
    }
}
