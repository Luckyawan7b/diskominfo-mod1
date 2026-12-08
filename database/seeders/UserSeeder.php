<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed 1 admin + contoh operator dinas.
     * Jangan jalankan di production.
     */
    public function run(): void
    {
        $adminRole          = Role::where('name', 'admin')->firstOrFail();
        $operatorRole       = Role::where('name', 'operator')->firstOrFail();
        $configuredPassword = trim((string) config('app.demo_user_password', 'password'));
        $defaultPassword    = $configuredPassword !== '' ? $configuredPassword : 'password';

        // Admin
        User::updateOrCreate(
            ['email' => 'admin@diskominfo.test'],
            [
                'name'                  => 'Administrator',
                'nama_penanggung_jawab' => 'Drs. Hendra Wijaya, M.Si.',
                'no_hp'                 => '0811-2200-1001',
                'password'              => Hash::make($defaultPassword),
                'role_id'               => $adminRole->id,
                'nama_dinas'            => 'Dinas Komunikasi dan Informatika',
                'alias'                 => 'Diskominfo',
            ]
        );

        // Operator dinas contoh
        $dinasList = [
            [
                'email'                 => 'operator.diskominfo@diskominfo.test',
                'name'                  => 'Operator Diskominfo',
                'nama_penanggung_jawab' => 'Rizky Pratama, S.Kom.',
                'no_hp'                 => '0812-3456-7801',
                'nama_dinas'            => 'Dinas Komunikasi dan Informatika',
                'alias'                 => 'Diskominfo',
            ],
            [
                'email'                 => 'operator.bappeda@diskominfo.test',
                'name'                  => 'Operator Bappeda',
                'nama_penanggung_jawab' => 'Dewi Anggraini, S.E., M.M.',
                'no_hp'                 => '0813-4567-8902',
                'nama_dinas'            => 'Badan Perencanaan Pembangunan Daerah',
                'alias'                 => 'Bappeda',
            ],
            [
                'email'                 => 'operator.dinkes@diskominfo.test',
                'name'                  => 'Operator Dinkes',
                'nama_penanggung_jawab' => 'dr. Bagus Setiawan, M.Kes.',
                'no_hp'                 => '0852-5678-9003',
                'nama_dinas'            => 'Dinas Kesehatan',
                'alias'                 => 'Dinkes',
            ],
        ];

        foreach ($dinasList as $dinas) {
            User::updateOrCreate(
                ['email' => $dinas['email']],
                [
                    'name'                  => $dinas['name'],
                    'nama_penanggung_jawab' => $dinas['nama_penanggung_jawab'],
                    'no_hp'                 => $dinas['no_hp'],
                    'password'              => Hash::make($defaultPassword),
                    'role_id'               => $operatorRole->id,
                    'nama_dinas'            => $dinas['nama_dinas'],
                    'alias'                 => $dinas['alias'],
                ]
            );
        }
    }
}
