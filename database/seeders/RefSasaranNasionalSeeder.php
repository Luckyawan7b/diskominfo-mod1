<?php

namespace Database\Seeders;

use App\Models\RefSasaranNasional;
use Illuminate\Database\Seeder;

class RefSasaranNasionalSeeder extends Seeder
{
    public function run(): void
    {
        $sasaranList = [
            'Terwujudnya tata kelola pemerintahan digital yang terpadu, transparan, dan akuntabel berbasis Satu Data Indonesia',
            'Meningkatnya kualitas pelayanan publik digital yang inklusif, cepat, terintegrasi, dan mudah diakses masyarakat',
            'Terwujudnya efisiensi birokrasi dan keamanan informasi melalui persuratan digital dan tanda tangan elektronik',
            'Terwujudnya perencanaan dan penganggaran pembangunan daerah yang sinergis, berbasis data, dan partisipatif',
            'Meningkatnya derajat dan aksesibilitas layanan kesehatan masyarakat melalui transformasi layanan kesehatan digital',
            'Terwujudnya keterpaduan infrastruktur, interoperabilitas aplikasi, dan keandalan layanan sistem elektronik pemerintah',
            'Meningkatnya kapasitas sumber daya manusia aparatur dan budaya berbagi pengetahuan pada penyelenggaraan pemerintah digital',
        ];

        foreach ($sasaranList as $teks) {
            RefSasaranNasional::firstOrCreate([
                'teks_sasaran' => $teks,
            ]);
        }
    }
}
