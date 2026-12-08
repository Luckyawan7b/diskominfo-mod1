<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed urutan dependency:
     * roles → users (butuh roles)
     */
    public function run(): void
    {
        // ── Data master (wajib, semua environment) ──────────────────────────
        $this->call([
            RoleSeeder::class,
            RefSasaranNasionalSeeder::class,
            RefAspekPemdiSeeder::class,
            RefIndikatorPemdiSeeder::class,
            RefMetodePengolahanSeeder::class,
            RefKlasifikasiPerubahanSeeder::class,
            RefLingkupPerubahanSeeder::class,
            RefAreaDampakOrgSeeder::class,
            RefUkuranKompleksitasSeeder::class,
            RefStrategiItSeeder::class,
            RefStrategiOrganisasiSeeder::class,
            RefKategoriStakeholderSeeder::class,
            RefJenisResistensiSeeder::class,
            RefTingkatResistensiSeeder::class,
            RefKriteriaBiaSeeder::class,
        ]);

        // ── Data dev/testing/demo expo (nonaktif di production kecuali SEED_DEMO_DATA=true)
        if (app()->environment(['local', 'testing']) || config('app.seed_demo_data')) {
            $this->call([
                UserSeeder::class,
                DemoDataSeeder::class,
            ]);
        }
    }
}
